<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <link rel="icon" href="/images/favicon.ico">
        <link rel="icon" type="image/png" sizes="32x32" href="/images/favicon-32x32.png">
        <link rel="apple-touch-icon" href="/images/apple-touch-icon.png">
        <title>Soluciones Edgar</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
        <x-site-theme />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50 font-sans text-slate-950 antialiased dark:bg-slate-950 dark:text-white">
        <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-8 lg:px-12">
                <a href="{{ url('/') }}" class="shrink-0" aria-label="Inicio de Soluciones Edgar">
                    <x-application-logo class="h-12 w-36 sm:h-14 sm:w-48" />
                </a>
                <nav class="flex items-center gap-2 sm:gap-4" aria-label="Navegación principal">
                    <a class="se-public-nav hidden sm:inline-flex" href="#servicios">Servicios</a>
                    <a class="se-public-nav" href="{{ route('filament.dashboard.auth.login') }}">Iniciar sesión</a>
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-4 sm:px-8 lg:px-12">
            <section class="grid items-center gap-8 py-10 sm:py-14 lg:grid-cols-12 lg:gap-12 lg:py-20" aria-labelledby="welcome-title">
                <div class="lg:col-span-7">
                    <p class="mb-4 text-sm font-semibold text-sky-800 dark:text-sky-300">Plataforma de trámites digitales</p>
                    <h1 id="welcome-title" class="max-w-2xl text-4xl font-semibold leading-[1.1] tracking-tight sm:text-5xl lg:text-6xl">Tus trámites y documentos, en un solo lugar</h1>
                    <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-600 dark:text-slate-300 sm:text-lg">Solicita servicios, sigue el estado de tus pedidos y gestiona el saldo de tu cuenta desde Soluciones Edgar.</p>
                    <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ route('filament.dashboard.auth.register') }}" class="se-public-primary">
                            Crear cuenta <x-heroicon-o-arrow-right class="h-5 w-5" />
                        </a>
                        <a href="{{ route('filament.dashboard.auth.login') }}" class="se-public-secondary">Acceder a mi cuenta</a>
                    </div>
                </div>

                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:shadow-none lg:col-span-5" aria-labelledby="workflow-title">
                    <div class="border-b border-slate-200 bg-sky-50 p-5 dark:border-slate-800 dark:bg-sky-950/50 sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex h-12 w-12 items-center justify-center rounded-lg bg-white text-sky-800 dark:bg-sky-400/10 dark:text-sky-300"><x-heroicon-o-clipboard-document-check class="h-6 w-6" /></span>
                            <div><h2 id="workflow-title" class="text-lg font-semibold">Desde tu cuenta</h2><p class="text-sm text-slate-600 dark:text-slate-300">Así funciona tu portal de servicios</p></div>
                        </div>
                    </div>
                    <ol class="divide-y divide-slate-200 px-5 dark:divide-slate-800 sm:px-6">
                        @foreach ([
                            ['heroicon-o-squares-2x2', 'Elige un servicio', 'Consulta los trámites y los requisitos disponibles.'],
                            ['heroicon-o-document-text', 'Envía tu solicitud', 'Completa los datos y revisa el importe antes de contratar.'],
                            ['heroicon-o-inbox-arrow-down', 'Consulta el resultado', 'Revisa el estado de tu pedido y descarga tus documentos.'],
                        ] as [$icon, $title, $description])
                            <li class="flex items-start gap-4 py-5">
                                <x-dynamic-component :component="$icon" class="mt-0.5 h-6 w-6 shrink-0 text-sky-700 dark:text-sky-300" />
                                <div><h3 class="font-semibold">{{ $title }}</h3><p class="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $description }}</p></div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </section>

            <section id="servicios" class="border-t border-slate-200 py-10 dark:border-slate-800 sm:py-14" aria-labelledby="services-title">
                <h2 id="services-title" class="text-2xl font-semibold tracking-tight sm:text-3xl">Lo que puedes gestionar</h2>
                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ([
                        ['heroicon-o-document-duplicate', 'Servicios y documentos', 'Consulta el catálogo, solicita trámites individuales o envía constancias por lote.'],
                        ['heroicon-o-wallet', 'Saldo y recargas', 'Consulta tu saldo, solicita recargas y revisa el historial de movimientos.'],
                        ['heroicon-o-chat-bubble-left-right', 'Seguimiento y asesoría', 'Revisa el progreso de tus pedidos y contacta con nuestro equipo desde el panel.'],
                    ] as [$icon, $title, $description])
                        <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-lg bg-sky-50 text-sky-800 dark:bg-sky-950 dark:text-sky-300"><x-dynamic-component :component="$icon" class="h-6 w-6" /></span>
                            <h3 class="mt-4 text-lg font-semibold">{{ $title }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $description }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        </main>
        <footer class="border-t border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
            <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-6 sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-12">
                <div class="flex items-center gap-3"><x-application-logo class="h-10 w-28" /><span class="text-sm text-slate-600 dark:text-slate-300">&copy; {{ date('Y') }} Soluciones Edgar</span></div>
                <nav class="flex flex-wrap gap-x-5 gap-y-2 text-sm" aria-label="Enlaces de cuenta">
                    <a class="se-public-nav" href="{{ route('filament.dashboard.auth.login') }}">Mi cuenta</a>
                    <a class="se-public-nav" href="{{ route('filament.dashboard.auth.register') }}">Crear cuenta</a>
                    <a class="se-public-nav" href="{{ route('filament.admin.auth.login') }}">Administración</a>
                </nav>
            </div>
        </footer>
    </body>
</html>
