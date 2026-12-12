/* Tombol "Aktifkan notifikasi" (Web Push).
 * Dipakai lewat elemen dengan atribut data-push-toggle + data-url-key/simpan/hapus.
 */
(function () {
    const tombol = document.querySelectorAll('[data-push-toggle]');
    if (!tombol.length) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const awal = tombol[0];
    const URL_KEY = awal.dataset.urlKey;
    const URL_SIMPAN = awal.dataset.urlSimpan;
    const URL_HAPUS = awal.dataset.urlHapus;

    const didukung = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

    // Tampilan berupa saklar (toggle): label kecil di bawah judul + posisi saklar (aria-checked)
    function tampil(teks, opsi) {
        tombol.forEach((b) => {
            b.hidden = false;
            const label = b.querySelector('[data-push-label]');
            if (label) label.textContent = teks; else b.textContent = teks;
            b.disabled = !!(opsi && opsi.nonaktif);
            b.dataset.aktif = opsi && opsi.aktif ? '1' : '0';
            b.setAttribute('aria-checked', opsi && opsi.aktif ? 'true' : 'false');
            b.classList.toggle('is-sibuk', !!(opsi && opsi.sibuk));
        });
    }

    function urlBase64ToUint8Array(base64) {
        const padding = '='.repeat((4 - (base64.length % 4)) % 4);
        const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
    }

    async function api(url, method, body) {
        const res = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: body ? JSON.stringify(body) : undefined,
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
    }

    async function langgananSaatIni() {
        const reg = await navigator.serviceWorker.ready;
        return reg.pushManager.getSubscription();
    }

    async function segarkan() {
        if (!didukung) {
            // iPhone: Web Push hanya jalan kalau aplikasi sudah di-install ke Home Screen
            tampil('Pasang dulu ke Home Screen', { nonaktif: true });
            return;
        }
        if (Notification.permission === 'denied') {
            tampil('Diblokir di pengaturan browser', { nonaktif: true });
            return;
        }
        const sub = await langgananSaatIni();
        if (sub && Notification.permission === 'granted') {
            tampil('Nyala, kabar baru masuk ke HP', { aktif: true });
        } else {
            tampil('Mati', { aktif: false });
        }
    }

    async function aktifkan() {
        const izin = await Notification.requestPermission();
        if (izin !== 'granted') {
            alert('Izin notifikasi tidak diberikan. Kalau tadi terlanjur menolak, aktifkan lewat pengaturan situs di browser.');
            return;
        }

        const reg = await navigator.serviceWorker.ready;
        const { key } = await api(URL_KEY, 'GET');
        if (!key) throw new Error('VAPID public key kosong');

        let sub = await reg.pushManager.getSubscription();
        if (!sub) {
            sub = await reg.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(key),
            });
        }

        const j = sub.toJSON();
        await api(URL_SIMPAN, 'POST', {
            endpoint: j.endpoint,
            keys: j.keys,
            contentEncoding: (PushManager.supportedContentEncodings || ['aesgcm'])[0],
        });
    }

    async function matikan() {
        const sub = await langgananSaatIni();
        if (!sub) return;
        const endpoint = sub.endpoint;
        await api(URL_HAPUS, 'POST', { endpoint }).catch(() => {});
        await sub.unsubscribe();
    }

    tombol.forEach((b) => {
        b.addEventListener('click', async () => {
            if (b.disabled) return;
            const nyala = b.dataset.aktif === '1';
            // Saklar langsung pindah posisi supaya terasa responsif, lalu dicocokkan lagi lewat segarkan()
            tampil(nyala ? 'Mematikan…' : 'Menyalakan…', { aktif: !nyala, nonaktif: true, sibuk: true });
            try {
                if (nyala) {
                    await matikan();
                } else {
                    await aktifkan();
                }
            } catch (e) {
                console.error(e);
                alert('Gagal mengatur notifikasi. Coba lagi, atau hubungi admin kalau terus gagal.');
            } finally {
                b.disabled = false;
                segarkan();
            }
        });
    });

    segarkan();
})();