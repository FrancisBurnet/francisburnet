function createDemoSampleFeedback(grid, status) {
    const feedback = document.getElementById('sampleFeedback');
    const message = feedback.querySelector('.sample-feedback-message');
    const details = feedback.querySelector('button');
    const samples = document.getElementById('demo-samples');
    const sampleJump = document.getElementById('sampleJump');
    const results = document.getElementById('demo-predictions');
    const uploadJump = document.getElementById('uploadResultsJump');
    const back = document.getElementById('backToSample');
    const frame = window.frameElement;
    const host = frame?.ownerDocument.defaultView ?? window;
    let selected = null;
    let uploadControl = null;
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

    function reveal(target, onlyIfBehindNav = false) {
        // An auto-height frame's own viewport is the whole demo, not the phone screen.
        if (!frame) {
            target.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            return;
        }
        const bounds = target.getBoundingClientRect();
        const top = frame.getBoundingClientRect().top + frame.clientTop + bounds.top;
        const stickyNav = host.document.querySelector('.nav-shell');
        const navBounds = stickyNav && host.getComputedStyle(stickyNav).position === 'sticky'
            ? stickyNav.getBoundingClientRect() : null;
        if (onlyIfBehindNav && (!navBounds || navBounds.top > 1 || navBounds.bottom >= host.innerHeight ||
            top >= navBounds.bottom || top + bounds.height <= 0)) return;
        const topInset = navBounds ? Math.max(12, navBounds.bottom + 12) : 12;
        const bottom = host.innerHeight - 12;
        if (top < topInset || bounds.height > bottom - topInset) {
            host.scrollBy({ top: top - topInset, behavior: 'instant' });
        } else if (top + bounds.height > bottom) {
            host.scrollBy({ top: top + bounds.height - bottom, behavior: 'instant' });
        }
    }

    if (frame) {
        document.addEventListener('focusin', ({ target }) => {
            if (!target.matches('button:focus-visible, a[href]:focus-visible, video[controls]:focus-visible')) return;
            requestAnimationFrame(() => {
                if (document.activeElement === target && frame.ownerDocument.activeElement === frame) {
                    reveal(target, true);
                }
            });
        });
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
        // Embedded browsers can finish their own focus scroll after the handler ends.
        requestAnimationFrame(() => {
            if (document.activeElement === target) reveal(visibleTarget);
        });
    }

    sampleJump.addEventListener('click', () => jump(samples, samples.querySelector('h2')));
    const jumpToResults = () => jump(results);
    details.addEventListener('click', jumpToResults);
    uploadJump.addEventListener('click', jumpToResults);
    back.addEventListener('click', () => {
        const origin = selected ?? uploadControl;
        if (origin) jump(origin);
    });

    function select(sourceUrl, input = null) {
        selected = null;
        uploadControl = input;
        for (const button of grid.querySelectorAll('.sample-card')) {
            const active = button.dataset.src === sourceUrl;
            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', String(active));
            if (active) selected = button;
        }
        feedback.hidden = !selected;
        uploadJump.hidden = !uploadControl;
        back.hidden = !selected && !uploadControl;
        back.textContent = uploadControl ? 'Back to upload control' : 'Back to selected sample';
        followSelection = Boolean(selected);
        if (selected) {
            selected.after(feedback);
            syncStatus();
        }
    }

    return {
        selectSample: select,
        selectUpload: (input) => select('', input),
    };
}

function renderDemoSampleGallery(grid, group, samples, onSelect) {
    for (const sample of samples) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'sample-card secondary';
        button.setAttribute('aria-pressed', 'false');
        button.dataset.src = sample.src;
        button.addEventListener('click', () => onSelect(sample));

        const image = document.createElement('img');
        image.alt = '';
        image.loading = 'lazy';
        image.decoding = 'async';
        image.addEventListener('error', () => { image.style.visibility = 'hidden'; }, { once: true });
        const preview = '../images/demo-samples/' + group + '-' + sample.id;
        const compact = document.createElement('source');
        compact.media = '(max-width: 860px)';
        compact.type = 'image/webp';
        compact.srcset = preview + '-compact.webp';
        const picture = document.createElement('picture');
        picture.append(compact, image);
        image.src = preview + '.webp';

        const body = document.createElement('span');
        body.className = 'sample-card-body';
        const title = document.createElement('span');
        title.className = 'sample-card-title';
        title.textContent = sample.label;
        const note = document.createElement('span');
        note.className = 'sample-card-note';
        note.textContent = sample.note;
        body.append(title, ' ', note);
        button.append(picture, body);

        const choice = document.createElement('div');
        choice.className = 'sample-choice';
        choice.append(button);
        grid.append(choice);
    }
}
