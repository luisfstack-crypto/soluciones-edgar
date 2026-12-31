<?php

namespace App\Models;

use App\Services\DocMxErrorSanitizer;
use App\Services\DocMxOrderUpdate;
use App\Services\DocMxService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;

class Order extends Model
{
    protected $fillable = [
        'pricing_tier_id',
        'user_id',
        'service_id',
        'input_data',
        'status',
        'result_file_path',
        'admin_notes',
        'price_at_purchase',
        'service_cost_snapshot',
        'service_price_snapshot',
        'batch_id',
        'idempotency_key',
    ];

    protected $casts = [
        'input_data' => 'array',
        'completed_at' => 'datetime',
    ];

    public static function hasPendingDuplicate(int $userId, int $serviceId, array $inputData): bool
    {
        $query = static::where('user_id', $userId)
            ->where('service_id', $serviceId)
            ->whereIn('status', ['pending', 'processing']);

        if ($query->getConnection()->getDriverName() === 'pgsql') {
            return $query->whereJsonContains('input_data', $inputData)->exists();
        }

        return $query->get(['id', 'input_data'])
            ->contains(fn (Order $order): bool => $order->input_data == $inputData);
    }

    public function save(array $options = [])
    {
        return $this->getConnection()->transaction(fn () => parent::save($options));
    }

    public function delete()
    {
        return $this->getConnection()->transaction(fn () => parent::delete());
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, ['completed', 'rejected'], true);
    }

    public function getClientNotesAttribute(): ?string
    {
        return $this->status === 'rejected'
            ? DocMxErrorSanitizer::rejectionReason($this->admin_notes)
            : DocMxErrorSanitizer::sanitize($this->admin_notes);
    }

    protected static function booted(): void
    {
        static::created(function (Order $order) {
            if ($order->getConnection()->transactionLevel() > 0) {
                $order->getConnection()->afterCommit(fn () => $order->submitToDocMx());

                return;
            }

            $order->submitToDocMx();
        });
    }

    private function submitToDocMx(): void
    {
        try {
            $formData = is_array($this->input_data) ? $this->input_data : [];
            $serviceCode = $this->service?->code ?? (string) $this->service_id;
            $docMx = new DocMxService();
            $formData = $docMx->normalizeFormData($serviceCode, $formData);
            $formSchema = $this->service?->form_schema ?? [];
            $missingFields = $docMx->missingFields($serviceCode, $formSchema, $formData);

            if ($missingFields !== []) {
                Log::warning('Order not sent to DocMX because required fields are missing.', [
                    'order_id' => $this->id,
                    'service_code' => $this->service?->code,
                    'missing_fields' => $missingFields,
                ]);

                $canonicalMissingFields = array_values(array_intersect(
                    $missingFields,
                    $docMx->canonicalFields($serviceCode)
                ));

                if ($canonicalMissingFields !== []) {
                    $this->update([
                        'status' => 'rejected',
                        'admin_notes' => 'Campos requeridos ausentes: ' . implode(', ', $canonicalMissingFields),
                    ]);

                    return;
                }
            }

            $docMxFormData = $docMx->buildFormData($serviceCode, $formData);
            $response = $docMx->createOrder(
                $serviceCode,
                $docMxFormData,
                (string) $this->id
            );

            $payload = $response->json();

            if ($response->successful()) {
                $update = DocMxOrderUpdate::fromPayload(is_array($payload) ? $payload : []);
                if ($update->docMxOrderId === null) {
                    $this->getConnection()->transaction(function (): void {
                        $current = $this->newQuery()->lockForUpdate()->findOrFail($this->getKey());

                        if ($current->status === 'pending' && blank($current->docmx_order_id)) {
                            $note = 'DocMX no devolvió un ID de pedido. Se requiere conciliación manual.';
                            $current->admin_notes = blank($current->admin_notes)
                                ? $note
                                : $current->admin_notes . "\n" . $note;
                            $current->save();
                        }
                    });

                    Log::warning('DocMX returned a successful submission without a provider order ID. Manual reconciliation required.', [
                        'order_id' => $this->id,
                        'http_status' => $response->status(),
                        'response_keys' => is_array($payload) ? array_keys($payload) : [],
                    ]);

                    return;
                }

                $update->applyTo($this);

                Log::info('Order accepted by DocMX.', [
                    'order_id' => $this->id,
                    'status' => $update->status,
                    'has_docmx_order_id' => $update->docMxOrderId !== null,
                ]);

                return;
            }

            $statusCode = $response->status();
            $update = DocMxOrderUpdate::fromPayload(is_array($payload) ? $payload : []);

            // An HTTP error alone cannot establish that the provider declined the order.
            if (in_array($statusCode, [400, 422], true) && $update->status === 'rejected'
                && ($update->localOrderId === $this->id || $update->docMxOrderId !== null)) {
                $update->applyTo($this);
            }

            Log::warning('DocMX order submission returned an HTTP error.', [
                'order_id' => $this->id,
                'http_status' => $statusCode,
            ]);
        } catch (\Throwable $exception) {
            Log::error('Could not submit or update the DocMX order.', [
                'order_id' => $this->id,
                'exception_type' => $exception::class,
            ]);
        }
    }

    public bool $prepaid = false;

    public ?array $expectedPurchaseQuote = null;

    public function pricingTier(): BelongsTo
    {
        return $this->belongsTo(PricingTier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function getDocumentUrlAttribute(): ?string
    {
        return $this->result_file_path
            ? \Illuminate\Support\Facades\URL::temporarySignedRoute(
                'orders.download',
                now()->addDays(7),
                ['order' => $this->id],
            )
            : null;
    }

    public function getElapsedTimeFormattedAttribute(): string
    {
        if (!$this->created_at) {
            return '0 min';
        }

        $endTime = $this->status === 'completed'
            ? ($this->completed_at ?? $this->updated_at ?? now())
            : now();

        $diffInSeconds = (int) $this->created_at->diffInSeconds($endTime);

        if ($diffInSeconds < 60) {
            return 'Menos de 1 min';
        }

        $diffInMinutes = intdiv($diffInSeconds, 60);

        if ($diffInMinutes < 60) {
            return "{$diffInMinutes} min";
        }

        $days = intdiv($diffInMinutes, 1440);
        $hours = intdiv($diffInMinutes % 1440, 60);
        $minutes = $diffInMinutes % 60;

        if ($days > 0) {
            return $hours > 0 ? "{$days} d {$hours} h" : "{$days} d";
        }

        return $minutes > 0 ? "{$hours} h {$minutes} min" : "{$hours} h";
    }

    public function getIsDelayedAttribute(): bool
    {
        if (!$this->created_at || !$this->service || empty($this->service->processing_time)) {
            return false;
        }

        preg_match_all('/\d+/', (string) $this->service->processing_time, $matches);

        if (empty($matches[0])) {
            return false;
        }

        $maxMinutes = max(array_map('intval', $matches[0]));

        return $this->created_at->diffInMinutes(now()) > $maxMinutes;
    }
}
