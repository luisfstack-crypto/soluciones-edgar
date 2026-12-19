@php
    $user = auth()->user();
    $receivedBonus = $user->transactions()->where('type', 'bono_promocion')->sum('amount');
@endphp

<div class="se-wallet" aria-label="Información de saldo">
    <div>
        <span class="font-medium">Saldo disponible</span>
        <span class="se-money font-semibold">{{ \Illuminate\Support\Number::currency((float) $user->balance, 'MXN', 'es_MX') }}</span>
    </div>
    @if ($receivedBonus > 0)
        <div class="se-wallet-bonus" title="Bono promocional recibido acumulado">
            <span class="sm:hidden">Bono recibido</span>
            <span class="hidden sm:inline">Bono promocional recibido</span>
            <span class="se-money">{{ \Illuminate\Support\Number::currency((float) $receivedBonus, 'MXN', 'es_MX') }}</span>
        </div>
    @endif
</div>
