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
