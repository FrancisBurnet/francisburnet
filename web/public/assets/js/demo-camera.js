async function openDemoCamera(video, facingMode, signal) {
    const devices = navigator.mediaDevices;
    if (!devices?.getUserMedia) {
        throw new Error('Camera access is unavailable. Try a built-in sample or upload instead.');
    }

    let stream;
    try {
        stream = await devices.getUserMedia({
            video: { facingMode: { ideal: facingMode }, width: { ideal: 960 }, height: { ideal: 540 } },
            audio: false
        });
    } catch (error) {
        if (signal.aborted || error.name !== 'OverconstrainedError') throw error;
        stream = await devices.getUserMedia({ video: true, audio: false });
    }

    const stopTracks = () => stream.getTracks().forEach((track) => track.stop());
    if (signal.aborted) {
        stopTracks();
        return null;
    }

    signal.addEventListener('abort', stopTracks, { once: true });
    video.srcObject = stream;
    const playback = video.play();
    let onAbort;
    try {
        await Promise.race([
            playback,
            new Promise((resolve) => {
                onAbort = resolve;
                if (signal.aborted) resolve();
                else signal.addEventListener('abort', onAbort, { once: true });
            })
        ]);
    } catch (error) {
        stopTracks();
        throw error;
    } finally {
        signal.removeEventListener('abort', onAbort);
    }
    return signal.aborted ? null : stream;
}

function demoCameraErrorMessage(error) {
    const fallback = ' Try a built-in sample or upload instead.';
    switch (error?.name) {
        case 'NotAllowedError':
        case 'SecurityError':
            return 'Camera permission was denied.' + fallback;
        case 'NotFoundError':
            return 'No camera was found.' + fallback;
        case 'NotReadableError':
            return 'The camera is busy or could not be read.' + fallback;
        default:
            return 'Could not start the camera.' + fallback;
    }
}

function createDemoCameraReadout(button, status, startButton) {
    let latest = '';
    button.addEventListener('click', () => {
        if (!latest) return;
        const message = 'Camera prediction: ' + latest;
        status.textContent = status.textContent === message
            ? 'Camera prediction unchanged. ' + latest
            : message;
    });

    return {
        update(summary) {
            latest = summary;
            if (button.hidden) button.hidden = false;
        },
        clear() {
            const wasFocused = document.activeElement === button;
            latest = '';
            if (!button.hidden) button.hidden = true;
            if (wasFocused) startButton.focus({ preventScroll: true });
        }
    };
}

function watchDemoCameraVisibility(onLeave) {
    const stop = () => onLeave('Camera stopped when you left the demo. Start it again, choose a sample, or upload.');
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) stop();
    });
    window.addEventListener('pagehide', stop);
}
