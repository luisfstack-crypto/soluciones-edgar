<div class="space-y-3">
    @forelse ($promotions as $promotion)
        <article class="rounded-xl border border-primary-200 bg-primary-50/60 p-4 text-sm dark:border-primary-400/20 dark:bg-primary-400/5">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <h3 class="flex items-center gap-2 font-semibold text-gray-950 dark:text-white">
                    <x-heroicon-o-gift class="h-5 w-5 text-primary-700 dark:text-primary-300" />
                    {{ $promotion->name }}
                </h3>
                <span class="rounded-full bg-white px-3 py-1 text-[13px] font-semibold text-primary-800 dark:bg-primary-400/10 dark:text-primary-300">{{ $promotion->bonusLabel() }} de bono</span>
            </div>
            <p class="mt-3 flex flex-wrap justify-between gap-2">Recarga mínima <strong class="se-money">{{ \Illuminate\Support\Number::currency((float) $promotion->min_amount, 'MXN', 'es_MX') }} MXN</strong></p>
            <p class="mt-2 text-[13px] text-gray-600 dark:text-gray-300">Vigencia: {{ $promotion->starts_at->timezone('America/Mexico_City')->format('d/m/Y H:i') }}
                al {{ $promotion->ends_at->timezone('America/Mexico_City')->format('d/m/Y H:i') }} (Ciudad de México)</p>
        </article>
    @empty
        <p class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm text-gray-600 dark:border-white/10 dark:bg-white/5 dark:text-gray-300">No tienes promociones disponibles en este momento.</p>
    @endforelse
    @if ($promotions->isNotEmpty())
        <p class="text-[13px] text-gray-600 dark:text-gray-300">Se aplicará el bono más alto que cumpla las condiciones al aprobar tu recarga.</p>
    @endif
</div>
