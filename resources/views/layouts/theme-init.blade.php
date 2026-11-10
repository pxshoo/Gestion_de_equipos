<script>
    try { document.body.classList.toggle('theme-dark', localStorage.getItem('inventario-theme') === 'dark'); } catch (_) {}
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-theme-switch]');
        if (!button) return;
        const dark = document.body.classList.toggle('theme-dark');
        button.setAttribute('aria-pressed', String(dark));
        try { localStorage.setItem('inventario-theme', dark ? 'dark' : 'light'); } catch (_) {}
    });
</script>
