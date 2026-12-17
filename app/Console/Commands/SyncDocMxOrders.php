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

    protected $description = 'Check pending and processing orders against DocMX (preview by default)';

    public function handle(DocMxService $docMx): int
    {
        $orders = Order::query()->whereIn('status', ['pending', 'processing']);
        $missingIds = (clone $orders)->whereNull('docmx_order_id')->count();
        $failed = 0;

        foreach ($orders->whereNotNull('docmx_order_id')->lazyById() as $order) {
            try {
                $update = DocMxOrderUpdate::fromPayload($docMx->getOrder($order->docmx_order_id));

                if (! $update->matches($order) || $update->status === null) {
                    $this->warn("Order {$order->id}: DocMX returned mismatched identifiers or an unknown status.");
                    $failed++;

                    continue;
                }

                if (! $update->advances($order->status)) {
                    continue;
                }

                if (! $this->option('apply')) {
                    $this->line("Order {$order->id}: {$order->status} → {$update->status} (preview)");
                } elseif ($update->applyTo($order)) {
                    $this->info("Order {$order->id}: updated to {$update->status}");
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
