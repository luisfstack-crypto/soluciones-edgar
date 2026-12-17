@forelse ($promotions as $promotion)
    <div class="mb-3 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
        <p class="font-semibold">{{ $promotion->name }} — {{ $promotion->bonusLabel() }} de bono</p>
        <p>Recarga mínima: ${{ number_format((float) $promotion->min_amount, 2) }} MXN</p>
        <p>Vigencia: {{ $promotion->starts_at->timezone('America/Mexico_City')->format('d/m/Y H:i') }}
            al {{ $promotion->ends_at->timezone('America/Mexico_City')->format('d/m/Y H:i') }} (Ciudad de México)</p>
    </div>
@empty
    <p>No tienes promociones disponibles en este momento.</p>
@endforelse
@if ($promotions->isNotEmpty())
    <p>Se aplicará el bono más alto que cumpla las condiciones al aprobar tu recarga.</p>
@endif
