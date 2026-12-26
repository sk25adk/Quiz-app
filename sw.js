const CACHE = 'quizverse-v29';
const ASSETS = [
  '/Quiz%20app/manifest.json',
  '/Quiz%20app/assets/css/style.css',
  '/Quiz%20app/assets/js/api.js',
  '/Quiz%20app/assets/js/state.js',
  '/Quiz%20app/assets/js/quiz.js',
  '/Quiz%20app/assets/js/rich-question.js',
  '/Quiz%20app/assets/icons/icons.svg',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE).then((cache) => cache.addAll(ASSETS)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== location.origin) return;

  // API and dynamic PHP pages: network-first, fallback to cache.
  if (url.pathname.includes('/api/') || url.pathname.endsWith('.php')) {
    event.respondWith(
      fetch(req).then((res) => {
        const copy = res.clone();
        caches.open(CACHE).then((c) => c.put(req, copy));
        return res;
      }).catch(() => caches.match(req))
    );
    return;
  }

  // JavaScript: network-first so updates (e.g. the report modal) load immediately.
  if (url.pathname.endsWith('.js')) {
    event.respondWith(
      fetch(req).then((res) => {
        const copy = res.clone();
        caches.open(CACHE).then((c) => c.put(req, copy));
        return res;
      }).catch(() => caches.match(req))
    );
    return;
  }

  // Static assets: cache-first.
  event.respondWith(
    caches.match(req).then((cached) => cached || fetch(req).then((res) => {
      const copy = res.clone();
      caches.open(CACHE).then((c) => c.put(req, copy));
      return res;
    }))
  );
});
