// Installable app: shows offline.html when the internet is down (pages are never cached: data is always live).
const OFFLINE = '/offline.html';
const CACHE = 'hms-offline-v2';
// PDFs, prints and file downloads go straight to the server: the browser shows its own message if they fail.
const BYPASS = /(\/pdf(\/|$|\?)|-pdf\/|\/print|\/export|\/download|excel|\.pdf$)/i;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.add(OFFLINE)));
    self.skipWaiting();
});
self.addEventListener('activate', (event) => event.waitUntil(
    caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
        .then(() => self.clients.claim())
));

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

// A short network hiccup must not show "no internet": try again once before giving up.
async function load(request) {
    try {
        return await fetch(request);
    } catch (e) {
        await wait(1000);
        try {
            return await fetch(request);
        } catch (e2) {
            return (await caches.match(OFFLINE)) || Response.error();
        }
    }
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.mode !== 'navigate' || request.method !== 'GET' || BYPASS.test(new URL(request.url).pathname)) return;
    event.respondWith(load(request));
});
