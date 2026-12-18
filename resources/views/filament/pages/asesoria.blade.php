<x-filament::page>
    <div class="flex min-h-[60vh] items-center justify-center">
        <div class="w-full max-w-lg rounded-xl border border-gray-200 bg-white p-6 text-center shadow-sm dark:border-white/10 dark:bg-gray-900 sm:p-10">
            <h2 class="text-2xl font-semibold text-gray-950 dark:text-white">¿Necesitas ayuda?</h2>

            <p class="mt-4 text-base leading-relaxed text-gray-600 dark:text-gray-300">
                Hola <strong>{{ auth()->user()->name }}</strong>,
                puedes contactar a nuestro soporte vía WhatsApp para recibir asesoría.
            </p>

            <a href="https://wa.me/5219990000000"
               target="_blank"
               class="mt-8 inline-flex min-h-12 items-center justify-center gap-2 rounded-lg bg-success-700 px-6 py-3 text-sm font-semibold text-white transition-colors duration-200 motion-reduce:transition-none [@media(hover:hover)]:hover:bg-success-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-success-700 dark:focus-visible:outline-success-400">
                Iniciar conversación
            </a>

            <p class="mt-6 text-sm text-gray-600 dark:text-gray-300">
                Se abrirá WhatsApp Web o la app móvil en una nueva pestaña.
            </p>
        </div>
    </div>
</x-filament::page>
