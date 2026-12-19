<x-filament-panels::page>
    @php
        $quote = $this->purchaseQuote;
        $userBalance = (float) (auth()->user()->balance ?? 0);
        $servicePrice = $quote['price'];
        $totalCost = $servicePrice;
        $projectedBalance = $userBalance - $servicePrice;
    @endphp

    <form wire:submit="submit" class="se-purchase-layout">
        <div class="min-w-0 space-y-5">
            <section class="se-surface">
                <div class="flex items-start gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-300">
                        <x-heroicon-o-document-text class="h-6 w-6" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="break-words text-xl font-semibold">{{ $service->name }}</h2>
                        <p class="mt-1 text-sm leading-relaxed text-gray-600 dark:text-gray-300">{{ $service->description }}</p>
                    </div>
                </div>
                <dl class="mt-5 grid gap-3 border-t border-gray-200 pt-4 text-sm dark:border-white/10 sm:grid-cols-2">
                    <div class="flex items-start gap-2">
                        <x-heroicon-o-clock class="h-5 w-5 shrink-0 text-primary-700 dark:text-primary-300" />
                        <div><dt class="font-medium">Tiempo estimado</dt><dd class="mt-1 text-gray-600 dark:text-gray-300">{{ $service->processing_time ?? 'Sin especificar' }}</dd></div>
                    </div>
                    <div class="flex items-start gap-2">
                        <x-heroicon-o-calendar-days class="h-5 w-5 shrink-0 text-primary-700 dark:text-primary-300" />
                        <div><dt class="font-medium">Horario</dt><dd class="mt-1 text-gray-600 dark:text-gray-300">{{ $service->active_schedule ?? 'Sin especificar' }}</dd></div>
                    </div>
                </dl>
                @if(filled($service->suggested_price))
                    <div class="mt-4 flex flex-wrap justify-between gap-2 rounded-lg bg-gray-50 px-3 py-2 text-sm dark:bg-white/5">
                        <span class="text-gray-600 dark:text-gray-300">Venta al público</span>
                        <span class="se-money font-semibold">{{ \Illuminate\Support\Number::currency((float) $service->suggested_price, 'MXN', 'es_MX') }} MXN</span>
                    </div>
                @endif
            </section>
            @if ($this->quoteChanged)
                <p role="status" class="rounded-lg border border-warning-300 bg-warning-50 p-4 text-sm font-medium text-warning-800 dark:border-warning-700 dark:bg-gray-900 dark:text-warning-200">
                    El precio cambió. Revisa el precio actualizado y confirma nuevamente.
                </p>
            @endif
            {{ $this->form }}
        </div>

        @include('filament.components.purchase-summary', [
            'summaryTitle' => 'Resumen de compra',
            'submitLabel' => 'Pagar y contratar',
            'purchaseDisabled' => ($projectedBalance < 0 && ! auth()->user()->is_admin) || ! $service->isAvailable(),
        ])
    </form>
</x-filament-panels::page>
