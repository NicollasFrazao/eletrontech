// The service worker of the installable app (E9, #101, ADR 0011). It lives at the root of the site, outside Vite's
// build, so that its scope is every page.
//
// - Built assets (listed in Vite's manifest.json) are kept at install and read from the cache first: their names
//   carry a hash, so a new build is a new name.
// - Pages are read from the network first. A page is kept only when the server marks it with `X-Offline-Cache:
//   store`, which it does for the public pages read by a guest and never for a signed-in person's page or a
//   response that sets a cookie of its own: the browser hides `Set-Cookie` from a service worker, so the server
//   decides. Offline, a page kept before opens from the cache.
// - A page that is not kept, and every form post, shows the offline page when the network is gone. A post is never
//   kept: calculations stay on the server.
const VERSION = 'v1';
const ASSETS = `eletrontech-assets-${VERSION}`;
const PAGES = `eletrontech-pages-${VERSION}`;
const OFFLINE_PAGE = '/offline';
const BUILD_MANIFEST = '/build/manifest.json';
const CACHEABLE_HEADER = 'X-Offline-Cache';
const CACHEABLE_VALUE = 'store';

/**
 * The files of Vite's build manifest: each entry's file, its stylesheets and its other assets.
 */
async function builtAssets() {
    const response = await fetch(BUILD_MANIFEST, { cache: 'no-store' });

    if (!response.ok) {
        return [];
    }

    const files = new Set();

    for (const entry of Object.values(await response.json())) {
        [entry.file, ...(entry.css ?? []), ...(entry.assets ?? [])].forEach((file) => files.add(`/build/${file}`));
    }

    return [...files];
}

/**
 * Keeps the offline page, read as a guest so that it is never a person's page, and the built assets.
 */
async function install() {
    const pages = await caches.open(PAGES);
    const offline = await fetch(OFFLINE_PAGE, { credentials: 'omit', cache: 'no-store' });

    if (offline.ok) {
        await pages.put(OFFLINE_PAGE, offline);
    }

    const assets = await caches.open(ASSETS);

    // A missing manifest (the Vite dev server) leaves only the offline page kept.
    await assets.addAll(await builtAssets().catch(() => []));
}

/**
 * Drops the caches of earlier versions.
 */
async function activate() {
    const kept = new Set([ASSETS, PAGES]);
    const names = await caches.keys();

    await Promise.all(names.filter((name) => !kept.has(name)).map((name) => caches.delete(name)));
    await self.clients.claim();
}

/**
 * The offline page as kept at install, or a plain answer if it was never kept.
 */
async function offlinePage() {
    const kept = await caches.match(OFFLINE_PAGE, { cacheName: PAGES });

    return kept ?? new Response('You are offline. Connect to the internet and try again.', {
        status: 503,
        headers: { 'Content-Type': 'text/plain; charset=utf-8' },
    });
}

/**
 * A page from the network, kept when the server marks it; offline, the page kept before or the offline page.
 */
async function networkFirst(request) {
    try {
        const response = await fetch(request);

        if (response.ok && !response.redirected && response.headers.get(CACHEABLE_HEADER) === CACHEABLE_VALUE) {
            const pages = await caches.open(PAGES);

            await pages.put(request, response.clone());
        }

        return response;
    } catch {
        return (await caches.match(request, { cacheName: PAGES })) ?? offlinePage();
    }
}

/**
 * A built asset from the cache, or from the network and then kept.
 */
async function cacheFirst(request) {
    const kept = await caches.match(request, { cacheName: ASSETS });

    if (kept) {
        return kept;
    }

    const response = await fetch(request);

    if (response.ok) {
        const assets = await caches.open(ASSETS);

        await assets.put(request, response.clone());
    }

    return response;
}

self.addEventListener('install', (event) => {
    event.waitUntil(install().then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(activate());
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate' && request.method !== 'GET') {
        // A form post goes to the network and is never kept; without one, the offline page says so.
        event.respondWith(fetch(request).catch(() => offlinePage()));

        return;
    }

    if (request.method !== 'GET') {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(networkFirst(request));

        return;
    }

    if (url.pathname.startsWith('/build/') && url.pathname !== BUILD_MANIFEST) {
        event.respondWith(cacheFirst(request));
    }
});
