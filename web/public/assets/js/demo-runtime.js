function demoRuntimeUrl(asset) {
    return new URL('/demo-runtime.php?asset=' + asset, location.origin).href;
}

function loadDemoRuntime(asset, isReady, signal) {
    if (signal?.aborted) return Promise.reject(signal.reason);
    if (isReady()) return Promise.resolve();

    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        function cleanup() {
            signal?.removeEventListener('abort', abort);
            script.onload = script.onerror = null;
        }
        function abort() {
            cleanup();
            script.remove();
            reject(signal.reason);
        }
        function fail() {
            cleanup();
            script.remove();
            reject(new Error('The browser inference library did not load.'));
        }
        script.src = demoRuntimeUrl(asset);
        script.onload = () => {
            if (!isReady()) return fail();
            cleanup();
            resolve();
        };
        script.onerror = fail;
        signal?.addEventListener('abort', abort, { once: true });
        document.head.appendChild(script);
    });
}
