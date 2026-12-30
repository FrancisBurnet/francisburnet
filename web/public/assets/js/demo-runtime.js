function demoRuntimeUrl(asset) {
    return new URL('/demo-runtime.php?asset=' + asset, location.origin).href;
}

function loadDemoRuntime(asset, isReady) {
    if (isReady()) return Promise.resolve();

    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        function fail() {
            script.remove();
            reject(new Error('The browser inference library did not load.'));
        }
        script.src = demoRuntimeUrl(asset);
        script.onload = () => isReady() ? resolve() : fail();
        script.onerror = fail;
        document.head.appendChild(script);
    });
}
