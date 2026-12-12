/*
 * Pindah tab tanpa memuat ulang halaman (dipakai di Disposisi dan Kinerja).
 * Tautan di dalam elemen [data-tab-swap] diambil lewat fetch, lalu isi <main> diganti
 * dengan <main> dari halaman tujuan. Sidebar, topbar, dan posisi scroll tetap.
 *
 * Supaya terasa instan:
 * - Tab lain di navigasi diambil duluan di latar belakang (saat halaman diam, satu per satu),
 *   dan tab yang didekati kursor/jari langsung diambil. Klik = tinggal tempel, tanpa menunggu server.
 * - Tab tujuan langsung tampil aktif saat diklik; isi lama baru dipudarkan kalau server lambat.
 * - Simpanan berlaku 45 detik dan dibuang setiap ada form yang dikirim (data mungkin berubah).
 *
 * Lainnya: alamat ikut berubah (Back/Forward jalan), skrip di isi baru dijalankan ulang berurutan,
 * komponen Alpine dibersihkan/diaktifkan ulang. Kalau gagal (jaringan, sesi habis), pindah halaman biasa.
 */
(function () {
    'use strict';
    if (!window.fetch || !window.DOMParser || !history.pushState) return;

    var ambilMain = function () { return document.querySelector('main.spj-main'); };
    if (!ambilMain()) return;

    var UMUR = 45000; // ms
    var simpanan = new Map(); // url -> { janji: Promise<{html,url}>, t }
    var srcDimuat = new Set();
    document.querySelectorAll('script[src]').forEach(function (s) { srcDimuat.add(s.src); });

    function kunci(url) { var u = new URL(url, location.href); u.hash = ''; return u.href; }

    function ambil(url) {
        var k = kunci(url);
        var ada = simpanan.get(k);
        if (ada && Date.now() - ada.t < UMUR) return ada.janji;
        var janji = fetch(k, {
            credentials: 'same-origin',
            headers: { 'Accept': 'text/html', 'X-Tab-Swap': '1' },
        }).then(function (res) {
            // Dialihkan ke halaman lain (mis. login karena sesi habis)
            if (!res.ok || new URL(res.url).pathname !== new URL(k).pathname) throw new Error('alih');
            return res.text().then(function (html) { return { html: html, url: res.url }; });
        });
        janji.catch(function () { simpanan.delete(k); });
        simpanan.set(k, { janji: janji, t: Date.now() });
        return janji;
    }

    function tautanTab(root) {
        return Array.prototype.slice.call((root || document).querySelectorAll('[data-tab-swap] a[href]'));
    }

    // ---------- Ambil duluan
    function siapkanTab() {
        var hemat = navigator.connection && (navigator.connection.saveData || /2g/.test(navigator.connection.effectiveType || ''));
        tautanTab().forEach(function (a) {
            a.setAttribute('data-no-loading', ''); // garis loading global tidak perlu muncul
            if (a.dataset.swapSiap) return;
            a.dataset.swapSiap = '1';
            ['pointerenter', 'focus', 'touchstart'].forEach(function (ev) {
                a.addEventListener(ev, function () { if (a.getAttribute('aria-current') !== 'page') ambil(a.href); }, { passive: true });
            });
        });
        if (hemat) return;
        // Tab lain diambil satu per satu saat browser senggang
        var antre = tautanTab().filter(function (a) { return a.getAttribute('aria-current') !== 'page'; }).map(function (a) { return a.href; });
        var senggang = window.requestIdleCallback || function (fn) { return setTimeout(fn, 300); };
        (function berikut() {
            if (!antre.length) return;
            var url = antre.shift();
            senggang(function () { ambil(url).catch(function () { }).then(berikut); });
        })();
    }

    // Data bisa berubah setelah form dikirim: buang simpanan
    document.addEventListener('submit', function () { simpanan.clear(); }, true);

    // ---------- Klik tab
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[href]');
        if (!a || !a.closest('[data-tab-swap]')) return;
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (a.hasAttribute('download') || (a.target && a.target !== '_self')) return;
        if (new URL(a.href, location.href).origin !== location.origin) return;
        e.preventDefault();
        if (a.getAttribute('aria-current') === 'page') return;
        tandaiAktif(a);
        muat(a.href, true);
    });

    // Tab tujuan langsung terlihat aktif (warna tab mengikuti kelas masing-masing halaman)
    function tandaiAktif(a) {
        var nav = a.closest('[data-tab-swap]');
        var lama = nav.querySelector('a[aria-current="page"]');
        // Tab Disposisi (.tab-pil) sudah diwarnai skripnya sendiri (disposisi/kalender/_tab)
        if (lama && lama !== a && !a.classList.contains('tab-pil')) {
            var kelasLama = lama.className, kelasBaru = a.className;
            lama.className = kelasBaru; a.className = kelasLama;
        }
        if (lama && lama !== a) lama.removeAttribute('aria-current');
        a.setAttribute('aria-current', 'page');
    }

    window.addEventListener('popstate', function (e) {
        if (e.state && e.state.tabSwap) muat(location.href, false);
    });
    if (!history.state || !history.state.tabSwap) {
        try { history.replaceState(Object.assign({}, history.state || {}, { tabSwap: true }), '', location.href); } catch (err) { }
    }

    var giliran = 0;
    function muat(url, dorong) {
        var nomor = ++giliran;
        var main = ambilMain();
        // Pudarkan isi lama hanya kalau server memang lambat (data belum ada di simpanan)
        var timerPudar = setTimeout(function () { main.classList.add('tab-memuat'); }, 140);

        ambil(url).then(function (hasil) {
            if (nomor !== giliran) return; // sudah diklik tab lain
            var doc = new DOMParser().parseFromString(hasil.html, 'text/html');
            var baru = doc.querySelector('main.spj-main');
            if (!baru) throw new Error('tanpa-main');

            if (dorong) history.pushState({ tabSwap: true }, '', hasil.url);
            if (doc.title) document.title = doc.title;
            simpanan.delete(kunci(url)); // isi ini sekarang tampil; ambil baru lagi lain kali
            return ganti(main, baru).then(function () {
                clearTimeout(timerPudar);
                main.classList.remove('tab-memuat');
                var atas = main.getBoundingClientRect().top;
                if (atas < 0) window.scrollBy({ top: atas - 8 });
                siapkanTab();
                document.dispatchEvent(new CustomEvent('spj:tab-dimuat', { detail: { url: location.href } }));
            });
        }).catch(function () {
            clearTimeout(timerPudar);
            if (nomor === giliran) location.href = url;
        });
    }

    function ganti(main, baru) {
        var A = window.Alpine;
        if (A && A.destroyTree) Array.prototype.forEach.call(main.children, function (el) { A.destroyTree(el); });
        var tempel = function () { main.replaceChildren.apply(main, Array.prototype.slice.call(baru.childNodes)); };
        if (A && A.mutateDom) A.mutateDom(tempel); else tempel();

        main.classList.add('tab-masuk');
        setTimeout(function () { main.classList.remove('tab-masuk'); }, 200);

        return jalankanSkrip(main).then(function () {
            if (A && A.initTree) Array.prototype.forEach.call(main.children, function (el) { A.initTree(el); });
        });
    }

    // Jalankan ulang <script> di isi baru, berurutan. Handler DOMContentLoaded langsung dipanggil.
    function jalankanSkrip(root) {
        var daftar = Array.prototype.slice.call(root.querySelectorAll('script'));
        var asli = document.addEventListener;
        document.addEventListener = function (tipe, fn, opsi) {
            if (tipe === 'DOMContentLoaded') { setTimeout(fn, 0); return; }
            return asli.call(this, tipe, fn, opsi);
        };
        var pulihkan = function () { document.addEventListener = asli; };

        var rantai = Promise.resolve();
        daftar.forEach(function (lama) {
            rantai = rantai.then(function () {
                var tipe = (lama.getAttribute('type') || '').toLowerCase();
                if (tipe && !/javascript|ecmascript|^module$/.test(tipe)) return; // mis. application/json: biarkan
                var s = document.createElement('script');
                Array.prototype.forEach.call(lama.attributes, function (at) { s.setAttribute(at.name, at.value); });
                if (lama.src) {
                    if (srcDimuat.has(lama.src)) return;
                    srcDimuat.add(lama.src);
                    return new Promise(function (ok) {
                        s.onload = s.onerror = function () { ok(); };
                        lama.replaceWith(s);
                    });
                }
                s.textContent = lama.textContent;
                lama.replaceWith(s);
            });
        });

        return rantai.then(pulihkan, function (e) { pulihkan(); throw e; });
    }

    // Mulai setelah halaman selesai dimuat, supaya tidak berebut dengan isi halaman sendiri
    if (document.readyState === 'complete') setTimeout(siapkanTab, 600);
    else window.addEventListener('load', function () { setTimeout(siapkanTab, 600); });
})();
