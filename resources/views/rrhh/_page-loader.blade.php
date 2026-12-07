<div data-escanor-page-loader class="hr-page-loader" hidden>
    <x-rrhh.loading-mark label="Cargando tu espacio…"/>
</div>
<script>
    (() => {
        const loader = document.currentScript.previousElementSibling;
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let dismissed = false;
        let fallback;
        const dismiss = (immediate = false) => {
            if (dismissed && !immediate) return;
            dismissed = true;
            clearTimeout(fallback);
            loader.classList.add('is-hidden');
            if (immediate || reduced) loader.hidden = true;
            else setTimeout(() => { loader.hidden = true; }, 160);
        };
        const ready = () => dismiss();
        // Hidden by default: blocked scripts never leave a cover over the page.
        loader.hidden = false;
        fallback = setTimeout(() => dismiss(true), 2000);
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready, { once: true });
        else ready();
        window.addEventListener('pagehide', () => dismiss(true));
        window.addEventListener('pageshow', event => { if (event.persisted) dismiss(true); });
    })();
</script>
