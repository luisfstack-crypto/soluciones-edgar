<?php

namespace App\Observers;

use App\Mail\OrderRejected;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class OrderObserver
{
    public function updating(Order $order): void
    {
        if ($order->isDirty('status')) {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->isTerminal() && $lockedOrder->status === $order->status) {
                $order->syncOriginalAttribute('status');
            } elseif ($lockedOrder->isTerminal()) {
                throw ValidationException::withMessages([
                    'status' => 'No se puede cambiar el estado de un pedido finalizado.',
                ]);
            }

            if ($order->status === 'rejected' && ! $lockedOrder->isTerminal()) {
                User::refundOrder($lockedOrder, "Reembolso por pedido #{$order->id} (Servicio no disponible/Rechazado)");
            }
        }

        if ($order->isDirty('status') && $order->status === 'completed' && ! $order->completed_at) {
            $order->completed_at = now();
        }
    }

    /**
     * Handle the Order "creating" event.
     */
    public function creating(Order $order): void
    {
        $service = $order->service;
        $authenticatedUser = auth()->user();
        $isAdmin = $authenticatedUser && $authenticatedUser->is_admin;

        if ($service && ! $service->isAvailable() && ! $isAdmin) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'service' => $service->unavailableReason(),
            ]);
        }

        if ($service) {
            if (! $order->prepaid) {
                $quote = app(\App\Services\PricingService::class)->quote($service, $order->user);
                $quote['price'] = $isAdmin ? 0.0 : $quote['price'];

                if ($order->expectedPurchaseQuote !== null
                    && ($order->expectedPurchaseQuote['service_id'] !== $service->id
                        || $order->expectedPurchaseQuote['pricing_tier_id'] !== $quote['pricing_tier_id']
                        || (float) $order->expectedPurchaseQuote['price'] !== $quote['price'])) {
                    throw ValidationException::withMessages([
                        'data' => 'El precio cambió. Revisa el precio actualizado y confirma nuevamente.',
                    ]);
                }

                if ($quote['pricing_tier_id'] !== null) {
                    $order->pricing_tier_id = $quote['pricing_tier_id'];
                }
                $order->price_at_purchase = $quote['price'];
                $order->service_price_snapshot = $service->price;
                $order->service_cost_snapshot = $service->cost ?? 0;
            }
        }
    }

    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        if (! $order->prepaid && $order->price_at_purchase > 0) {
            try {
                $order->user->subtractBalance(
                    $order->price_at_purchase, 
                    "Pago de servicio: {$order->service->name} (Pedido #{$order->id})", 
                    $order
                );
            } catch (\Exception $e) {
                throw $e;
            }
        }

        \App\Models\ActivityLog::create([
            'user_id' => auth()->id() ?? $order->user_id,
            'event' => 'order_created',
            'subject_type' => Order::class,
            'subject_id' => $order->id,
            'description' => "Pedido #{$order->id} creado. Costo: \${$order->price_at_purchase}",
            'properties' => $order->toArray(),
            'ip_address' => request()->ip(),
        ]);

        \Filament\Notifications\Notification::make()
            ->title('Nuevo Pedido Recibido')
            ->body("Usuario: {$order->user->name}. Servicio: {$order->service->name}")
            ->success()
            ->actions([
                \Filament\Notifications\Actions\Action::make('view')
                    ->label('Ver Pedido')
                    ->url('/admin/orders/' . $order->id . '/edit')
            ])
            ->sendToDatabase(\App\Models\User::where('is_admin', true)->get());

        $admins = \App\Models\User::where('is_admin', true)->get();
        foreach ($admins as $admin) {
            \Illuminate\Support\Facades\Mail::to($admin->email)->send(new \App\Mail\AdminOrderCreated($order));
        }
    }

     public function updated(Order $order): void
    {
        if ($order->wasChanged('status') && $order->status === 'rejected') {
            $refundAmount = $order->price_at_purchase ?? $order->service->price;
            $reason = $order->client_notes;
            
            if ($refundAmount > 0) {
                \Filament\Notifications\Notification::make()
                    ->title('Reembolso Procesado')
                    ->body("Se han devuelto \${$refundAmount} al usuario {$order->user->name}.")
                    ->success()
                    ->sendToDatabase(User::where('is_admin', true)->get());

                \Filament\Notifications\Notification::make()
                    ->title('Pedido Rechazado y Reembolsado')
                    ->body("Tu pedido de {$order->service->name} no pudo ser completado. Hemos reembolsado \${$refundAmount} a tu cuenta. Motivo: {$reason}")
                    ->danger()
                    ->actions([
                        \Filament\Notifications\Actions\Action::make('view')
                            ->label('Ver Detalles')
                            ->url('/app/movements'),
                    ])
                    ->sendToDatabase($order->user);
            } else {
                 \Filament\Notifications\Notification::make()
                    ->title('Pedido Rechazado')
                    ->body("Tu pedido de {$order->service->name} ha sido rechazado. Motivo: {$reason}")
                    ->danger()
                    ->sendToDatabase($order->user);
            }

            $order->getConnection()->afterCommit(function () use ($order): void {
                try {
                    Mail::to($order->user->email)->send(new OrderRejected($order));
                } catch (\Throwable $exception) {
                    Log::error('Could not send the order rejection email.', [
                        'order_id' => $order->id,
                        'exception_type' => $exception::class,
                    ]);
                }
            });
        }

        if ($order->wasChanged('status') && $order->status === 'processing') {
            \Filament\Notifications\Notification::make()
                ->title('Tu pedido está en proceso')
                ->body("Estamos trabajando en tu solicitud de {$order->service->name}. Te notificaremos cuando esté lista.")
                ->info()
                ->sendToDatabase($order->user);
        }

        if ($order->wasChanged('status') && $order->status === 'completed') {
            \Filament\Notifications\Notification::make()
                ->title('¡Trámite Listo!')
                ->body("Tu trámite de {$order->service->name} ha sido completado. Puedes descargar tu documento en la sección 'Mis Trámites'.")
                ->success()
                ->actions([
                    \Filament\Notifications\Actions\Action::make('download')
                        ->label('Ver Trámite')
                        ->url('/app/orders')
                ])
                ->sendToDatabase($order->user);

            try {
                \Illuminate\Support\Facades\Mail::to($order->user->email)
                    ->send(new \App\Mail\OrderCompleted($order));
                
                \App\Models\ActivityLog::create([
                    'user_id' => $order->user_id, 
                    'event' => 'email_sent',
                    'subject_type' => Order::class,
                    'subject_id' => $order->id,
                    'description' => "Email de resultado enviado a {$order->user->email}",
                    'ip_address' => request()->ip(),
                ]);
            } catch (\Exception $e) {
                \Log::error("Error enviando correo de pedido completado: " . $e->getMessage());
                \App\Models\ActivityLog::create([
                     'user_id' => auth()->id(),
                     'event' => 'email_failed',
                     'subject_type' => Order::class,
                     'subject_id' => $order->id,
                     'description' => "Fallo el envío de email: " . $e->getMessage(),
                     'ip_address' => request()->ip(),
                ]);
            }
        }
        
        if ($order->wasChanged('status')) {
             \App\Models\ActivityLog::create([
                'user_id' => auth()->id() ?? $order->user_id,
                'event' => 'status_updated',
                'subject_type' => Order::class,
                'subject_id' => $order->id,
                'description' => "Estado cambiado de '{$order->getOriginal('status')}' a '{$order->status}'",
                'properties' => ['old' => $order->getOriginal('status'), 'new' => $order->status],
                'ip_address' => request()->ip(),
            ]);
        }
    }

    /**
     * Handle the Order "deleting" event.
     */
    public function deleting(Order $order): void
    {
        $refundAmount = User::refundOrder($order, "Reembolso por pedido eliminado #{$order->id}");

        \Filament\Notifications\Notification::make()
            ->title($refundAmount > 0 ? 'Pedido Eliminado y Reembolsado' : 'Pedido Eliminado')
            ->body("Tu pedido de {$order->service->name} ha sido eliminado por un administrador."
                . ($refundAmount > 0 ? " Se han devuelto \${$refundAmount} a tu cuenta." : ''))
            ->warning()
            ->sendToDatabase($order->user);
    }

    public function restored(Order $order): void
    {
        //
    }

    
    public function forceDeleted(Order $order): void
    {
    }
}
