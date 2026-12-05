// The installable app (E9, #101): registers the service worker of public/sw.js, which keeps the built assets and the
// public pages people open most, and shows the offline page when there is no network (ADR 0011). A static file, not
// a Vite entry, so that a page renders without a build of the assets.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch((error) => {
            console.warn('The service worker was not registered; the site works without it.', error);
        });
    });
}
