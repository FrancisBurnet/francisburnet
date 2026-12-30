// Share one in-flight model load and allow the next action to retry a failure.
function retryableDemoLoader(load) {
    let pending;
    return () => pending ??= load().catch((error) => {
        pending = undefined;
        throw error;
    });
}

function loadDemoImage(image, src) {
    return new Promise((resolve, reject) => {
        image.onload = resolve;
        image.onerror = () => reject(new Error('The image could not be decoded. Try a JPEG or PNG.'));
        image.src = src;
    });
}

function prepareDemoVideo(video, src, signal) {
    return new Promise((resolve, reject) => {
        const listeners = new AbortController();
        const settle = (callback, value) => {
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
        video.preload = 'auto';
        video.src = src;
        video.load();
    });
}
