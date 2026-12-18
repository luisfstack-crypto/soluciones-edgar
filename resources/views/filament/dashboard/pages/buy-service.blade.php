<x-filament-panels::page>
    @php
        $quote = $this->purchaseQuote;
        $userBalance = (float) (auth()->user()->balance ?? 0);
        $servicePrice = $quote['price'];
        $projectedBalance = $userBalance - $servicePrice;
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-1 space-y-6">
             <!-- Service Card -->
             <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden ring-1 ring-gray-950/5 dark:ring-white/10">

                 <div class="p-6">
                     <h2 class="text-xl font-bold mb-2 text-gray-900 dark:text-white">{{ $service->name }}</h2>
                     <div class="mb-4 flex flex-wrap items-center justify-end gap-2">
                         <span class="inline-flex items-center rounded-md bg-green-50 px-2 py-1 text-lg font-bold font-mono tabular-nums text-right text-green-700 ring-1 ring-inset ring-green-600/20 dark:bg-green-900/30 dark:text-green-300">
                             Tu precio: {{ \Illuminate\Support\Number::currency($quote['price'], 'MXN', 'es_MX') }} MXN
                         </span>
                         @if(filled($service->suggested_price))
                             <span class="font-mono tabular-nums text-right text-gray-600 dark:text-gray-400">
                                 Venta al público: {{ \Illuminate\Support\Number::currency((float) $service->suggested_price, 'MXN', 'es_MX') }} MXN
                             </span>
                         @endif
                         @if($quote['special'])
                             <x-filament::badge color="gray">Precio especial</x-filament::badge>
                         @endif
                     </div>
                     <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">{{ $service->description }}</p>
                     
                     <div class="border-t border-gray-100 dark:border-gray-700 pt-4">
                         <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100">Tiempo estimado</h3>
                         <p class="text-sm text-gray-500 dark:text-gray-400">{{ $service->processing_time ?? 'N/A' }}</p>
                     </div>
                     
                      <div class="border-t border-gray-100 dark:border-gray-700 pt-4 mt-4">
                         <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100">Horario</h3>
                         <p class="text-sm text-gray-500 dark:text-gray-400">{{ $service->active_schedule ?? 'N/A' }}</p>
                     </div>
                 </div>
             </div>
             
             <!-- Balance Card -->
             <div class="p-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 ring-1 ring-gray-950/5 dark:ring-white/10">
                 <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Tu Saldo Disponible</h3>
                 <p class="text-2xl font-bold font-mono tabular-nums text-right text-gray-900 dark:text-white">{{ \Illuminate\Support\Number::currency($userBalance, 'MXN', 'es_MX') }} MXN</p>
                 
                 <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                     <div class="flex items-center justify-between flex-wrap gap-2">
                         <span class="text-sm font-medium {{ $projectedBalance < 0 ? 'text-danger-600 dark:text-danger-400 font-semibold' : 'text-gray-600 dark:text-gray-400' }}">
                             Saldo después de la compra
                         </span>
                         <span class="ml-auto text-right font-mono tabular-nums text-sm font-semibold {{ $projectedBalance < 0 ? 'text-danger-600 dark:text-danger-400' : 'text-gray-900 dark:text-white' }}">
                             {{ \Illuminate\Support\Number::currency($projectedBalance, 'MXN', 'es_MX') }} MXN
                         </span>
                         @if($projectedBalance < 0)
                             <span class="inline-flex items-center gap-1.5 rounded-md bg-danger-50 px-2 py-0.5 text-[13px] font-semibold text-danger-700 ring-1 ring-inset ring-danger-600/20 dark:bg-danger-950/40 dark:text-danger-400 dark:ring-danger-500/30">
                                 <x-heroicon-m-exclamation-triangle class="h-4 w-4 shrink-0" aria-hidden="true" />
                                 Fondos insuficientes
                             </span>
                         @endif
                     </div>
                 </div>

                 @if($projectedBalance < 0)
                    <div class="mt-4 p-3 bg-red-50 dark:bg-red-900/20 rounded border border-red-200 dark:border-red-800">
                        <p class="text-sm text-red-600 dark:text-red-400">Saldo insuficiente. Por favor recarga tu billetera.</p>
                    </div>
                 @endif
             </div>
        </div>
        
        <div class="md:col-span-2">
            <form wire:submit="submit">
                @if ($this->quoteChanged)
                    <p role="status" class="mb-4 rounded-lg border border-warning-300 bg-warning-50 p-4 text-sm font-medium text-warning-800 dark:border-warning-700 dark:bg-gray-900 dark:text-warning-200">
                        El precio cambió. Revisa el precio actualizado y confirma nuevamente.
                    </p>
                @endif
                {{ $this->form }}
                
                <div class="mt-6 flex justify-end">
                    <x-filament::button type="submit" size="xl" class="w-full md:w-auto" wire:loading.attr="disabled" wire:target="submit">
                        <span wire:loading.remove wire:target="submit">Pagar y Contratar</span>
                        <span wire:loading wire:target="submit">Procesando...</span>
                    </x-filament::button>
                </div>
            </form>
        </div>
    </div>
</x-filament-panels::page>
