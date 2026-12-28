/* Dorm Finder service worker: makes the site installable and keeps it usable on a weak connection.
 * - App files (CSS/JS/icons): served from cache, refreshed in the background.
 * - Searches and place details (GET /api/listings...): network first, last good answer when offline.
 * - Pages: network first, falling back to the last visited copy.
 * Never caches anything for signed-in users' data (favorites, inbox, admin) or non-GET requests. */
const VERSION = 'dbf-v10';
const STATIC = `${VERSION}-static`;
const DATA = `${VERSION}-data`;
const PAGES = `${VERSION}-pages`;

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(STATIC).then((c) => c.addAll(['/css/app.css', '/js/api.js', '/js/finder.js', '/js/owner.js', '/icon-192.png'])).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k.startsWith('dbf-') && !k.startsWith(VERSION)).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

const networkFirst = async (request, cacheName) => {
  const cache = await caches.open(cacheName);
  try {
    const res = await fetch(request);
    if (res.ok && !res.headers.get('Cache-Control')?.includes('no-store')) cache.put(request, res.clone());
    return res;
  } catch {
    const hit = await cache.match(request);
    if (hit) return hit;
    throw new Error('offline');
  }
};

const staleWhileRevalidate = async (request) => {
  const cache = await caches.open(STATIC);
  const hit = await cache.match(request);
  const fresh = fetch(request).then((res) => { if (res.ok) cache.put(request, res.clone()); return res; }).catch(() => hit);
  return hit || fresh;
};

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== location.origin) return; // map tiles, fonts and CDN files use the browser's own cache

  // Public, non-personal API reads only. Anything with a login token is left alone.
  if (url.pathname.startsWith('/api/')) {
    const publicRead = /^\/api\/(listings|amenities|schools)(\/|$)/.test(url.pathname)
      && !url.searchParams.has('saved') && !request.headers.has('Authorization');
    if (publicRead) event.respondWith(networkFirst(request, DATA));
    return;
  }

  if (request.mode === 'navigate') {
    event.respondWith(networkFirst(request, PAGES).catch(() => caches.match('/')));
    return;
  }

  if (/\.(css|js|png|svg|ico|webmanifest)$/.test(url.pathname)) {
    event.respondWith(staleWhileRevalidate(request));
  }
});
