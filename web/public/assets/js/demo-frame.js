document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('iframe[data-auto-height-frame]').forEach((frame) => {
        const source = frame.dataset.src || frame.getAttribute('src');
        if (!source) return;
        const container = frame.closest('details[data-demo-disclosure]');
        const status = document.createElement('p');
        status.className = 'mb-0';
        status.setAttribute('role', 'status');
        status.setAttribute('aria-atomic', 'true');
        status.tabIndex = -1;
        const retry = document.createElement('button');
        retry.className = 'btn btn-outline-dark my-2';
        retry.type = 'button';
        retry.textContent = 'Retry embedded demo';
        retry.hidden = true;
        frame.before(status, retry);

        let observer;
        let resize;
        let deadline;
        let viewportObserver;
        let pending = false;
        let retrying = false;

        const stopWaiting = () => {
            clearTimeout(deadline);
            deadline = undefined;
            viewportObserver?.disconnect();
            viewportObserver = undefined;
        };

        const fail = (message) => {
            if (!pending) return;
            stopWaiting();
            pending = false;
            const frameFocused = document.activeElement === frame;
            frame.hidden = true;
            frame.removeAttribute('src');
            frame.style.removeProperty('height');
            status.textContent = message + ' Retry here or use the standalone link above.';
            retry.hidden = false;
            if (frameFocused) retry.focus();
        };

        const stopSizing = () => {
            observer?.disconnect();
            if (resize) window.removeEventListener('resize', resize);
            observer = undefined;
            resize = undefined;
        };

        const observeContent = (fromLoad = false) => {
            stopSizing();
            if (!pending) return;
            const doc = frame.contentDocument;
            if (doc?.URL === 'about:blank' || (!fromLoad && doc?.readyState !== 'complete')) return;
            const shell = doc?.querySelector('.shell');
            if (!shell?.querySelector('[data-demo-interactive]') || !shell.querySelector('[data-demo-unavailable]')) {
                fail('The embedded demo could not load.');
                return;
            }
            stopWaiting();
            pending = false;
            if (retrying) {
                status.textContent = shell.querySelector('[data-demo-unavailable]').hidden
                    ? 'Embedded demo ready.'
                    : 'The embedded demo is open with its fallback information.';
            }

            // Measure the content, not the document height, so the frame can shrink too.
            const updateHeight = () => {
                const height = Math.ceil(shell.getBoundingClientRect().bottom + shell.ownerDocument.defaultView.scrollY);
                if (height > 0 && frame.style.height !== height + 'px') {
                    frame.style.height = height + 'px';
                }
            };
            updateHeight();
            if ('ResizeObserver' in window) {
                observer = new ResizeObserver(() => updateHeight());
                observer.observe(shell, { box: 'border-box' });
            }
            resize = () => requestAnimationFrame(() => updateHeight());
            window.addEventListener('resize', resize);
        };

        const waitForFrame = (visibleOnly = false) => {
            pending = true;
            const startDeadline = () => {
                if (!pending) return;
                stopWaiting();
                deadline = setTimeout(() => fail('The embedded demo took too long to load.'), 20_000);
            };
            if (visibleOnly && 'IntersectionObserver' in window) {
                viewportObserver = new IntersectionObserver((entries) => {
                    if (entries.some((entry) => entry.isIntersecting)) startDeadline();
                });
                viewportObserver.observe(frame);
            } else {
                startDeadline();
            }
        };

        frame.addEventListener('load', () => observeContent(true));
        retry.addEventListener('click', () => {
            retrying = true;
            status.textContent = 'Loading embedded demo.';
            status.focus({ preventScroll: true });
            retry.hidden = true;
            waitForFrame();
            frame.hidden = false;
            frame.src = source;
        });

        if (container) {
            const syncSource = () => {
                if (container.open) {
                    if (frame.hasAttribute('src') || !retry.hidden) return;
                    waitForFrame();
                    frame.hidden = false;
                    frame.src = source;
                } else {
                    // Unload the model and stop any capture when the comparison is closed.
                    pending = false;
                    retrying = false;
                    stopWaiting();
                    stopSizing();
                    if ([frame, retry, status].includes(document.activeElement)) {
                        container.querySelector('summary').focus();
                    }
                    frame.hidden = true;
                    frame.removeAttribute('src');
                    frame.style.removeProperty('height');
                    retry.hidden = true;
                    status.textContent = '';
                }
            };
            container.addEventListener('toggle', syncSource);
            syncSource();
        } else {
            waitForFrame(true);
            observeContent();
        }
    });
});
