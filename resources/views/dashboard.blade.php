<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-slate-950 dark:text-white">{{ __('Dashboard') }}</h2>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-8">
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:shadow-none sm:p-8">
            <x-application-logo class="h-14 w-44" />
            <h1 class="mt-5 text-2xl font-semibold text-slate-950 dark:text-white">Bienvenido a tu cuenta</h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">Consulta los servicios y administra tus solicitudes desde tu panel.</p>
            <a href="{{ url(auth()->user()->is_admin ? '/admin' : '/app') }}" class="se-public-primary mt-6 w-full sm:w-auto">Ir a mi panel <x-heroicon-o-arrow-right class="h-5 w-5" /></a>
        </section>
    </div>
</x-app-layout>
