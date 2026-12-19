<x-filament-panels::page>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm text-gray-600 dark:text-gray-400">Vista de solo lectura de los precios que vería un cliente de este nivel.</p>
        <x-filament::button color="gray" :href="\App\Filament\Resources\PricingTierResource::getUrl('index')" tag="a">
            Elegir otro nivel
        </x-filament::button>
    </div>
    <div class="se-tier-preview grid min-w-0 grid-cols-1 gap-4">
        @foreach ($services as $service)
            <div class="se-surface">
                <h2 class="break-words font-semibold text-gray-900 dark:text-white">{{ $service['name'] }}</h2>
                <div class="mt-3 flex flex-col items-end gap-1">
                    <p class="break-words font-mono tabular-nums text-right font-bold text-green-700 dark:text-green-300">
                        Tu precio: {{ \Illuminate\Support\Number::currency($service['quote']['price'], 'MXN', 'es_MX') }} MXN
                    </p>
                    @if (filled($service['suggested_price']))
                        <p class="break-words font-mono tabular-nums text-right text-sm text-gray-600 dark:text-gray-400">
                            Venta al público: {{ \Illuminate\Support\Number::currency((float) $service['suggested_price'], 'MXN', 'es_MX') }} MXN
                        </p>
                    @endif
                    @if ($service['quote']['special'])
                        <x-filament::badge color="gray">Precio especial</x-filament::badge>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
