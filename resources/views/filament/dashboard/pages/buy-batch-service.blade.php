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
        <div class="mb-6 rounded-lg border border-warning-300 bg-warning-50 p-4 text-sm font-medium text-warning-800 dark:border-warning-700 dark:bg-warning-950/40 dark:text-warning-200">
            {{ $service->unavailableReason() }}
        </div>
    @endif

    <div class="mb-4 text-sm">
        @if ($service->code === 'localizar-nss')
            <a class="text-primary-600 hover:underline dark:text-primary-400" href="{{ request()->url() }}">
                Solicitar constancias SAT por lote
            </a>
        @else
            <a class="text-primary-600 hover:underline dark:text-primary-400" href="{{ request()->url() }}?service=localizar-nss">
                Solicitar Localizar NSS por lote
            </a>
        @endif
    </div>

    <form wire:submit="submit" class="space-y-6 {{ ! $service->isAvailable() ? 'pointer-events-none opacity-50' : '' }}">
        @if ($this->quoteChanged)
            <p role="status" class="rounded-lg border border-warning-300 bg-warning-50 p-4 text-sm font-medium text-warning-800 dark:border-warning-700 dark:bg-gray-900 dark:text-warning-200">
                El importe cambió. Revisa el precio actualizado y confirma nuevamente.
            </p>
        @endif
        {{ $this->form }}

        <section class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">Resumen del lote</h2>
            <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Total de solicitudes</dt>
                    <dd class="mt-1 text-lg font-semibold font-mono tabular-nums text-right text-gray-950 dark:text-white">{{ $totalItems }}</dd>
                </div>
                <div class="text-right">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Tu precio total</dt>
                    <dd class="mt-1 text-lg font-semibold font-mono tabular-nums text-right text-gray-950 dark:text-white">{{ \Illuminate\Support\Number::currency($totalCost, 'MXN', 'es_MX') }} MXN</dd>
                    <p class="text-sm text-right"><span class="font-mono tabular-nums">{{ \Illuminate\Support\Number::currency($servicePrice, 'MXN', 'es_MX') }} MXN</span> por solicitud</p>
                    @if ($quote['special'])
                        <x-filament::badge color="gray">Precio especial</x-filament::badge>
                    @endif
                </div>
                <div class="text-right">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Saldo proyectado</dt>
                    <dd class="mt-1 text-lg font-semibold font-mono tabular-nums text-right {{ $projectedBalance < 0 ? 'text-danger-600 dark:text-danger-400' : 'text-gray-950 dark:text-white' }}">
                        {{ \Illuminate\Support\Number::currency($projectedBalance, 'MXN', 'es_MX') }} MXN
                    </dd>
                    @if ($projectedBalance < 0)
                        <p class="mt-1 text-sm font-medium text-danger-600 dark:text-danger-400">Fondos insuficientes</p>
                    @endif
                </div>
            </dl>
        </section>

        <div class="flex justify-end">
            <x-filament::button type="submit" size="lg" :disabled="$projectedBalance < 0 || ! $service->isAvailable()" wire:loading.attr="disabled" wire:target="submit">
                <span wire:loading.remove wire:target="submit">Enviar lote</span>
                <span wire:loading wire:target="submit">Procesando...</span>
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
