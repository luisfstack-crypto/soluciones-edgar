@php($quote = app(\App\Services\PricingService::class)->quote($getRecord(), auth()->user()))
<div x-data="{ showPrice: false }" class="flex flex-col items-end gap-2">
    <button 
        x-show="!showPrice"
        x-on:click.stop.prevent="showPrice = true"
        type="button" 
        class="flex items-center gap-1.5 text-sm font-medium min-h-10 px-3 py-1 rounded-lg bg-gray-500/10 text-gray-700 ring-1 ring-inset ring-gray-500/20 transition-colors duration-150 motion-reduce:transition-none [@media(hover:hover)]:hover:bg-gray-500/20 dark:bg-gray-400/10 dark:text-gray-200 dark:ring-gray-400/20"
    >
        <x-heroicon-o-eye class="w-4 h-4" />
        Ver mi precio
    </button>

    <button 
        x-cloak
        x-show="showPrice"
        x-on:click.stop.prevent="showPrice = false"
        type="button" 
        class="flex items-center gap-1.5 text-sm font-medium min-h-10 px-3 py-1 rounded-lg bg-success-500/10 text-success-700 ring-1 ring-inset ring-success-500/20 transition-colors duration-150 motion-reduce:transition-none [@media(hover:hover)]:hover:bg-success-500/20 dark:bg-success-400/10 dark:text-success-300 dark:ring-success-400/20"
    >
        <x-heroicon-o-eye-slash class="w-4 h-4" />
        Tu precio: <span class="font-mono tabular-nums text-right font-semibold">{{ \Illuminate\Support\Number::currency((float) $quote['price'], 'MXN', 'es_MX') }} MXN</span>
    </button>
    @if ($quote['special'])
        <x-filament::badge color="gray">Precio especial</x-filament::badge>
    @endif
</div>
