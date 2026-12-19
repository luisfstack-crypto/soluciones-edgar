<a href="{{ filament()->getHomeUrl() }}" aria-label="Soluciones Edgar" class="shrink-0 lg:hidden">
    @if (filament()->getId() === 'dashboard')
        <img src="{{ asset('images/favicon-32x32.png') }}" alt="Soluciones Edgar" width="32" height="32" class="h-7 w-7 sm:hidden">
        <x-application-logo class="hidden h-10 w-28 sm:inline-flex" />
    @else
        <x-application-logo class="h-10 w-28" />
    @endif
</a>
