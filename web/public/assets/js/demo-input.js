const demoModelDeadlineMs = 120_000;

function createDemoVideoScheduler() {
    const minimumIntervalMs = 100;
    let cancelPending;
    let previousVideo;
    let previousFrame;
    let lastRun = -Infinity;

    function cancel() {
        cancelPending?.();
        cancelPending = undefined;
    }

    function schedule(video, predict) {
        cancel();
        if (video !== previousVideo) {
            previousVideo = video;
            previousFrame = undefined;
            lastRun = -Infinity;
        }

        function onFrame(now, metadata) {
            cancelPending = undefined;
            if (video.paused || video.ended) return;
            const frame = metadata?.presentedFrames ?? video.currentTime;
            if (video.readyState < 2 || frame === previousFrame || now - lastRun < minimumIntervalMs) {
                schedule(video, predict);
                return;
            }
            previousFrame = frame;
            lastRun = now;
            predict(video);
        }

        if (typeof video.requestVideoFrameCallback === 'function' && typeof video.cancelVideoFrameCallback === 'function') {
            const id = video.requestVideoFrameCallback(onFrame);
            cancelPending = () => video.cancelVideoFrameCallback(id);
        } else {
            const id = requestAnimationFrame(onFrame);
            cancelPending = () => cancelAnimationFrame(id);
        }
    }

    function reset() {
        cancel();
        previousVideo = undefined;
        previousFrame = undefined;
        lastRun = -Infinity;
    }

    return { schedule, cancel, reset };
}

// Share one in-flight load. A timeout or explicit cancellation clears it for retry.
function retryableDemoLoader(load, deadlineMs = demoModelDeadlineMs) {
    let active;
    let ready;
    const cancelButtons = [...document.querySelectorAll('[data-cancel-model]')];
    const progressMessages = [...document.querySelectorAll('[data-model-download]')];
    const showDownload = (message) => {
        progressMessages.forEach((element) => { element.textContent = message; });
    };
    const showCancel = (visible) => {
        cancelButtons.forEach((button) => {
            if (!visible && document.activeElement === button) {
                const selected = document.querySelector('.sample-card[aria-pressed="true"]');
                (selected ?? document.getElementById('status')).focus({ preventScroll: true });
            }
            button.hidden = !visible;
        });
    };
    const cancel = () => active?.abort(new Error('Model loading was canceled.'));
    cancelButtons.forEach((button) => button.addEventListener('click', cancel));
    window.addEventListener('pagehide', cancel);
    window.addEventListener('offline', () => {
        active?.abort(new Error('The browser went offline during model loading. Reconnect to the network.'));
    });

    function start() {
        if (ready) return ready;
        if (active) return active.pending;

        const controller = new AbortController();
        const { signal } = controller;
        active = controller;
        showCancel(true);
        let received = 0;
        let lastUpdate = -Infinity;
        const reportBytes = (bytes) => {
            if (signal.aborted || active !== controller) return;
            received += bytes;
            const now = performance.now();
            if (received >= 500_000 && now - lastUpdate >= 4000) {
                showDownload('Model download: ' + (received / 1_000_000).toFixed(1) + ' MB received.');
                lastUpdate = now;
            }
        };
        const timer = setTimeout(() => controller.abort(
            new Error('Model loading timed out. Check your connection.')
        ), deadlineMs);
        const work = Promise.resolve().then(() => {
            if (signal.aborted) throw signal.reason;
            return load(signal, reportBytes);
        });
        active.pending = waitForDemoLoad(work, signal).then(() => {
            ready = Promise.resolve();
        }).finally(() => {
            clearTimeout(timer);
            active = undefined;
            showDownload('');
            showCancel(false);
        });
        return active.pending;
    }
    start.cancel = cancel;
    return start;
}

function trackDemoModelDownload(response, reportBytes) {
    if (!response.ok || !response.body || typeof TransformStream !== 'function') return response;
    const body = response.body.pipeThrough(new TransformStream({
        transform(chunk, controller) {
            reportBytes(chunk.byteLength);
            controller.enqueue(chunk);
        }
    }));
    return new Response(body, { status: response.status, statusText: response.statusText, headers: response.headers });
}

function waitForDemoLoad(work, signal) {
    return new Promise((resolve, reject) => {
        const abort = () => reject(signal.reason);
        if (signal.aborted) abort();
        else signal.addEventListener('abort', abort, { once: true });
        work.then(resolve, reject).finally(() => signal.removeEventListener('abort', abort));
    });
}

function loadDemoImage(image, src, file, signal) {
    return new Promise((resolve, reject) => {
        function finish(error) {
            clearTimeout(deadline);
            image.onload = null;
            image.onerror = null;
            signal?.removeEventListener('abort', cancel);
            if (error) reject(error);
            else resolve();
        }

        function cancel() {
            finish(signal.reason);
            image.removeAttribute('src');
        }

        const deadline = setTimeout(() => {
            finish(new Error(file ? 'The image took too long to decode. Try a smaller JPEG or PNG.'
                : 'The sample image took too long to load. Try the sample again or upload an image.'));
            image.removeAttribute('src');
        }, 15_000);
        image.onload = () => finish();
        image.onerror = () => {
            const heif = file && (/\.(heic|heif)$/i.test(file.name) || /^image\/(heic|heif)(-sequence)?$/i.test(file.type));
            const guidance = heif ? ' Your browser could not open this HEIC or HEIF photo. Export it as JPEG or PNG and try again.'
                : file ? ' Try a JPEG or PNG.' : ' Try the sample again or upload an image.';
            finish(new Error('The image could not be decoded.' + guidance));
        };
        if (signal?.aborted) return cancel();
        signal?.addEventListener('abort', cancel, { once: true });
        image.src = src;
    });
}

function prepareDemoImageForInference(image) {
    const { naturalWidth, naturalHeight } = image;
    const maxEdge = 1024;
    const longestEdge = Math.max(naturalWidth, naturalHeight);
    if (longestEdge <= maxEdge) return image;

    const scale = maxEdge / longestEdge;
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(naturalWidth * scale));
    canvas.height = Math.max(1, Math.round(naturalHeight * scale));
    const context = canvas.getContext('2d');
    if (!context) throw new Error('The image could not be prepared. Try a smaller JPEG or PNG.');
    context.imageSmoothingQuality = 'high';
    context.drawImage(image, 0, 0, canvas.width, canvas.height);
    return canvas;
}

function prepareDemoVideo(video, src, signal) {
    return new Promise((resolve, reject) => {
        const listeners = new AbortController();
        let deadline;
        const settle = (callback, value) => {
            clearTimeout(deadline);
            listeners.abort();
            signal.removeEventListener('abort', cancel);
            callback(value);
        };
        const cancel = () => settle(reject, signal.reason);
        if (signal.aborted) return cancel();

        const options = { once: true, signal: listeners.signal };
        const ready = () => settle(resolve);
        video.addEventListener('loadeddata', ready, options);
        video.addEventListener('canplay', ready, options);
        video.addEventListener('error', () => settle(reject, new Error(
            'The video could not be decoded. Try an MP4 or WebM file supported by your browser.'
        )), options);
        signal.addEventListener('abort', cancel, { once: true });
        deadline = setTimeout(() => settle(reject, new Error(
            'The first video frame took too long to decode. Try a shorter MP4 or WebM file.'
        )), 15_000);
        video.preload = 'auto';
        video.src = src;
        video.load();
    });
}

function classifyPausedDemoFrames(video, signal, predict, render, fail) {
    let requested = null;
    let busy = false;

    async function classifyLatest() {
        if (busy) return;
        busy = true;
        try {
            while (requested && !signal.aborted) {
                const frame = requested;
                const isCurrent = () => requested === frame && !signal.aborted &&
                    video.paused && !video.seeking && !video.ended && video.currentTime === frame.time;
                try {
                    const prediction = await predict(video);
                    if (prediction !== null && isCurrent()) render(prediction, frame.time);
                } catch (error) {
                    if (isCurrent()) fail(error);
                } finally {
                    if (requested === frame) requested = null;
                }
            }
        } finally {
            busy = false;
        }
    }

    const discard = () => { requested = null; };
    video.addEventListener('seeking', discard, { signal });
    video.addEventListener('play', discard, { signal });
    video.addEventListener('seeked', () => {
        if (!video.paused || video.seeking || video.ended || video.readyState < 2) return;
        requested = { time: video.currentTime };
        classifyLatest();
    }, { signal });
}
