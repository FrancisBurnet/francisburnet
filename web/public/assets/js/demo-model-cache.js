// Cache only versioned, same-origin model weight files, never visitor input.
function cachedDemoWeights(basePath, revision, signal, reportBytes, reload = false) {
    const base = new URL(basePath, location.origin);
    const prefix = 'francisburnet-weights-' + base.pathname.split('/').at(-2) + '-';
    const cacheName = prefix + revision;
    const cache = revision ? window.caches?.open(cacheName).catch(() => null) : null;
    const writes = [];
    const used = new Set();
    const downloads = new AbortController();
    if (signal?.aborted) downloads.abort(signal.reason);
    else signal?.addEventListener('abort', () => downloads.abort(signal.reason), { once: true });
    const fetchWeights = (input, options) => fetch(input, {
        ...options,
        signal: downloads.signal,
        ...(reload ? { cache: 'reload' } : {})
    });

    return {
        options: {
            weightUrlConverter: revision ? async (filename) => {
                const url = new URL(filename, base);
                url.searchParams.set('v', revision);
                return url.href;
            } : undefined,
            fetchFunc: async (input, options) => {
                const url = new URL(input, base);
                if (url.origin !== location.origin || !url.pathname.startsWith(base.pathname)
                    || !url.pathname.endsWith('.bin') || (revision && url.searchParams.get('v') !== revision)
                    || (options?.method && options.method !== 'GET')) {
                    return fetchWeights(input, options);
                }

                const storage = await cache;
                used.add(url.href);
                const hit = reload ? null : await storage?.match(url.href).catch(() => null);
                if (downloads.signal.aborted) throw downloads.signal.reason;
                if (hit) return hit;

                const response = await fetchWeights(input, options);
                if (!downloads.signal.aborted && storage && response.status === 200 && !response.redirected) {
                    writes.push(storage.put(url.href, response.clone()).catch(() => {}));
                }
                return reportBytes ? trackDemoModelDownload(response, reportBytes) : response;
            }
        },
        async discardFailedLoad() {
            downloads.abort();
            const storage = await cache;
            if (!storage) return;
            // Let in-flight writes finish before removing the files used in this attempt.
            await Promise.all(writes);
            await Promise.all([...used].map((url) => storage.delete(url).catch(() => {})));
        },
        async pruneOldVersions() {
            await Promise.all(writes);
            if (!await cache) return;
            const names = await window.caches.keys();
            await Promise.all(names.filter((name) => name.startsWith(prefix) && name !== cacheName)
                .map((name) => window.caches.delete(name)));
        }
    };
}
