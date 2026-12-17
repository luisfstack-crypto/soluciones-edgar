<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\DocMxOrderUpdate;
use App\Services\DocMxService;
use Illuminate\Console\Command;
use Throwable;

class SyncDocMxOrders extends Command
{
    protected $signature = 'docmx:sync-orders {--apply : Save status changes for matched orders}';

    protected $description = 'Check active orders and completed orders missing documents against DocMX (preview by default)';

    public function handle(DocMxService $docMx): int
    {
        $orders = Order::query()->where(function ($query) {
            $query->whereIn('status', ['pending', 'processing'])
                ->orWhere(function ($query) {
                    $query->where('status', 'completed')
                        ->where(fn ($query) => $query->whereNull('result_file_path')->orWhere('result_file_path', ''));
                });
        });
        $missingIds = 0;
        $failed = 0;

        foreach ($orders->lazyById() as $order) {
            if (blank($order->docmx_order_id)) {
                $missingIds++;

                continue;
            }

            try {
                $update = DocMxOrderUpdate::fromPayload($docMx->getOrder($order->docmx_order_id));

                if (! $update->matches($order) || $update->status === null) {
                    $this->warn("Order {$order->id}: DocMX returned mismatched identifiers or an unknown status.");
                    $failed++;

                    continue;
                }

                if (! $update->advances($order->status) && ! $update->canRecoverDocument($order)) {
                    continue;
                }

                $recoverDocument = $update->canRecoverDocument($order);
                if (! $this->option('apply')) {
                    $this->line($recoverDocument
                        ? "Order {$order->id}: recover missing document (preview)"
                        : "Order {$order->id}: {$order->status} → {$update->status} (preview)");
                } elseif ($update->applyTo($order)) {
                    $this->info($recoverDocument
                        ? "Order {$order->id}: recovered missing document"
                        : "Order {$order->id}: updated to {$update->status}");
                }
            } catch (Throwable $exception) {
                $this->warn("Order {$order->id}: sync failed (" . $exception::class . ').');
                $failed++;
            }
        }

        if ($missingIds > 0) {
            $this->warn("Skipped {$missingIds} active order(s) without a stored DocMX order ID.");
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
