@if ($this->getDescription())
    <x-filament-widgets::widget class="fi-wi-chart">
        <x-filament::section :heading="$this->getHeading()">
            <div
                @if ($pollingInterval = $this->getPollingInterval())
                    wire:poll.{{ $pollingInterval }}="updateChartData"
                @endif
                class="grid min-h-44 justify-items-center content-center gap-3 text-center"
            >
                <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-300">
                    <x-heroicon-o-chart-bar class="h-6 w-6" />
                </span>
                <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $this->getDescription() }}</p>
                <p class="text-[13px] text-gray-600 dark:text-gray-300">Los pedidos del periodo aparecerán aquí.</p>
            </div>
        </x-filament::section>
    </x-filament-widgets::widget>
@else
    @include('filament-widgets::chart-widget')
@endif
