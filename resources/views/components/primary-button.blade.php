<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-w-[48px] min-h-[48px] items-center justify-center px-4 py-2 bg-sky-700 border border-transparent rounded-lg font-semibold text-sm text-white  [@media(hover:hover)]:hover:bg-sky-800 focus:bg-sky-800 active:bg-sky-900 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2 dark:focus:ring-offset-slate-800 transition-colors ease-in-out duration-150 motion-reduce:transition-none']) }}>
    {{ $slot }}
</button>
