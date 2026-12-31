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
    const tracks = stream.getVideoTracks();
    const disconnected = () => new DOMException('Camera disconnected.', 'CameraDisconnectedError');
    const frameEvents = ['loadeddata', 'canplay', 'resize'];
    let onAbort;
    let onEnded;
    let onFrame;
    let deadline;
    try {
        if (!tracks.some((track) => track.readyState === 'live')) throw disconnected();
        const interruption = new Promise((resolve, reject) => {
            onAbort = resolve;
            signal.addEventListener('abort', onAbort, { once: true });
            onEnded = () => reject(disconnected());
            tracks.forEach((track) => track.addEventListener('ended', onEnded, { once: true }));
            deadline = setTimeout(() => {
                reject(new DOMException('Camera preview did not start.', 'CameraPlaybackTimeoutError'));
            }, 12_000);
        });
        const firstFrame = new Promise((resolve) => {
            onFrame = () => {
                if (tracks.some((track) => track.readyState === 'live' && !track.muted) &&
                    video.srcObject === stream && video.readyState >= video.HAVE_CURRENT_DATA &&
                    video.videoWidth > 0 && video.videoHeight > 0) resolve();
            };
            frameEvents.forEach((event) => video.addEventListener(event, onFrame));
            tracks.forEach((track) => track.addEventListener('unmute', onFrame));
        });
        video.srcObject = stream;
        onFrame();
        const playback = new Promise((resolve) => resolve(video.play()));
        await Promise.race([interruption, Promise.all([playback, firstFrame])]);
        if (!signal.aborted && !tracks.some((track) => track.readyState === 'live')) throw disconnected();
    } catch (error) {
        signal.removeEventListener('abort', stopTracks);
        stopTracks();
        throw error;
    } finally {
        clearTimeout(deadline);
        signal.removeEventListener('abort', onAbort);
        tracks.forEach((track) => track.removeEventListener('ended', onEnded));
        tracks.forEach((track) => track.removeEventListener('unmute', onFrame));
        frameEvents.forEach((event) => video.removeEventListener(event, onFrame));
    }
    return signal.aborted ? null : stream;
}

function watchDemoCameraTracks(stream, signal, onInterrupt) {
    if (signal.aborted) return false;
    const tracks = stream.getVideoTracks();
    const disconnect = () => onInterrupt('Camera disconnected. Try a built-in sample or upload.');
    const mute = () => onInterrupt('The camera feed was interrupted. Restart the camera or try a built-in sample or upload.');
    for (const track of tracks) {
        track.addEventListener('ended', disconnect, { signal });
        track.addEventListener('mute', mute, { signal });
    }
    if (tracks.some((track) => track.readyState === 'live' && !track.muted)) return true;
    if (tracks.some((track) => track.readyState === 'live')) mute();
    else disconnect();
    return false;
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
        case 'CameraDisconnectedError':
            return 'Camera disconnected before the preview started.' + fallback;
        case 'CameraPlaybackTimeoutError':
            return 'The camera preview took too long to start.' + fallback;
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
