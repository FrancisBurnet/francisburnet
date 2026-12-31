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

    document.querySelectorAll('details[data-pdf-disclosure], details[data-notebook-disclosure]').forEach((details) => {
        const frame = details.querySelector('iframe[data-src]');
        if (!frame) return;
        const summary = details.querySelector('summary');
        const preview = frame.closest('.pdf-embed-frame') || frame;
        const status = document.createElement('p');
        status.className = 'mb-0';
        status.setAttribute('role', 'status');
        status.tabIndex = -1;
        const retry = document.createElement('button');
        retry.type = 'button';
        retry.textContent = 'Retry inline preview';
        retry.className = 'btn btn-outline-dark mt-2';
        retry.hidden = true;
        preview.before(status, retry);

        let pending = false;
        let deadline;
        let retrying = false;
        const stopWaiting = () => {
            pending = false;
            clearTimeout(deadline);
        };

        const fail = (message) => {
            if (!pending || !details.open) return;
            stopWaiting();
            preview.classList.add('d-none');
            frame.removeAttribute('src');
            status.textContent = message + ' Retry here or use the full-page link in this section.';
            retry.hidden = false;
            if (document.activeElement === status) retry.focus();
        };

        const startPreview = () => {
            pending = true;
            status.textContent = 'Loading inline preview.';
            deadline = setTimeout(() => fail('The inline preview took too long to load.'), 20_000);
            // The PDF renderer needs a sized frame while its module initializes.
            preview.classList.remove('d-none');
            preview.style.visibility = 'hidden';
            frame.src = frame.dataset.src;
        };

        frame.addEventListener('load', () => {
            if (!pending || !details.open || frame.contentDocument?.URL === 'about:blank') return;
            if (!frame.contentDocument?.querySelector('main.embed-shell > h1')) {
                fail('The inline preview could not load.');
                return;
            }
            stopWaiting();
            status.textContent = retrying ? 'Inline preview ready.' : '';
            preview.style.removeProperty('visibility');
        });

        retry.addEventListener('click', () => {
            retrying = true;
            startPreview();
            status.focus({ preventScroll: true });
            retry.hidden = true;
        });

        const syncPreview = () => {
            if (details.open) {
                if (!frame.hasAttribute('src') && retry.hidden) startPreview();
            } else {
                if ([frame, retry, status].includes(document.activeElement)) summary.focus();
                stopWaiting();
                retrying = false;
                preview.classList.add('d-none');
                frame.removeAttribute('src');
                status.textContent = '';
                retry.hidden = true;
            }
        };
        preview.classList.add('d-none');
        details.addEventListener('toggle', syncPreview);
        syncPreview();
        details.hidden = false;
    });

    if (typeof window.bootstrap?.Carousel?.getOrCreateInstance === 'function') {
        document.querySelectorAll('[data-credential-carousel]').forEach((carousel) => {
            window.bootstrap.Carousel.getOrCreateInstance(carousel);
            const slides = carousel.querySelectorAll('.carousel-item');
            carousel.setAttribute('aria-roledescription', 'carousel');
            carousel.querySelector('.carousel-inner').setAttribute('aria-live', 'polite');
            slides.forEach((slide) => slide.setAttribute('aria-roledescription', 'slide'));
            let focusedSlide;
            carousel.addEventListener('slide.bs.carousel', ({ from }) => {
                focusedSlide = slides[from]?.contains(document.activeElement) ? slides[from] : null;
            });
            carousel.addEventListener('slid.bs.carousel', ({ relatedTarget }) => {
                const stillLeavingSlide = focusedSlide?.contains(document.activeElement) || document.activeElement === document.body;
                if (focusedSlide && stillLeavingSlide) relatedTarget.querySelector('h3[tabindex="-1"]')?.focus();
                focusedSlide = null;
            });
            carousel.querySelectorAll('[data-credential-controls]').forEach((controls) => { controls.hidden = false; });
        });
    }

    const navigation = document.querySelector('.nav-shell.sticky-top');
    if (navigation) {
        const fallback = navigation.querySelector('[data-nav-fallback]');
        if (fallback && !fallback.open && !fallback.contains(document.activeElement)
            && typeof window.bootstrap?.Collapse === 'function' && typeof window.bootstrap?.Dropdown === 'function') {
            fallback.hidden = true;
            navigation.querySelectorAll('[data-nav-enhanced]').forEach((item) => { item.hidden = false; });
        }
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
