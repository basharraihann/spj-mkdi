/* Service worker SPJ.
 * - Aset statis (build, gambar, ikon, font) : stale-while-revalidate
 * - Halaman HTML : SELALU jaringan dulu (data anggaran/memo sensitif & berubah,
 *   jadi tidak pernah disimpan di cache). Offline -> halaman /offline.html.
 * - Request non-GET (simpan form, ambil nomor memo) : tidak disentuh sama sekali.
 * - Web Push: tampilkan notifikasi dari server, klik membuka halaman tujuan.
 */
const VERSION = 'spj-v18'; // naikkan tiap offline.html/aset precache berubah
const STATIC_CACHE = VERSION + '-static';
const BASE = new URL('./', self.location).pathname; // ikut subfolder kalau app tidak di root
const OFFLINE_URL = BASE + 'offline.html';

const PRECACHE = [OFFLINE_URL, BASE + 'icons/icon-192.png', BASE + 'images/logoheader.png', BASE + 'css/spj-ui.css'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIC_CACHE).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

const isStaticAsset = (url) =>
    url.pathname.startsWith(BASE + 'build/') ||
    url.pathname.startsWith(BASE + 'images/') ||
    url.pathname.startsWith(BASE + 'icons/') ||
    url.pathname.startsWith(BASE + 'css/') ||
    url.pathname.startsWith(BASE + 'js/') ||
    url.hostname === 'fonts.bunny.net' ||
    url.hostname === 'fonts.googleapis.com' ||
    url.hostname === 'fonts.gstatic.com' ||
    url.hostname === 'cdn.jsdelivr.net';

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);

    // Vite dev server (hot reload) jangan diganggu
    if (url.port === '5173' || url.pathname.endsWith('/hot')) return;

    // Navigasi halaman: jaringan dulu, jatuh ke halaman offline
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(() => caches.match(OFFLINE_URL))
        );
        return;
    }

    if (isStaticAsset(url)) {
        event.respondWith(
            caches.open(STATIC_CACHE).then(async (cache) => {
                const cached = await cache.match(req);
                const network = fetch(req)
                    .then((res) => {
                        if (res && (res.ok || res.type === 'opaque')) cache.put(req, res.clone());
                        return res;
                    })
                    .catch(() => cached);
                return cached || network;
            })
        );
    }
});

self.addEventListener('message', (event) => {
    if (event.data === 'SKIP_WAITING') self.skipWaiting();
});

// ---------------------------------------------------------------- Web Push

self.addEventListener('push', (event) => {
    let p = {};
    try {
        p = event.data ? event.data.json() : {};
    } catch (e) {
        p = { title: 'Notifikasi baru', body: event.data ? event.data.text() : '' };
    }

    // Antisipasi bentuk payload: opsi bisa di dalam "options" atau sejajar dengan title
    const o = p.options || p;
    const judul = p.title || 'Notifikasi baru';

    event.waitUntil(
        self.registration.showNotification(judul, {
            body: o.body || '',
            icon: o.icon || BASE + 'icons/icon-192.png',
            badge: o.badge || BASE + 'icons/badge-96.png',
            data: o.data || {},
            tag: o.tag || undefined,                  // notif surat yang sama saling menimpa
            renotify: !!(o.tag && o.renotify),        // tetap bunyi walau menimpa
            actions: o.actions || [],                 // tombol di bawah notif
        })
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const tujuan = new URL((event.notification.data && event.notification.data.url) || BASE, self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async (daftar) => {
            // Kalau aplikasi sudah terbuka, pakai jendela itu dan arahkan ke halaman tujuan
            for (const c of daftar) {
                if (new URL(c.url).origin === self.location.origin && 'focus' in c) {
                    try {
                        await c.focus();
                        await c.navigate(tujuan);
                        return;
                    } catch (e) {
                        break; // jendela tidak bisa diarahkan: buka jendela baru
                    }
                }
            }
            return self.clients.openWindow(tujuan);
        })
    );
});