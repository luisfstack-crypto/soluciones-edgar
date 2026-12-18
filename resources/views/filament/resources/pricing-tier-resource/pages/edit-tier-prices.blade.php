<x-filament-panels::page>
    <h2 class="text-xl font-semibold">{{ $tier->name }} ({{ $tier->base_discount_pct }}% de descuento base)</h2>
    <form wire:submit="save" class="space-y-4">
        <div class="min-w-0 md:overflow-x-auto">
            <table role="table" class="block w-full text-left text-sm md:table md:min-w-[680px]">
                <thead role="rowgroup" class="sr-only md:not-sr-only">
                    <tr role="row" class="border-b border-gray-200 dark:border-white/10">
                        <th role="columnheader" scope="col" class="p-2">Servicio</th>
                        <th role="columnheader" scope="col" class="p-2 text-right">Público</th>
                        <th role="columnheader" scope="col" class="p-2 text-right">Costo DocMX</th>
                        <th role="columnheader" scope="col" class="p-2">Precio del nivel</th>
                        <th role="columnheader" scope="col" class="p-2 text-right">Ganancia / pérdida</th>
                    </tr>
                </thead>
                <tbody role="rowgroup" class="block space-y-3 md:table-row-group md:space-y-0">
                    @php
                        $losses = [];
                        $maxBonus = $pricing->highestActiveRechargeBonusPercentage();
                    @endphp
                    @foreach ($services as $service)
                        @php
                            $value = $prices[$service->id] ?? null;
                            $price = is_numeric($value) ? (float) $value : (float) $service->price;
                            $margin = $pricing->margin($price, $service->docmxCost());
                            $effectivePrice = $maxBonus === null ? null : $pricing->effectivePrice($price, $maxBonus);
                            if ($margin !== null && $margin < 0) {
                                $losses[] = $pricing->lossDescription($service->name, $price, $service->docmxCost());
                            }
                        @endphp
                        <tr role="row" wire:key="price-{{ $service->id }}" class="block space-y-3 rounded-lg border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900 md:table-row md:space-y-0 md:rounded-none md:border-0 md:border-b md:bg-transparent md:p-0 dark:md:bg-transparent {{ $margin < 0 ? 'text-danger-600 dark:text-danger-400' : '' }}">
                            <th role="rowheader" scope="row" class="block break-words text-base font-semibold md:table-cell md:p-2 md:text-sm">
                                {{ $service->name }}
                            </th>
                            <td role="cell" class="flex flex-wrap items-baseline justify-between gap-x-3 md:table-cell md:p-2 md:text-right">
                                <span aria-hidden="true" class="font-medium md:hidden">Público</span>
                                <span class="ml-auto text-right font-mono tabular-nums">${{ number_format($service->price, 2) }}</span>
                            </td>
                            <td role="cell" class="flex flex-wrap items-baseline justify-between gap-x-3 md:table-cell md:p-2 md:text-right">
                                <span aria-hidden="true" class="font-medium md:hidden">Costo DocMX</span>
                                <span class="ml-auto text-right font-mono tabular-nums">{{ $service->docmxCost() === null ? 'Sin costo' : '$'.number_format($service->docmxCost(), 2) }}</span>
                            </td>
                            <td role="cell" class="block min-w-0 md:table-cell md:w-40 md:p-2">
                                <label for="tier-price-{{ $service->id }}" class="mb-1 block font-medium md:hidden">Precio del nivel</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input id="tier-price-{{ $service->id }}" type="number" min="0" step="0.01" wire:model.live.debounce.400ms="prices.{{ $service->id }}" placeholder="{{ $service->price }}" aria-label="Precio de {{ $service->name }}" />
                                </x-filament::input.wrapper>
                                @error('prices.'.$service->id)<span class="block break-words text-danger-600 dark:text-danger-400">{{ $message }}</span>@enderror
                            </td>
                            <td role="cell" class="block min-w-0 md:table-cell md:p-2 md:text-right">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 md:justify-end">
                                    <span aria-hidden="true" class="font-medium md:hidden">Ganancia / pérdida</span>
                                    @if ($margin === null)
                                        <x-filament::badge color="warning">Costo sin definir</x-filament::badge>
                                    @else
                                        <span class="ml-auto text-right font-mono tabular-nums">${{ number_format($margin, 2) }}</span>
                                        @if ($effectivePrice !== null && $effectivePrice < $service->docmxCost())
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
                </tbody>
            </table>
        </div>
        @if ($losses)
            <div class="text-danger-600 dark:text-danger-400 space-y-2">
                <p class="font-semibold">Precios por debajo del costo</p>
                <ul class="list-disc pl-6">@foreach ($losses as $loss)<li>{{ $loss }}</li>@endforeach</ul>
                <label class="flex gap-2 items-center"><x-filament::input.checkbox wire:model.live="confirmed" /> Confirmo que deseo guardar estos precios con pérdida.</label>
                @error('confirmed')<p>{{ $message }}</p>@enderror
            </div>
        @endif
        <x-filament::button type="submit" class="min-h-12 w-full md:w-auto xl:min-h-0" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">Guardar precios</span>
            <span wire:loading wire:target="save">Guardando...</span>
        </x-filament::button>
    </form>
</x-filament-panels::page>
