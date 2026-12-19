<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="icon" href="/images/favicon.ico">
        <link rel="icon" type="image/png" sizes="32x32" href="/images/favicon-32x32.png">
        <link rel="apple-touch-icon" href="/images/apple-touch-icon.png">
        <title>Soluciones Edgar</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        <x-site-theme />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-950 antialiased dark:bg-slate-950 dark:text-white">
        <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-8">
                <a href="/" wire:navigate><x-application-logo class="h-12 w-40" /></a>
                <a href="{{ url('/') }}" class="se-public-nav">Inicio</a>
            </div>
        </header>
        <main class="mx-auto grid max-w-5xl items-stretch gap-0 px-4 py-8 sm:px-8 sm:py-12 lg:grid-cols-2">
            <aside class="hidden flex-col justify-between rounded-s-xl border border-sky-200 bg-sky-50 p-10 dark:border-sky-900 dark:bg-sky-950/60 lg:flex">
                <div>
                    <x-heroicon-o-document-check class="mb-5 h-12 w-12 text-sky-800 dark:text-sky-300" />
                    <h1 class="text-3xl font-semibold tracking-tight">Accede a tus trámites</h1>
                    <p class="mt-4 text-sm leading-relaxed text-slate-600 dark:text-slate-300">Consulta tus pedidos, solicita servicios y administra tu saldo con Soluciones Edgar.</p>
                </div>
                <p class="mt-8 text-sm font-semibold text-slate-700 dark:text-slate-300">Soluciones Edgar</p>
            </aside>
            <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:shadow-none sm:p-10 lg:rounded-s-none">
                {{ $slot }}
            </section>
        </main>
        <footer class="mx-auto max-w-5xl px-4 pb-6 text-sm text-slate-600 dark:text-slate-300 sm:px-8">&copy; {{ date('Y') }} Soluciones Edgar</footer>
    </body>
</html>
