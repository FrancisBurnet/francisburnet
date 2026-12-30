document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('a[target="_blank"]').forEach((link) => {
        const existingRel = (link.getAttribute('rel') || '')
            .split(/\s+/)
            .filter(Boolean);
        const relValues = new Set(existingRel);
        relValues.add('noopener');
        relValues.add('noreferrer');
        link.setAttribute('rel', Array.from(relValues).join(' '));
    });

    const mainContent = document.getElementById('main-content');
    if (mainContent && !mainContent.hasAttribute('tabindex')) {
        mainContent.setAttribute('tabindex', '-1');
    }

    const navigation = document.querySelector('.nav-shell.sticky-top');
    if (navigation) {
        document.addEventListener('focusin', ({ target }) => {
            if (!target.matches(':focus-visible') || !target.closest('main, footer')) return;

            // The browser may scroll after dispatching focus. Measure the final position.
            requestAnimationFrame(() => {
                if (document.activeElement !== target || getComputedStyle(navigation).position !== 'sticky') return;
                const nav = navigation.getBoundingClientRect();
                const item = target.getBoundingClientRect();
                if (nav.top > 1 || nav.bottom >= window.innerHeight || item.top >= nav.bottom + 6) return;
                window.scrollBy({ top: item.top - nav.bottom - 6, behavior: 'instant' });
            });
        });
    }
});
