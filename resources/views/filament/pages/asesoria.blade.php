<x-filament::page>
    <div class="grid gap-5 lg:grid-cols-5">
        <section class="se-surface lg:col-span-3">
            <span class="inline-flex h-14 w-14 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-300">
                <x-heroicon-o-chat-bubble-left-right class="h-7 w-7" />
            </span>
            <h2 class="mt-5 text-2xl font-semibold text-gray-950 dark:text-white">¿Necesitas ayuda?</h2>
            <p class="mt-3 max-w-lg text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                Hola <strong>{{ auth()->user()->name }}</strong>. Puedes contactar a nuestro equipo por WhatsApp para recibir asesoría sobre tus trámites y servicios.
            </p>
            <a href="https://wa.me/5219990000000" target="_blank"
               class="mt-6 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg bg-success-700 px-6 py-3 text-sm font-semibold text-white transition-colors duration-200 motion-reduce:transition-none [@media(hover:hover)]:hover:bg-success-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-success-700 sm:w-auto">
                <x-heroicon-o-chat-bubble-oval-left class="h-5 w-5" />
                Iniciar conversación
                <x-heroicon-o-arrow-top-right-on-square class="h-4 w-4" />
            </a>
        </section>
        <section class="se-surface lg:col-span-2">
            <h2 class="text-lg font-semibold">Antes de contactar</h2>
            <ul class="mt-4 space-y-4 text-sm leading-relaxed text-gray-700 dark:text-gray-300">
                <li class="flex gap-3"><x-heroicon-o-document-text class="h-5 w-5 shrink-0 text-primary-700 dark:text-primary-300" /> Ten a la mano el número de tu pedido si ya solicitaste un trámite.</li>
                <li class="flex gap-3"><x-heroicon-o-credit-card class="h-5 w-5 shrink-0 text-primary-700 dark:text-primary-300" /> Si necesitas ayuda con una recarga, revisa el estado de tu solicitud.</li>
                <li class="flex gap-3"><x-heroicon-o-arrow-top-right-on-square class="h-5 w-5 shrink-0 text-primary-700 dark:text-primary-300" /> WhatsApp se abrirá en una nueva pestaña o en la app móvil.</li>
            </ul>
        </section>
    </div>
</x-filament::page>
