@php
    $receivedBonus = auth()->user()->transactions()->where('type', 'bono_promocion')->sum('amount');
    $currency = fn ($amount) => \Illuminate\Support\Number::currency((float) $amount, 'MXN', 'es_MX');
@endphp

<aside class="se-surface se-purchase-summary" aria-label="Resumen de compra">
    <div class="flex items-center gap-3">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-300">
            <x-heroicon-o-receipt-percent class="h-5 w-5" />
        </span>
        <h2 class="text-lg font-semibold">{{ $summaryTitle }}</h2>
    </div>

    <div class="mt-5 rounded-lg bg-primary-50 p-4 dark:bg-primary-400/10">
        <p class="text-sm font-medium text-primary-800 dark:text-primary-300">Total a pagar</p>
        <p class="se-money mt-1 break-words text-right text-3xl font-semibold text-gray-950 dark:text-white">{{ $currency($totalCost) }} <span class="text-sm">MXN</span></p>
        @if ($quote['special'])
            <div class="mt-2 flex justify-end"><x-filament::badge color="gray">Precio especial</x-filament::badge></div>
        @endif
    </div>

    <dl class="mt-5 space-y-3 text-sm">
        @if (isset($totalItems))
            <div class="se-summary-row">
                <dt>Solicitudes</dt><dd class="se-money">{{ $totalItems }}</dd>
            </div>
            <div class="se-summary-row">
                <dt>Precio por solicitud</dt><dd class="se-money">{{ $currency($servicePrice) }}</dd>
            </div>
        @endif
        <div class="se-summary-row">
            <dt>Saldo disponible</dt><dd class="se-money">{{ $currency($userBalance) }}</dd>
        </div>
        @if ($receivedBonus > 0)
            <div class="se-summary-row">
                <dt>Bono promocional recibido <span class="block text-[13px] text-gray-600 dark:text-gray-400">Acumulado acreditado</span></dt>
                <dd class="se-money">{{ $currency($receivedBonus) }}</dd>
            </div>
        @endif
        <div class="se-summary-row border-t border-gray-200 pt-4 dark:border-white/10">
            <dt class="font-semibold">Saldo proyectado</dt>
            <dd class="se-money font-semibold {{ $projectedBalance < 0 ? 'se-negative' : '' }}">{{ $currency($projectedBalance) }}</dd>
        </div>
    </dl>
    @if ($projectedBalance < 0)
        <div role="alert" class="mt-4 flex items-start gap-2 rounded-lg border border-danger-200 bg-danger-50 p-3 text-[13px] text-danger-800 dark:border-danger-500/30 dark:bg-danger-400/10 dark:text-danger-300">
            <x-heroicon-o-exclamation-triangle class="h-5 w-5 shrink-0" />
            <span>Fondos insuficientes. Solicita una recarga para continuar.</span>
        </div>
    @endif
    <x-filament::button type="submit" class="se-primary-submit mt-5 min-h-12 w-full" :disabled="$purchaseDisabled" wire:loading.attr="disabled" wire:target="submit">
        <span wire:loading.remove wire:target="submit">{{ $submitLabel }}</span>
        <span wire:loading wire:target="submit">Procesando...</span>
    </x-filament::button>
</aside>
