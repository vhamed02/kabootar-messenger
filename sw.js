// Kabootar Service Worker — cache-first for static assets, network-first for API
'use strict';

const CACHE   = 'kabootar-v9';
const STATIC  = [
  './',
  './index.php',
  './manifest.php',
  './icon-192.png',
  './icon-512.png',
  './apple-touch-icon.png',
  './icon.svg',
  './assets/css/style.css',
  './assets/js/app.js',
];

// ── Install: pre-cache static shell ──────────────────────────
self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE).then(cache =>
      // addAll would fail if any resource 404s; use individual fetches instead
      Promise.allSettled(STATIC.map(url => cache.add(url)))
    ).then(() => self.skipWaiting())
  );
});

// ── Activate: purge old caches ────────────────────────────────
self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys =>
      Promise.all(
        keys.filter(k => k !== CACHE).map(k => caches.delete(k))
      )
    ).then(() => self.clients.claim())
  );
});

// ── Fetch strategy ────────────────────────────────────────────
self.addEventListener('fetch', event => {
  const url = new URL(event.request.url);

  // API calls and WebSocket upgrades → always network, no cache
  if (
    url.pathname.includes('api.php')    ||
    url.pathname.includes('polling.php') ||
    url.pathname.includes('upload.php') ||
    url.protocol === 'ws:'              ||
    url.protocol === 'wss:'
  ) {
    return; // let browser handle it normally
  }

  // Font files → cache-first (they never change)
  if (url.pathname.includes('/assets/fonts/')) {
    event.respondWith(
      caches.match(event.request).then(cached => cached || fetchAndCache(event.request))
    );
    return;
  }

  // Static assets (CSS/JS with ?v= cache-buster) → network-first, fall back to cache
  if (
    url.pathname.includes('/assets/') ||
    url.pathname.endsWith('.png')      ||
    url.pathname.endsWith('.svg')      ||
    url.pathname.endsWith('.json')
  ) {
    event.respondWith(
      fetch(event.request)
        .then(res => {
          if (res.ok) {
            const clone = res.clone();
            caches.open(CACHE).then(c => c.put(event.request, clone));
          }
          return res;
        })
        .catch(() => caches.match(event.request))
    );
    return;
  }

  // Navigation requests (index.php) → network-first, fall back to cached shell
  if (event.request.mode === 'navigate') {
    event.respondWith(
      fetch(event.request)
        .catch(() => caches.match('./index.php') || caches.match('./'))
    );
    return;
  }

  // Everything else → network first
  event.respondWith(
    fetch(event.request).catch(() => caches.match(event.request))
  );
});

async function fetchAndCache(request) {
  const res = await fetch(request);
  if (res.ok) {
    const cache = await caches.open(CACHE);
    cache.put(request, res.clone());
  }
  return res;
}
