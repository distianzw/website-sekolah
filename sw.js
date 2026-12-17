/* Service Worker SMK ISFI - cache ringan + halaman offline.
   Halaman PHP dinamis, admin, login, dan form TIDAK pernah di-cache. */
const CACHE = 'smk-isfi-v1';
const ASET = ['offline.html', 'assets/css/style.css', 'assets/images/logo.png'];

self.addEventListener('install', e => {
  e.waitUntil(caches.open(CACHE).then(c => c.addAll(ASET)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', e => {
  e.waitUntil(
    caches.keys().then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', e => {
  const req = e.request;
  const url = new URL(req.url);

  if (req.method !== 'GET' || url.origin !== location.origin) return;
  if (/\/(admin|ppdb|alumni)[^/]*/i.test(url.pathname)) return; // jangan sentuh area login/data

  // Halaman: coba jaringan dulu, kalau offline tampilkan offline.html
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('offline.html')));
    return;
  }

  // Gambar/CSS: cache dulu, lalu jaringan
  if (/\.(png|jpe?g|webp|svg|css)$/i.test(url.pathname)) {
    e.respondWith(
      caches.match(req).then(hit => hit || fetch(req).then(res => {
        const salinan = res.clone();
        caches.open(CACHE).then(c => c.put(req, salinan));
        return res;
      }))
    );
  }
});
