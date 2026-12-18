<x-filament-panels::page>
    <h2 class="text-xl font-semibold">{{ $tier->name }} ({{ $tier->base_discount_pct }}% de descuento base)</h2>
    <form wire:submit="save" class="space-y-4">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b"><th>Servicio</th><th>Público</th><th>Costo DocMX</th><th>Precio del nivel</th><th>Ganancia / pérdida</th></tr>
                </thead>
                <tbody>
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
                        <tr wire:key="price-{{ $service->id }}" class="border-b {{ $margin < 0 ? 'text-danger-600 dark:text-danger-400' : '' }}">
                            <td class="py-2 pr-3">{{ $service->name }}</td>
                            <td>${{ number_format($service->price, 2) }}</td>
                            <td>{{ $service->docmxCost() === null ? 'Sin costo' : '$'.number_format($service->docmxCost(), 2) }}</td>
                            <td class="p-2">
                                <x-filament::input.wrapper>
                                    <x-filament::input type="number" min="0" step="0.01" wire:model.live.debounce.400ms="prices.{{ $service->id }}" placeholder="{{ $service->price }}" aria-label="Precio de {{ $service->name }}" />
                                </x-filament::input.wrapper>
                                @error('prices.'.$service->id)<span class="text-danger-600">{{ $message }}</span>@enderror
                            </td>
                            <td>
                                @if ($margin === null)
                                    <x-filament::badge color="warning">Costo sin definir</x-filament::badge>
                                @else
                                    ${{ number_format($margin, 2) }}
                                    @if ($effectivePrice !== null && $effectivePrice < $service->docmxCost())
                                        <div>
                                            <x-filament::badge color="warning">
                                                Con bono de {{ number_format($maxBonus, 2) }}%: ${{ number_format($effectivePrice, 2) }} (precio efectivo inferior al costo)
                                            </x-filament::badge>
                                        </div>
                                    @endif
                                @endif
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
        <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">Guardar precios</span>
            <span wire:loading wire:target="save">Guardando...</span>
        </x-filament::button>
    </form>
</x-filament-panels::page>
