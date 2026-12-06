/* Loom & Lustre service worker (v1.9.1): pages open fast and the shop still shows when the net is weak.
   Pages: network first (always fresh prices and stock), saved copy when offline.
   Photos, CSS, JS, fonts: saved after the first visit and served instantly. Admin and API are never cached. */
const V = 'll-2.0.11', PAGES = V + '-pages', FILES = V + '-files';
const BASE = new URL('./', self.location).pathname;
const OFFLINE = '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>No internet</title><body style="font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:90vh;margin:0;background:#fffdfb;color:#2a1c20;text-align:center;padding:20px"><div><div style="font-size:44px">📶</div><h1 style="font-size:22px;margin:10px 0">No internet connection</h1><p style="color:#6b5a5e;margin:0 0 18px">Please check your data or Wi-Fi and try again.</p><button onclick="location.reload()" style="background:#9e1b34;color:#fff;border:0;border-radius:24px;padding:12px 26px;font-size:15px">Try again</button></div>';

self.addEventListener('install', e => { self.skipWaiting(); });
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => !k.startsWith(V)).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});

async function trim(name, max) {
  const c = await caches.open(name); const ks = await c.keys();
  for (let i = 0; i < ks.length - max; i++) await c.delete(ks[i]);
}

self.addEventListener('fetch', e => {
  const r = e.request; if (r.method !== 'GET') return;
  const u = new URL(r.url);
  const same = u.origin === self.location.origin;
  if (same) {
    const p = u.pathname.slice(BASE.length - 1);
    if (/^\/(admin|api|gate|cart|checkout|account|order|track)(\/|$)/.test(p) || u.searchParams.has('route')) return;
  }
  if (same && u.pathname.includes('/uploads/')) return;   // owner can replace these photos: let the browser check them
  const isFile = r.destination === 'image' || r.destination === 'style' || r.destination === 'script' || r.destination === 'font';
  if (r.mode === 'navigate' && same) {
    e.respondWith(fetch(r).then(res => {
      if (res.ok && res.type === 'basic') { const cp = res.clone(); caches.open(PAGES).then(c => c.put(r, cp)).then(() => trim(PAGES, 40)); }
      return res;
    }).catch(() => caches.match(r).then(m => m || new Response(OFFLINE, { headers: { 'Content-Type': 'text/html; charset=utf-8' } }))));
    return;
  }
  if (isFile) {
    // photos, CSS and JS have versioned or unique names, so a saved copy is always right: no second download
    e.respondWith(caches.open(FILES).then(c => c.match(r).then(m => m || fetch(r).then(res => {
      if (res.ok || res.type === 'opaque') { c.put(r, res.clone()).then(() => trim(FILES, 600)); }
      return res;
    }))));
  }
});
