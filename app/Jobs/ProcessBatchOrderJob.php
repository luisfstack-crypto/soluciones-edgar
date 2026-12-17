<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Filament\Notifications\Notification;

class ProcessBatchOrderJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maximum number of times the job may be attempted before failing.
     * Keep low to avoid flooding DocMX with retries.
     */
    public int $tries = 2;

    /**
     * Timeout in seconds before the job is considered failed.
     */
    public int $timeout = 60;

    public function __construct(
        public readonly User    $user,
        public readonly Service $service,
        public readonly array   $inputData,
        public readonly ?array $pricingSnapshot = null,
        public readonly ?string $settlementId = null,
    ) {}

    public function handle(): void
    {
        try {
            DB::transaction(function () {
                $settlement = $this->lockSettlement();
                if ($settlement->status !== 'pending') {
                    return;
                }

                if ($this->batch()?->cancelled()) {
                    $this->refundSettlement($settlement, 'Reembolso por lote cancelado');
                    return;
                }

                $service = Service::query()->lockForUpdate()->findOrFail($settlement->service_id);
                $user = User::query()->lockForUpdate()->findOrFail($settlement->user_id);

                if (! $service->isAvailable()) {
                    $this->refundSettlement($settlement, 'Reembolso por servicio no disponible (Pedido por lote)');
                    Notification::make()
                        ->title('Servicio no disponible')
                        ->body($service->unavailableReason())
                        ->warning()
                        ->sendToDatabase($user);
                    return;
                }

                if (Order::hasPendingDuplicate($user->id, $service->id, $this->inputData)) {
                    $this->refundSettlement($settlement, 'Reembolso por pedido duplicado (Pedido por lote)');
                    return;
                }

                $snapshot = $this->pricingSnapshot;
                if (($snapshot['pricing_tier_id'] ?? null) !== null
                    && ! \App\Models\PricingTier::whereKey($snapshot['pricing_tier_id'])->exists()) {
                    $snapshot['pricing_tier_id'] = null;
                }

                $order = new Order([
                    'user_id' => $user->id,
                    'service_id' => $service->id,
                    'input_data' => $this->inputData,
                    'status' => 'pending',
                    'batch_id' => $this->batchId,
                    'idempotency_key' => hash('sha256', 'batch:' . $settlement->id),
                    'price_at_purchase' => $settlement->amount,
                ] + ($snapshot ?? []));
                $order->prepaid = true;
                $order->save();

                DB::table('batch_order_settlements')->where('id', $settlement->id)->update([
                    'status' => 'ordered',
                    'order_id' => $order->id,
                    'updated_at' => now(),
                ]);

                Notification::make()
                    ->title('Nuevo Pedido (Lote)')
                    ->body("El usuario {$user->name} solicitó {$service->name} vía lote.")
                    ->info()
                    ->actions([
                        \Filament\Notifications\Actions\Action::make('view')
                            ->label('Ver Pedido')
                            ->url("/admin/orders/{$order->id}/edit"),
                    ])
                    ->sendToDatabase(User::where('is_admin', true)->get());
            });
        } catch (\Throwable $exception) {
            $this->logFailure($exception, 'batch_order_creation_failed');

            // The queue also persists exception messages, so only expose a fixed message.
            throw new \RuntimeException('Batch order processing failed.');
        }
    }

    public function failed(\Throwable $exception): void
    {
        $this->logFailure($exception, 'batch_order_permanently_failed');

        try {
            DB::transaction(function () {
                $settlement = $this->lockSettlement();
                if ($settlement->status === 'pending') {
                    $this->refundSettlement($settlement, 'Reembolso por fallo de pedido por lote');
                }
            });
        } catch (\Throwable $settlementException) {
            $this->logFailure($settlementException, 'batch_refund_settlement_failed');
            throw new \RuntimeException('Batch refund settlement failed.');
        }
    }

    private function lockSettlement(): object
    {
        $settlement = DB::table('batch_order_settlements')
            ->where('id', $this->settlementId ?? null)
            ->where('user_id', $this->user->id)
            ->where('service_id', $this->service->id)
            ->lockForUpdate()
            ->first();

        if (! $settlement) {
            // Legacy payloads have no reliable identity for an already charged row.
            throw new \RuntimeException('Batch settlement is missing.');
        }

        return $settlement;
    }

    private function refundSettlement(object $settlement, string $description): void
    {
        $user = User::query()->lockForUpdate()->findOrFail($settlement->user_id);
        if ((float) $settlement->amount > 0) {
            $user->credit((float) $settlement->amount, $description);
        }

        DB::table('batch_order_settlements')->where('id', $settlement->id)->update([
            'status' => 'refunded',
            'updated_at' => now(),
        ]);
    }

    private function logFailure(\Throwable $exception, string $code): void
    {
        Log::error('Batch order processing error.', [
            'batch_id' => $this->batchId,
            'user_id' => $this->user->id,
            'service_id' => $this->service->id,
            'service_code' => $this->service->code,
            'exception_class' => $exception::class,
            'error_code' => ($this->settlementId ?? null) === null ? 'legacy_batch_settlement_missing' : $code,
        ]);
    }
}
