@if (! filament()->auth()->check())
    <aside class="se-auth-context">
        <a href="{{ url('/') }}" class="self-start rounded-lg text-sm font-semibold text-primary-800 dark:text-primary-300">
            <span class="inline-flex items-center gap-2"><x-heroicon-o-arrow-left class="h-4 w-4" /> Inicio</span>
        </a>
        <div>
            <span class="mb-6 inline-flex h-14 w-14 items-center justify-center rounded-xl bg-white text-primary-700 shadow-sm dark:bg-primary-400/10 dark:text-primary-300">
                @if (filament()->getId() === 'admin')
                    <x-heroicon-o-squares-2x2 class="h-7 w-7" />
                @else
                    <x-heroicon-o-document-check class="h-7 w-7" />
                @endif
            </span>
            @if (filament()->getId() === 'admin')
                <h2 class="text-3xl font-semibold tracking-tight text-gray-950 dark:text-white">Centro de administración</h2>
                <p class="mt-4 text-sm leading-relaxed text-gray-700 dark:text-gray-300">Gestiona el catálogo, los pedidos y las recargas de los clientes desde tu panel.</p>
            @else
                <h2 class="text-3xl font-semibold tracking-tight text-gray-950 dark:text-white">Tus trámites, a tu alcance</h2>
                <p class="mt-4 text-sm leading-relaxed text-gray-700 dark:text-gray-300">Solicita documentos, consulta tus resultados y administra tu saldo desde tu cuenta.</p>
            @endif
        </div>
        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Soluciones Edgar</span>
    </aside>
@else
    <a href="{{ filament()->getHomeUrl() }}" class="mb-5 inline-flex" aria-label="Soluciones Edgar">
        <x-application-logo class="h-12 w-36" />
    </a>
@endif
