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
