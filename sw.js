const CACHE_NAME = 'dasw-pwa-v5';
const BASE = self.location.pathname.replace(/\/sw\.js$/i, '') || '';
const OFFLINE_URL = BASE + '/offline.html';

const PRECACHE = [
  BASE + '/',
  BASE + '/login.php',
  BASE + '/offline.html',
  BASE + '/manifest.webmanifest',
  BASE + '/assets/icons/icon-192.png',
  BASE + '/assets/icons/icon-512.png',
  BASE + '/assets/icons/apple-touch-icon.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Pages (PHP and HTML documents) always come from the network so updates show right away;
  // the cache is only a fallback when offline.
  const isAppShell =
    url.pathname.endsWith('.php') ||
    url.pathname.endsWith('.html') ||
    req.mode === 'navigate' ||
    url.pathname === BASE ||
    url.pathname === BASE + '/';

  if (isAppShell) {
    event.respondWith(
      fetch(req)
        .then((res) => res)
        .catch(async () => {
          const cached = await caches.match(req);
          return cached || caches.match(OFFLINE_URL);
        })
    );
    return;
  }

  event.respondWith(
    caches.match(req).then((cached) => {
      if (cached) return cached;
      return fetch(req).then((res) => {
        const copy = res.clone();
        caches.open(CACHE_NAME).then((cache) => cache.put(req, copy));
        return res;
      }).catch(() => caches.match(OFFLINE_URL));
    })
  );
});
