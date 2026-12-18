@php
    $user = auth()->user();
    $receivedBonus = $user->transactions()->where('type', 'bono_promocion')->sum('amount');
@endphp

<div class="min-w-0 rounded-lg border border-green-200 bg-green-50 px-2 py-1 text-[13px] font-medium leading-4 text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-300 sm:px-3">
    <div class="flex flex-wrap items-center justify-end gap-x-1.5">
        <span>Saldo</span>
        <span class="font-mono font-semibold tabular-nums">{{ \Illuminate\Support\Number::currency((float) $user->balance, 'MXN', 'es_MX') }}</span>
    </div>
    @if ($receivedBonus > 0)
        <div class="mt-1 flex flex-wrap items-center justify-end gap-x-1.5 text-gray-700 dark:text-gray-300" title="Bono promocional recibido (acumulado)">
            <span class="sm:hidden">Bono recibido</span>
            <span class="hidden sm:inline">Bono promocional recibido</span>
            <span class="font-mono tabular-nums">{{ \Illuminate\Support\Number::currency((float) $receivedBonus, 'MXN', 'es_MX') }}</span>
        </div>
    @endif
</div>
