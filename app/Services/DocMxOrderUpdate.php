<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use UnexpectedValueException;

final readonly class DocMxOrderUpdate
{
    private function __construct(
        public ?int $localOrderId,
        public ?string $docMxOrderId,
        public ?string $status,
        private ?string $documentUrl,
        private ?string $errorMessage,
    ) {}

    public static function fromPayload(array $payload, bool $webhook = false): self
    {
        $data = array_change_key_case($payload);
        $details = array_change_key_case(is_array($data['data'] ?? null) ? $data['data'] : []);
        $fields = $details + $data;

        $event = self::text($data['event'] ?? $details['event'] ?? null);
        $eventStatus = $event && str_starts_with(strtolower($event), 'order.')
            ? self::normalizeStatus(substr($event, strlen('order.')))
            : null;
        $externalId = self::text($fields['external_order_id'] ?? $fields['externalorderid'] ?? null);
        $localId = filter_var($externalId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        $providerId = null;
        foreach (['docmx_order_id', 'docmxorderid', 'order_id', 'orderid', 'id'] as $key) {
            $providerId = self::text($details[$key] ?? null)
                ?? ($webhook && $key === 'id' ? null : self::text($data[$key] ?? null));
            if ($providerId !== null && strlen($providerId) <= 255) {
                break;
            }
            $providerId = null;
        }

        return new self(
            $localId === false ? null : $localId,
            $providerId,
            $eventStatus ?? self::normalizeStatus($fields['status'] ?? $fields['state'] ?? null),
            self::text($fields['document_url'] ?? $fields['documenturl'] ?? null),
            self::text($fields['error_message'] ?? $fields['errormessage'] ?? $fields['message'] ?? null),
        );
    }

    private static function normalizeStatus(mixed $value): ?string
    {
        $status = self::text($value);

        return match (preg_replace('/[\s-]+/', '_', mb_strtolower($status ?? ''))) {
            'pending', 'pendiente' => 'pending',
            'processing', 'in_progress', 'started', 'en_proceso', 'procesando', 'iniciado' => 'processing',
            'completed', 'finished', 'completado', 'finalizado' => 'completed',
            'rejected', 'failed', 'canceled', 'cancelled', 'rechazado', 'fallido', 'cancelado' => 'rejected',
            default => null,
        };
    }

    private static function text(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    public function matches(Order $order): bool
    {
        $storedId = $order->getRawOriginal('docmx_order_id');

        return ($this->localOrderId === null || $this->localOrderId === $order->getKey())
            && ($this->docMxOrderId === null || blank($storedId) || $this->docMxOrderId === $storedId);
    }

    public function advances(string $status): bool
    {
        return match ($this->status) {
            'processing' => $status === 'pending',
            'completed', 'rejected' => in_array($status, ['pending', 'processing'], true),
            default => false,
        };
    }

    public function canRecoverDocument(Order $order): bool
    {
        return $this->status === 'completed' && $this->documentUrl !== null
            && $order->status === 'completed' && blank($order->result_file_path);
    }

    public function applyTo(Order $order): bool
    {
        [$advances, $recoverDocument] = $order->getConnection()->transaction(function () use ($order): array {
            $current = $order->newQuery()->lockForUpdate()->findOrFail($order->getKey());

            if (! $this->matches($current)) {
                throw new UnexpectedValueException('DocMX order identifiers do not match.');
            }

            if ($this->docMxOrderId !== null && blank($current->getRawOriginal('docmx_order_id'))) {
                $current->docmx_order_id = $this->docMxOrderId;
            }

            $advances = $this->advances($current->status);

            if ($advances) {
                if ($this->status === 'rejected') {
                    $current->admin_notes = 'Error DocMX: ' . ($this->errorMessage ?? 'Pedido rechazado.');
                }

                $current->status = $this->status;
            }

            if ($current->isDirty()) {
                $current->save();
            }

            return [$advances, $this->canRecoverDocument($current)];
        });

        if ($advances && $this->status === 'rejected') {
            Log::warning('DocMX rejected the order.', [
                'order_id' => $order->getKey(),
                'provider_error' => $this->errorMessage,
            ]);
        }

        if (! $recoverDocument) {
            return $advances;
        }

        if ($order->getConnection()->transactionLevel() > 0) {
            $order->getConnection()->afterCommit(fn () => $this->storeDocument($order));

            return $advances;
        }

        $documentRecovered = $this->storeDocument($order);

        return $advances || $documentRecovered;
    }

    private function storeDocument(Order $order): bool
    {
        try {
            return $order->getConnection()->transaction(function () use ($order): bool {
                $current = $order->newQuery()->lockForUpdate()->findOrFail($order->getKey());

                if (! $this->matches($current) || ! $this->canRecoverDocument($current)) {
                    return false;
                }

                $content = Http::withHeaders(['ngrok-skip-browser-warning' => 'true'])
                    ->timeout(15)
                    ->get($this->documentUrl)
                    ->throw()
                    ->body();
                $path = "order-results/result_{$current->id}_" . now()->timestamp . '.pdf';

                if (! Storage::disk('s3')->put($path, $content)) {
                    throw new RuntimeException('Could not save the DocMX result document.');
                }

                $current->result_file_path = $path;
                $current->save();

                return true;
            });
        } catch (\Throwable $exception) {
            Log::error('Could not retrieve or store the DocMX result document.', [
                'order_id' => $order->getKey(),
                'exception_type' => $exception::class,
            ]);

            return false;
        }
    }
}
