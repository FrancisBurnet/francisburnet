function createDemoSampleFeedback(grid, status) {
    const feedback = document.getElementById('sampleFeedback');
    const message = feedback.querySelector('.sample-feedback-message');
    const details = feedback.querySelector('button');
    const samples = document.getElementById('demo-samples');
    const sampleJump = document.getElementById('sampleJump');
    const results = document.getElementById('demo-predictions');
    const back = document.getElementById('backToSample');
    const frame = window.frameElement;
    const host = frame?.ownerDocument.defaultView ?? window;
    let selected = null;
    let followSelection = false;
    let revealRequest;

    function keepFeedbackVisible() {
        if (!followSelection || revealRequest) return;
        revealRequest = requestAnimationFrame(() => {
            revealRequest = 0;
            if (followSelection && selected) reveal(selected.parentElement);
        });
    }

    const syncStatus = () => {
        message.textContent = status.textContent;
        keepFeedbackVisible();
    };
    // The existing status region announces updates once; the nearby copy is visual only.
    new MutationObserver(syncStatus).observe(status, { childList: true, characterData: true, subtree: true });

    function reveal(target) {
        // An auto-height frame's own viewport is the whole demo, not the phone screen.
        if (!frame) {
            target.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            return;
        }
        const bounds = target.getBoundingClientRect();
        const top = frame.getBoundingClientRect().top + frame.clientTop + bounds.top;
        const stickyNav = host.document.querySelector('.nav-shell');
        const topInset = stickyNav && host.getComputedStyle(stickyNav).position === 'sticky'
            ? Math.max(12, stickyNav.getBoundingClientRect().bottom + 12) : 12;
        const bottom = host.innerHeight - 12;
        if (top < topInset || bounds.height > bottom - topInset) {
            host.scrollBy({ top: top - topInset, behavior: 'instant' });
        } else if (top + bounds.height > bottom) {
            host.scrollBy({ top: top + bounds.height - bottom, behavior: 'instant' });
        }
    }

    const stopFollowing = () => { followSelection = false; };
    const navigationEvents = ['keydown', 'pointerdown', 'touchmove', 'wheel'];
    for (const target of new Set([window, host])) {
        for (const event of navigationEvents) {
            target.addEventListener(event, stopFollowing, { passive: true, capture: true });
        }
    }
    window.addEventListener('pagehide', ({ persisted }) => {
        stopFollowing();
        if (persisted || host === window) return;
        for (const event of navigationEvents) {
            host.removeEventListener(event, stopFollowing, true);
        }
    });
    if ('ResizeObserver' in window) {
        new ResizeObserver(keepFeedbackVisible).observe(grid.closest('.shell'));
    }

    function jump(target, visibleTarget = target) {
        stopFollowing();
        target.focus({ preventScroll: true });
        reveal(visibleTarget);
    }

    sampleJump.addEventListener('click', () => jump(samples, samples.querySelector('h2')));
    details.addEventListener('click', () => jump(results));
    back.addEventListener('click', () => {
        if (selected) jump(selected);
    });

    return (sourceUrl) => {
        selected = null;
        for (const button of grid.querySelectorAll('.sample-card')) {
            const active = button.dataset.src === sourceUrl;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
            if (active) selected = button;
        }
        feedback.hidden = back.hidden = !selected;
        followSelection = Boolean(selected);
        if (selected) {
            selected.after(feedback);
            syncStatus();
        }
    };
}
