@php($service = $getRecord())

@if($service && !$service->isAvailable())
    <div class="absolute inset-0 z-10 flex items-center justify-center rounded-xl bg-gray-950/70 p-3 backdrop-blur-sm">
        <div class="flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm font-medium text-gray-800 shadow-lg dark:border-white/10 dark:bg-gray-900 dark:text-gray-100">
            <x-heroicon-o-clock class="h-5 w-5 shrink-0" />
            <span>
                @if ($service->is_maintenance)
                    <strong class="block">En mantenimiento</strong>
                @endif
                {{ $service->unavailableReason() }}
            </span>
        </div>
    </div>
@endif
