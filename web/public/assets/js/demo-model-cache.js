// Cache only versioned, same-origin model weight files, never visitor input.
function cachedDemoWeights(basePath, revision, signal, reportBytes) {
    const base = new URL(basePath, location.origin);
    const prefix = 'francisburnet-weights-' + base.pathname.split('/').at(-2) + '-';
    const cacheName = prefix + revision;
    const cache = revision ? window.caches?.open(cacheName).catch(() => null) : null;
    const writes = [];
    const fetchWeights = (input, options) => fetch(input, signal ? { ...options, signal } : options);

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
                const hit = await storage?.match(url.href).catch(() => null);
                if (signal?.aborted) throw signal.reason;
                if (hit) return hit;

                const response = await fetchWeights(input, options);
                if (storage && response.status === 200 && !response.redirected) {
                    writes.push(storage.put(url.href, response.clone()).catch(() => {}));
                }
                return reportBytes ? trackDemoModelDownload(response, reportBytes) : response;
            }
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
