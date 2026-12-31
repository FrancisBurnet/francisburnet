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

function createDemoTfBackend() {
    let wasmConfigured = false;
    let wasmReady;

    return async (signal) => {
        if (typeof WebAssembly !== 'object') return;
        if (!wasmConfigured) {
            await waitForDemoLoad(tf.ready(), signal);
            if (tf.getBackend() !== 'cpu') return;
            await loadDemoRuntime('tfjs-wasm-4-22-0', () => typeof tf.wasm?.setWasmPaths === 'function', signal);
            if (signal.aborted) throw signal.reason;
            tf.wasm.setThreadsCount(1);
            tf.wasm.setWasmPaths({
                'tfjs-backend-wasm.wasm': demoRuntimeUrl('tfjs-wasm-4-22-0-basic'),
                'tfjs-backend-wasm-simd.wasm': demoRuntimeUrl('tfjs-wasm-4-22-0-simd'),
                'tfjs-backend-wasm-threaded-simd.wasm': demoRuntimeUrl('tfjs-wasm-4-22-0-threaded-simd')
            });
            wasmConfigured = true;
        }
        // Backend initialization may outlive a canceled input; reuse it on the next try.
        wasmReady ??= tf.setBackend('wasm').then((ready) => {
            if (!ready) throw new Error('The browser could not start the inference runtime.');
        }).catch((error) => {
            wasmReady = undefined;
            throw error;
        });
        await waitForDemoLoad(wasmReady, signal);
    };
}
