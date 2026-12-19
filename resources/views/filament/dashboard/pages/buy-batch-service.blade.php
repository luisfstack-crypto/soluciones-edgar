<x-filament-panels::page>
    @php
        $totalItems = count($data['requests'] ?? []);
        $quote = $this->purchaseQuote;
        $servicePrice = $quote['price'];
        $totalCost = $totalItems * $servicePrice;
        $userBalance = (float) (auth()->user()->balance ?? 0);
        $projectedBalance = $userBalance - $totalCost;
    @endphp

    @if (! $service->isAvailable())
        <div role="alert" class="flex items-start gap-2 rounded-lg border border-warning-300 bg-warning-50 p-4 text-sm font-medium text-warning-800 dark:border-warning-700 dark:bg-warning-950/40 dark:text-warning-200">
            <x-heroicon-o-exclamation-triangle class="h-5 w-5 shrink-0" />
            {{ $service->unavailableReason() }}
        </div>
    @endif

    <section class="se-surface flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold">{{ $service->name }}</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Agrega las solicitudes que deseas procesar en este lote.</p>
        </div>
        @if ($service->code === 'localizar-nss')
            <x-filament::button color="gray" tag="a" :href="request()->url()">
                Solicitar constancias SAT por lote
            </x-filament::button>
        @else
            <x-filament::button color="gray" tag="a" :href="request()->url().'?service=localizar-nss'">
                Solicitar Localizar NSS por lote
            </x-filament::button>
        @endif
    </section>

    <form wire:submit="submit" class="se-purchase-layout">
        <div class="min-w-0 space-y-5 {{ ! $service->isAvailable() ? 'pointer-events-none opacity-60' : '' }}">
            @if ($this->quoteChanged)
                <p role="status" class="rounded-lg border border-warning-300 bg-warning-50 p-4 text-sm font-medium text-warning-800 dark:border-warning-700 dark:bg-gray-900 dark:text-warning-200">
                    El importe cambió. Revisa el precio actualizado y confirma nuevamente.
                </p>
            @endif
            {{ $this->form }}
        </div>

        @include('filament.components.purchase-summary', [
            'summaryTitle' => 'Resumen del lote',
            'submitLabel' => 'Enviar lote',
            'purchaseDisabled' => $projectedBalance < 0 || ! $service->isAvailable(),
        ])
    </form>
</x-filament-panels::page>
