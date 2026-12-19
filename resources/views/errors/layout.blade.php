<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title', 'Soluciones Edgar') | Soluciones Edgar</title>
    <link rel="icon" href="/images/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="/images/favicon-32x32.png">
    <link rel="apple-touch-icon" href="/images/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    <x-site-theme />
    <style>
        /* Standalone error layout uses Tailwind's slate and sky palette. */
        :root {
            color-scheme: light;
            font-family: Figtree, ui-sans-serif, system-ui, sans-serif;
            --se-canvas: rgb(248 250 252);
            --se-surface: white;
            --se-border: rgb(226 232 240);
            --se-ink: rgb(15 23 42);
            --se-muted: rgb(71 85 105);
            --se-accent: rgb(3 105 161);
            --se-tint: rgb(240 249 255);
        }
        :root.dark {
            color-scheme: dark;
            --se-canvas: rgb(2 6 23);
            --se-surface: rgb(15 23 42);
            --se-border: rgb(51 65 85);
            --se-ink: rgb(248 250 252);
            --se-muted: rgb(203 213 225);
            --se-tint: rgb(8 47 73);
        }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; padding: 24px 16px; display: grid; place-items: center; color: var(--se-ink); background: var(--se-canvas); }
        main { width: min(100%, 560px); border: 1px solid var(--se-border); border-radius: 12px; background: var(--se-surface); padding: clamp(24px, 6vw, 40px); }
        .se-error-brand { display: inline-flex; align-items: center; margin-bottom: 32px; }
        .se-error-brand img { width: 160px; max-width: 100%; height: auto; object-fit: contain; }
        .se-error-brand .se-logo-dark, .dark .se-error-brand .se-logo-light { display: none; }
        .dark .se-error-brand .se-logo-dark { display: block; }
        .se-error-code { display: inline-block; margin: 0; padding: 8px 14px; border-radius: 8px; background: var(--se-tint); color: var(--se-ink); font: 700 20px ui-monospace, monospace; }
        h1 { margin: 16px 0 12px; font-size: clamp(25px, 6vw, 36px); line-height: 1.15; }
        .message, .document-help { margin: 0; color: var(--se-muted); font-size: 16px; line-height: 1.65; }
        .document-help { margin-top: 12px; }
        .actions { margin-top: 26px; }
        .button { display: inline-flex; min-height: 48px; align-items: center; justify-content: center; padding: 0 20px; border-radius: 8px; background: var(--se-accent); color: white; font-size: 15px; font-weight: 600; text-decoration: none; transition: background-color 180ms; }
        .button:focus-visible { outline: 2px solid var(--se-ink); outline-offset: 3px; }
        @media (hover: hover) { .button:hover { background: rgb(7 89 133); } }
        @media (max-width: 480px) { .button { width: 100%; } }
        @media (prefers-reduced-motion: reduce) { .button { transition: none; } }
    </style>
</head>
<body>
    <main>
        <a class="se-error-brand" href="{{ url('/') }}" aria-label="Soluciones Edgar, inicio">
            <img class="se-logo-light" src="/images/logo.png" alt="Soluciones Edgar">
            <img class="se-logo-dark" src="/images/logo-dark.png" alt="Soluciones Edgar">
        </a>
        <div><p class="se-error-code" aria-label="Error @yield('code')">@yield('code')</p></div>
        <h1>@yield('heading')</h1>
        <p class="message">@yield('message')</p>
        @yield('extra')
        <div class="actions">
            <a class="button" href="@yield('button-url', url('/'))">@yield('button-label', 'Volver al inicio')</a>
        </div>
    </main>
</body>
</html>
