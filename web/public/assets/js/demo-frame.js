document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('iframe[data-auto-height-frame]').forEach((frame) => {
        let observer;
        let resize;

        const observeContent = () => {
            observer?.disconnect();
            if (resize) window.removeEventListener('resize', resize);
            const shell = frame.contentDocument?.querySelector('.shell');
            if (!shell) return;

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

        frame.addEventListener('load', observeContent);
        observeContent();

        const container = frame.closest('details[data-demo-disclosure]');
        if (container) {
            const syncSource = () => {
                if (container.open) {
                    if (!frame.hasAttribute('src')) frame.src = frame.dataset.src;
                    frame.hidden = false;
                } else {
                    // Unload the model and stop any capture when the comparison is closed.
                    frame.hidden = true;
                    frame.removeAttribute('src');
                    frame.style.removeProperty('height');
                }
            };
            container.addEventListener('toggle', syncSource);
            syncSource();
        }
    });
});
