<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-w-[44px] min-h-[44px] items-center justify-center px-4 py-2 bg-red-700 border border-transparent rounded-lg font-semibold text-sm text-white [@media(hover:hover)]:hover:bg-red-800 active:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800 transition-colors ease-in-out duration-150 motion-reduce:transition-none']) }}>
    {{ $slot }}
</button>
