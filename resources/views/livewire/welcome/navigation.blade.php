<nav class="-mx-3 flex flex-1 justify-end">
    @auth
        <a
            href="{{ url('/dashboard') }}"
            class="se-public-nav"
        >
            Escritorio
        </a>
    @else
        <a
            href="{{ route('login') }}"
            class="se-public-nav"
        >
            Iniciar sesión
        </a>

        @if (Route::has('register'))
            <a
                href="{{ route('register') }}"
                class="se-public-nav"
            >
                Crear cuenta
            </a>
        @endif
    @endauth
</nav>
