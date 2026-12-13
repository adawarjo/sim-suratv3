// PENTING: naikkan angka versi ini SETIAP KALI isi style.css/app.js atau
// aset lain di PRECACHE_ASSETS berubah, supaya pengguna lama yang PWA-nya
// sudah terinstall pasti mendapat pembersihan cache. Sejak v1.16.6, file
// CSS/JS aplikasi dimuat lewat URL ber-versi (?v=X.Y.Z, lihat assetUrl()
// di includes/functions.php) — begitu APP_VERSION naik, URL-nya otomatis
// berubah sehingga cache di level MANAPUN (Service Worker, browser, bahkan
// cache bawaan hosting/LiteSpeed) dipaksa mengambil file baru tanpa perlu
// menunggu strategi stale-while-revalidate di bawah ini bekerja.
const CACHE_NAME = 'sim-surat-v2';
const OFFLINE_URL = 'offline.html';

// Hanya precache aset yang TIDAK ikut sistem versi query-string (supaya
// tetap tersedia offline sejak awal); CSS/JS aplikasi otomatis ter-cache
// sendiri oleh listener 'fetch' di bawah begitu pertama kali diminta.
const PRECACHE_ASSETS = [
  'offline.html',
  'assets/icons/icon-192.png',
];

self.addEventListener('install', (event) => {
  self.skipWaiting();
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_ASSETS)).catch(() => {})
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

// Strategi: network-first untuk halaman PHP (data selalu segar).
// Untuk aset statis (CSS/JS/gambar) memakai STALE-WHILE-REVALIDATE:
// versi dari cache langsung dipakai dulu (cepat, termasuk saat offline),
// TAPI di saat bersamaan selalu diambil ulang dari server di latar
// belakang dan cache diperbarui — sehingga update file CSS/JS di server
// otomatis terpakai paling lambat di kunjungan BERIKUTNYA, tanpa perlu
// menaikkan CACHE_NAME secara manual setiap kali ada perubahan kecil.
self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  const isStaticAsset = /\.(css|js|png|jpg|jpeg|svg|ico|woff2?)$/.test(url.pathname);

  if (isStaticAsset) {
    event.respondWith(
      caches.open(CACHE_NAME).then((cache) =>
        cache.match(req).then((cached) => {
          const fetchAndUpdate = fetch(req).then((res) => {
            if (res && res.ok) cache.put(req, res.clone());
            return res;
          }).catch(() => cached);
          return cached || fetchAndUpdate;
        })
      )
    );
    return;
  }

  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.match(OFFLINE_URL))
    );
  }
});

