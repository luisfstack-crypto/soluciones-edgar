<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <link rel="icon" href="/images/favicon.ico">
        <link rel="icon" type="image/png" sizes="16x16" href="/images/favicon-16x16.png">
        <link rel="icon" type="image/png" sizes="32x32" href="/images/favicon-32x32.png">
        <link rel="apple-touch-icon" href="/images/apple-touch-icon.png">

        <title>Soluciones Edgar</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">

        <script>
            const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
            const applyTheme = () => {
                const theme = localStorage.getItem('theme') ?? 'system';
                document.documentElement.classList.toggle('dark', theme === 'dark' || (theme === 'system' && systemTheme.matches));
            };
            applyTheme();
            systemTheme.addEventListener('change', applyTheme);
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-white">
        <div class="mx-auto flex min-h-screen w-full max-w-6xl flex-col px-5 sm:px-10 lg:px-12">
            <header class="flex items-center border-b border-slate-200 py-5 dark:border-slate-800 sm:py-7">
                <img src="{{ asset('images/logo.png') }}" alt="Soluciones Edgar" width="941" height="339" class="h-auto w-44 dark:hidden sm:w-52">
                <img src="{{ asset('images/logo-dark.png') }}" alt="Soluciones Edgar" width="941" height="339" class="hidden h-auto w-44 dark:block sm:w-52">
            </header>

            <main class="flex flex-1 flex-col justify-center gap-8 py-9 sm:gap-12 sm:py-14 lg:grid lg:grid-cols-2 lg:items-center lg:gap-16">
                <section aria-labelledby="welcome-title">
                    <h1 id="welcome-title" class="text-4xl font-bold leading-tight tracking-tight sm:text-5xl">
                        Tus trámites y servicios en un solo lugar
                    </h1>
                    <p class="mt-4 max-w-lg text-base leading-relaxed text-slate-600 dark:text-slate-300 sm:text-lg">
                        Accede a tu cuenta para solicitar documentos, consultar tus pedidos y gestionar tu saldo.
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                        @auth
                            <a href="{{ route(auth()->user()->is_admin ? 'filament.admin.pages.dashboard' : 'filament.dashboard.pages.dashboard') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-lg bg-sky-700 px-6 py-3 text-base font-semibold text-white hover:bg-sky-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-sky-700 dark:focus-visible:outline-sky-400">
                                Ir al panel
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 12h16m-7-7 7 7-7 7" />
                                </svg>
                            </a>
                        @else
                            <a href="{{ route('filament.dashboard.auth.login') }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-lg bg-sky-700 px-6 py-3 text-base font-semibold text-white hover:bg-sky-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-sky-700 dark:focus-visible:outline-sky-400">
                                Iniciar sesión
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 12h16m-7-7 7 7-7 7" />
                                </svg>
                            </a>
                            <a href="{{ route('filament.dashboard.auth.register') }}" class="inline-flex min-h-12 items-center justify-center rounded-lg border border-slate-400 bg-white px-6 py-3 text-base font-semibold text-slate-800 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-sky-700 dark:border-slate-500 dark:bg-slate-900 dark:text-white dark:hover:bg-slate-800 dark:focus-visible:outline-sky-400">
                                Crear cuenta
                            </a>
                        @endauth
                    </div>
                </section>

                <section aria-labelledby="services-title" class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900 sm:p-8">
                    <h2 id="services-title" class="text-xl font-semibold">Servicios de la plataforma</h2>
                    <ul class="mt-2 divide-y divide-slate-200 dark:divide-slate-700">
                        <li class="flex items-start gap-4 py-4 sm:py-5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-800 dark:bg-sky-950 dark:text-sky-300">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8m-6-6 6 6m-6-6v6h6M8 13h8m-8 4h6" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-semibold">Solicitudes de documentos</h3>
                                <p class="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300">Solicita los trámites disponibles en el catálogo de servicios.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-4 py-4 sm:py-5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-800 dark:bg-sky-950 dark:text-sky-300">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5H6a2 2 0 0 0-2 2V20a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V6.5a2 2 0 0 0-2-2h-3m-6 0a3 3 0 1 1 6 0m-6 0v1h6v-1M8 12h8m-8 5h8" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-semibold">Seguimiento de pedidos</h3>
                                <p class="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300">Consulta el estado de tus solicitudes y descarga tus resultados.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-4 pt-4 sm:pt-5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-800 dark:bg-sky-950 dark:text-sky-300">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Zm0 0 14-4v4m4 6h-5a2 2 0 0 0 0 4h5" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-semibold">Saldo y recargas</h3>
                                <p class="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300">Revisa tu saldo, solicita recargas y consulta tus movimientos.</p>
                            </div>
                        </li>
                    </ul>
                </section>
            </main>

            <footer class="border-t border-slate-200 py-5 text-sm text-slate-600 dark:border-slate-800 dark:text-slate-300">
                &copy; {{ date('Y') }} Soluciones Edgar
            </footer>
        </div>
    </body>
</html>
