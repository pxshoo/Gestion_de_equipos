(() => {
    'use strict';
    if (window.AppMotion) return;

    const preference = window.matchMedia('(prefers-reduced-motion: reduce)');
    const running = new Map();
    const pendingForms = new Map();
    const chartAnimations = new WeakMap();
    const ease = 'cubic-bezier(0.16, 1, 0.3, 1)';

    const play = (element, frames, options = {}) => {
        if (!element?.animate || preference.matches || document.hidden || !element.getClientRects().length) return Promise.resolve();
        running.get(element)?.cancel();
        const animation = element.animate(frames, { duration: 200, easing: ease, ...options });
        running.set(element, animation);
        return animation.finished.catch(() => {}).finally(() => {
            if (running.get(element) === animation) running.delete(element);
        });
    };

    const confirm = element => play(element, [{ opacity: 0.55 }, { opacity: 1 }]);
    const enter = (element, delay = 0) => play(element,
        [{ opacity: 0.7, transform: 'translateY(4px)' }, { opacity: 1, transform: 'translateY(0)' }],
        { duration: 220, delay });

    window.AppMotion = {
        confirm,
        enter,
        exitDialog: element => play(element,
            [{ opacity: 1, transform: 'translateY(0)' }, { opacity: 0.65, transform: 'translateY(4px)' }],
            { duration: 120 }),
    };

    const clearPendingForms = () => {
        pendingForms.forEach((previous, button) => {
            button.removeAttribute('data-motion-submitting');
            if (previous === null) button.removeAttribute('aria-busy');
            else button.setAttribute('aria-busy', previous);
        });
        pendingForms.clear();
    };

    const init = () => {
        if (!document.body.classList.contains('app-page')) return;

        document.querySelectorAll('[data-motion-brand="escanor"]').forEach(brand => {
            const mark = brand.querySelector('[data-motion-brand-mark]');
            const name = brand.querySelector('[data-motion-brand-name]');
            if (!mark) return;
            const welcome = () => {
                if (!mark.naturalWidth) return;
                play(mark, [
                    { opacity: 0.55, transform: 'rotate(-60deg) scale(0.86)' },
                    { opacity: 1, transform: 'rotate(0deg) scale(1)' },
                ], { duration: 620 });
                play(name, [
                    { opacity: 0.65, clipPath: 'inset(0 100% 0 0)' },
                    { opacity: 1, clipPath: 'inset(0 0 0 0)' },
                ], { duration: 440, delay: 100 });
            };
            // Decode only the logo; page content and controls never wait for it.
            if (mark.decode) mark.decode().then(welcome).catch(() => {});
            else if (mark.complete) welcome();
            else mark.addEventListener('load', welcome, { once: true });
        });

        const loopObserver = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
            entries.forEach(({ target, isIntersecting }) => target.toggleAttribute('data-motion-offscreen', !isIntersecting));
        }) : null;
        document.querySelectorAll('.loader-orb, .loader-dots, .hr-upload-activity span, .hr-upload-spinner, .hr-upload-arrow, .hr-upload-brand-logo')
            .forEach(element => loopObserver?.observe(element));

        const page = document.querySelector('[data-motion-page]');
        const loader = document.getElementById('pageLoader');
        const showPage = () => play(page, [{ opacity: 0.85 }, { opacity: 1 }], { duration: 180 });
        if (loader && !loader.classList.contains('is-hidden')) {
            const observer = new MutationObserver(() => {
                if (loader.classList.contains('is-hidden')) { observer.disconnect(); showPage(); }
            });
            observer.observe(loader, { attributes: true, attributeFilter: ['class'] });
        } else showPage();

        document.querySelectorAll('[data-motion-list]').forEach(list => {
            const cardFor = node => node.matches('.grid-stack-item') ? node.querySelector('.widget-card') : node;
            // Only the first visible siblings receive a bounded entrance, never scroll reveals.
            [...list.children].map(cardFor).filter(element => {
                if (!element?.getClientRects().length) return false;
                const box = element.getBoundingClientRect();
                return box.top < window.innerHeight && box.bottom > 0;
            }).slice(0, 6).forEach((element, index) => enter(element, index * 24));

            new MutationObserver(records => {
                const added = new Set(records.flatMap(record => [...record.addedNodes]).filter(node => node.nodeType === Node.ELEMENT_NODE));
                [...added].slice(0, 6).forEach(node => enter(cardFor(node)));
            }).observe(list, { childList: true });
        });

        // Native <details> keeps keyboard support and remains usable without scripts.
        document.addEventListener('toggle', event => {
            if (!(event.target instanceof HTMLDetailsElement) || !event.target.open) return;
            if (event.target.matches('.hr-card-disclosure')) {
                const content = event.target.querySelector('.hr-card-disclosure-content');
                play(content, [
                    { opacity: 0.65, clipPath: 'inset(0 0 12px 0)' },
                    { opacity: 1, clipPath: 'inset(0 0 0 0)' },
                ], { duration: 240 });
                return;
            }
            [...event.target.children].filter(child => child.tagName !== 'SUMMARY').slice(0, 3)
                .forEach(child => confirm(child));
        }, true);

        document.addEventListener('shown.bs.tab', event => {
            const selector = event.target.getAttribute('data-bs-target') || event.target.getAttribute('href');
            if (selector?.startsWith('#')) confirm(document.getElementById(selector.slice(1)));
        });

        // Keep native submission, validation, submitter values and existing AJAX handlers intact.
        document.addEventListener('submit', event => {
            const form = event.target;
            const button = event.submitter;
            if (!(form instanceof HTMLFormElement) || !(button instanceof HTMLButtonElement)
                || form.method.toLowerCase() === 'dialog' || form.target === '_blank'
                || form.matches('[data-motion-submit="off"]') || form.closest('.hr-upload-body')) return;
            queueMicrotask(() => {
                if (event.defaultPrevented || !button.isConnected || button.disabled) return;
                pendingForms.set(button, button.getAttribute('aria-busy'));
                button.setAttribute('aria-busy', 'true');
                button.setAttribute('data-motion-submitting', '');
            });
        });

        const pause = () => {
            document.body.classList.toggle('app-motion-paused', document.hidden);
            if (document.hidden || preference.matches) {
                running.forEach(animation => animation.cancel());
            }
            Object.values(window.Chart?.instances || {}).forEach(chart => {
                if (document.hidden || preference.matches) chart.stop();
                if (preference.matches && !chartAnimations.has(chart)) {
                    chartAnimations.set(chart, chart.options.animation);
                    chart.options.animation = false;
                } else if (!preference.matches && chartAnimations.has(chart)) {
                    chart.options.animation = chartAnimations.get(chart);
                    chartAnimations.delete(chart);
                }
            });
        };
        document.addEventListener('visibilitychange', pause);
        preference.addEventListener('change', pause);
        window.addEventListener('pageshow', clearPendingForms);
        pause();
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
    else init();
})();
