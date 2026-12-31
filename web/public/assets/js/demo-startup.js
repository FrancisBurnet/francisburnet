function startBrowserDemo(initialize, { wasm = false, weightCache = false } = {}) {
    if ((wasm && typeof WebAssembly !== 'object') || typeof AbortController !== 'function' ||
        typeof fetch !== 'function' || typeof openDemoCamera !== 'function' ||
        typeof retryableDemoLoader !== 'function' || typeof loadDemoRuntime !== 'function' ||
        typeof createDemoVideoScheduler !== 'function' ||
        typeof createDemoSampleFeedback !== 'function' || typeof renderDemoSampleGallery !== 'function' ||
        (weightCache && typeof cachedDemoWeights !== 'function')) return;

    try {
        initialize();
        document.querySelector('[data-demo-interactive]').hidden = false;
        document.querySelector('[data-demo-unavailable]').hidden = true;
    } catch (error) {
        console.error('Could not start browser demo', error);
    }
}
