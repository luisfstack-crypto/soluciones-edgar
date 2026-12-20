<x-filament-panels::page>
    <section class="se-surface flex flex-wrap items-center justify-between gap-4">
        <div class="min-w-0">
            <h2 class="break-words text-xl font-semibold">{{ $tier->name }}</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Configura los precios de cada servicio y revisa su ganancia antes de guardar.</p>
        </div>
        <div class="rounded-lg bg-primary-50 px-4 py-3 dark:bg-primary-400/10">
            <p class="text-[13px] text-primary-800 dark:text-primary-300">Descuento base</p>
            <p class="se-money text-xl font-semibold text-primary-900 dark:text-primary-200">{{ \Illuminate\Support\Number::format((float) $tier->base_discount_pct, maxPrecision: 2, locale: 'es_MX') }}%</p>
        </div>
    </section>
    <form wire:submit="save" class="space-y-4">
        <div class="se-surface flex flex-wrap items-center gap-3">
            <label for="tier-filter" class="text-sm font-medium">Mostrar</label>
            <x-filament::input.wrapper>
                <x-filament::input.select id="tier-filter" wire:model.live="filter">
                    <option value="all">Todos</option>
                    <option value="inherit">Heredados</option>
                    <option value="override">Con excepción</option>
                    <option value="risk">Riesgo bajo costo</option>
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
        <div class="se-tier-matrix min-w-0 md:overflow-x-auto md:rounded-xl md:border md:border-gray-200 md:bg-white dark:md:border-white/10 dark:md:bg-gray-900">
            <table role="table" class="block w-full text-left text-sm md:table md:table-fixed">
                <thead role="rowgroup" class="sr-only md:not-sr-only md:bg-gray-50 dark:md:bg-white/5">
                    <tr role="row" class="border-b border-gray-200 dark:border-white/10">
                        <th role="columnheader" scope="col" class="px-2 py-3">Servicio</th>
                        <th role="columnheader" scope="col" class="px-2 py-3 text-right">Público</th>
                        <th role="columnheader" scope="col" class="px-2 py-3 text-right">Costo DocMX</th>
                        <th role="columnheader" scope="col" class="px-2 py-3">Configuración</th>
                        <th role="columnheader" scope="col" class="px-2 py-3 text-right">Precio final y descuento</th>
                    </tr>
                </thead>
                <tbody role="rowgroup" class="block space-y-3 md:table-row-group md:space-y-0">
                    @php
                        $losses = [];
                        $visibleRows = 0;
                        $maxBonus = $pricing->highestActiveRechargeBonusPercentage();
                    @endphp
                    @foreach ($services as $service)
                        @php
                            $mode = $this->modeFor($service->id);
                            $quote = $this->preview($service, $tier, $maxBonus ?? 0);
                            $price = $quote['final_price'];
                            $margin = $pricing->margin($price, $service->docmxCost());
                            $effectivePrice = $quote['effective_price_with_bonus'];
                            if ($margin !== null && $margin < 0) {
                                $losses[] = $pricing->lossDescription($service->name, $price, $service->docmxCost());
                            }
                        @endphp
                        @continue(($filter === 'inherit' && $mode !== 'inherit') || ($filter === 'override' && $mode === 'inherit') || ($filter === 'risk' && !$quote['below_cost_with_bonus']))
                        @php($visibleRows++)
                        <tr role="row" wire:key="price-{{ $service->id }}" class="block space-y-3 rounded-lg border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900 md:table-row md:space-y-0 md:rounded-none md:border-0 md:border-b md:bg-transparent md:p-0 dark:md:bg-transparent {{ $margin < 0 ? 'text-danger-600 dark:text-danger-400' : '' }}">
                            <th role="rowheader" scope="row" class="block break-words text-base font-semibold md:table-cell md:px-2 md:py-3 md:text-sm">
                                <label class="flex items-center gap-2">
                                    <x-filament::input.checkbox wire:model="selected" value="{{ $service->id }}" />
                                    {{ $service->name }}
                                </label>
                            </th>
                            <td role="cell" class="flex flex-wrap items-baseline justify-between gap-x-3 md:table-cell md:px-2 md:py-3 md:text-right">
                                <span aria-hidden="true" class="font-medium md:hidden">Público</span>
                                <span class="ml-auto text-right font-mono tabular-nums">${{ number_format($service->price, 2) }}</span>
                            </td>
                            <td role="cell" class="flex flex-wrap items-baseline justify-between gap-x-3 md:table-cell md:px-2 md:py-3 md:text-right">
                                <span aria-hidden="true" class="font-medium md:hidden">Costo DocMX</span>
                                <span class="ml-auto text-right font-mono tabular-nums">{{ $service->docmxCost() === null ? 'Sin costo' : '$'.number_format($service->docmxCost(), 2) }}</span>
                            </td>
                            <td role="cell" class="block min-w-0 md:table-cell md:w-[23%] md:px-2 md:py-3">
                                <x-filament::input.wrapper>
                                    <x-filament::input.select wire:model.live="modes.{{ $service->id }}" aria-label="Modo de {{ $service->name }}">
                                        @foreach ($pricing::MODES as $key => $label)
                                            <option value="{{ $key }}" @selected($mode === $key)>{{ $label }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                                @if ($mode !== 'inherit')
                                    <x-filament::input.wrapper class="mt-2">
                                        <x-filament::input class="text-right font-mono tabular-nums" type="number" min="0" max="{{ $mode === 'discount_pct' ? 100 : ($mode === 'discount_amount' ? $service->price : 99999999.99) }}" step="0.01" wire:model.blur="prices.{{ $service->id }}" aria-label="Valor de {{ $service->name }}" />
                                    </x-filament::input.wrapper>
                                @endif
                                @error('prices.'.$service->id)<span class="block break-words text-danger-600 dark:text-danger-400">{{ $message }}</span>@enderror
                            </td>
                            <td role="cell" class="block min-w-0 md:table-cell md:px-2 md:py-3 md:text-right">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 md:justify-end">
                                    <span aria-hidden="true" class="font-medium md:hidden">Precio final</span>
                                    <span class="font-mono font-semibold tabular-nums">${{ number_format($price, 2) }}</span>
                                    <span class="w-full text-sm">Descuento: ${{ number_format($quote['discount_amount'], 2) }} ({{ number_format($quote['discount_pct'], 1) }}%)</span>
                                    @if ($margin === null)
                                        <x-filament::badge color="warning">Costo sin definir</x-filament::badge>
                                    @else
                                        <span class="ml-auto text-right font-mono tabular-nums">Margen: ${{ number_format($margin, 2) }}</span>
                                        @if ($maxBonus !== null && $quote['below_cost_with_bonus'])
                                            <div class="mt-1 w-full">
                                                <x-filament::badge color="warning" class="text-left [&_.truncate]:whitespace-normal">
                                                    Con bono de {{ number_format($maxBonus, 2) }}%: ${{ number_format($effectivePrice, 2) }} (precio efectivo inferior al costo)
                                                </x-filament::badge>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    @if ($visibleRows === 0)
                        <tr><td colspan="5" class="px-4 py-6 text-center text-gray-600 dark:text-gray-400">No hay servicios que coincidan con el filtro.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
        @if ($losses)
            <div class="se-surface space-y-3 text-sm text-danger-700 dark:text-danger-300">
                <p class="font-semibold">Precios por debajo del costo</p>
                <ul class="list-disc pl-6">@foreach ($losses as $loss)<li>{{ $loss }}</li>@endforeach</ul>
                <label class="flex gap-2 items-center"><x-filament::input.checkbox wire:model.live="confirmed" /> Confirmo que deseo guardar estos precios con pérdida.</label>
                @error('confirmed')<p>{{ $message }}</p>@enderror
            </div>
        @endif
        <div class="se-surface flex flex-col items-start justify-between gap-3 md:flex-row md:items-center">
            <p class="text-sm text-gray-600 dark:text-gray-400">Los cambios se aplican al guardar los precios del nivel.</p>
            <x-filament::button type="submit" class="se-primary-submit min-h-12 w-full md:w-auto" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">Guardar precios</span>
            <span wire:loading wire:target="save">Guardando...</span>
        </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
