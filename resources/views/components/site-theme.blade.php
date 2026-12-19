<script>
    (() => {
        const preference = window.matchMedia('(prefers-color-scheme: dark)');
        const applyTheme = () => {
            const theme = localStorage.getItem('theme') ?? 'system';
            document.documentElement.classList.toggle('dark', theme === 'dark' || (theme === 'system' && preference.matches));
        };
        applyTheme();
        preference.addEventListener('change', applyTheme);
        window.addEventListener('storage', applyTheme);
    })();
</script>
