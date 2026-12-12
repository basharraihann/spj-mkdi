/*
 * Loading di tombol unduhan (Export Excel, Unduh ZIP, template, dll).
 *
 * Pakai: tambahkan atribut data-unduh pada <a href> atau <form>.
 * File diambil lewat fetch; selama server menyiapkan file, tombol yang diklik menampilkan spinner
 * dan terkunci (tidak bisa diklik dua kali). Setelah file datang, browser langsung menyimpannya
 * dengan nama dari server.
 *
 * Selama menunggu, garis biru di atas layar tetap jalan dan muncul keterangan kecil di bawah layar.
 *
 * Kalau server membalas halaman (bukan file), mis. pesan galat, sesi habis, atau validasi,
 * permintaan diulang dengan cara biasa supaya pesannya tetap tampil seperti sebelumnya.
 */
(function () {
    'use strict';
    if (!window.fetch || !window.URL || !URL.createObjectURL) return;

    function namaFile(res, cadangan) {
        var cd = res.headers.get('Content-Disposition') || '';
        var m = cd.match(/filename\*=(?:UTF-8'')?([^;]+)/i);
        if (m) { try { return decodeURIComponent(m[1].trim().replace(/^"|"$/g, '')); } catch (e) { } }
        m = cd.match(/filename="?([^";]+)"?/i);
        return m ? m[1].trim() : cadangan;
    }

    function bukanFile(res) {
        var tipe = res.headers.get('Content-Type') || '';
        var cd = res.headers.get('Content-Disposition') || '';
        return !res.ok || (/text\/html|application\/json/i.test(tipe) && !/attachment/i.test(cd));
    }

    function simpan(blob, nama) {
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url; a.download = nama; a.style.display = 'none';
        document.body.appendChild(a);
        a.click();
        setTimeout(function () { URL.revokeObjectURL(url); a.remove(); }, 4000);
    }

    function mulai(el) {
        if (!el) return;
        el.classList.add('is-mengunduh');
        el.setAttribute('aria-busy', 'true');
        if ('disabled' in el) el.disabled = true;
        if (!el.querySelector(':scope > .unduh-spin')) {
            var s = document.createElement('span');
            s.className = 'unduh-spin';
            s.setAttribute('aria-hidden', 'true');
            el.appendChild(s);
        }
    }

    function selesai(el) {
        if (!el) return;
        el.classList.remove('is-mengunduh');
        el.removeAttribute('aria-busy');
        if ('disabled' in el) el.disabled = false;
        var s = el.querySelector(':scope > .unduh-spin');
        if (s) s.remove();
        el.dispatchEvent(new CustomEvent('spj:unduh-selesai', { bubbles: true }));
    }

    // ---------- Keterangan kecil di bawah layar + garis biru di atas
    var berjalan = 0, info = null, timerInfo = null;

    function tampilInfo(teks, jenis) {
        if (!info) {
            info = document.createElement('div');
            info.className = 'unduh-info';
            info.setAttribute('role', 'status');
            info.setAttribute('aria-live', 'polite');
            document.body.appendChild(info);
        }
        clearTimeout(timerInfo);
        info.className = 'unduh-info is-tampil' + (jenis ? ' is-' + jenis : '');
        info.innerHTML = '<span class="unduh-info-ikon" aria-hidden="true"></span><span></span>';
        info.lastChild.textContent = teks;
    }

    function tutupInfo(jeda) {
        clearTimeout(timerInfo);
        timerInfo = setTimeout(function () { if (info) info.classList.remove('is-tampil'); }, jeda || 0);
    }

    // Dipakai halaman lain (mis. upload anggaran) untuk keterangan yang sama
    window.spjInfo = {
        tampil: function (teks, jenis) { tampilInfo(teks, jenis); },
        tutup: function (jeda) { tutupInfo(jeda); },
    };

    function infoMulai() {
        berjalan++;
        tampilInfo(berjalan > 1 ? 'Lagi nyiapin ' + berjalan + ' file, tunggu bentar ya…' : 'Lagi nyiapin file, tunggu bentar ya…');
        if (window.spjLoading) window.spjLoading.mulai();
    }

    function infoSelesai(sukses, nama) {
        berjalan = Math.max(0, berjalan - 1);
        if (berjalan > 0) { tampilInfo('Lagi nyiapin ' + berjalan + ' file, tunggu bentar ya…'); return; }
        if (window.spjLoading) window.spjLoading.selesai();
        if (sukses) { tampilInfo('Sip, file sudah diunduh' + (nama ? ': ' + nama : ''), 'ok'); tutupInfo(3500); }
        else tutupInfo(0);
    }

    function jalankan(el, permintaan, cadanganNama, kalauGagal) {
        mulai(el);
        infoMulai();
        fetch(permintaan.url, permintaan.opsi)
            .then(function (res) {
                if (bukanFile(res)) throw new Error('bukan-file');
                var nama = namaFile(res, cadanganNama);
                return res.blob().then(function (b) { simpan(b, nama); return nama; });
            })
            .then(function (nama) { selesai(el); infoSelesai(true, nama); })
            .catch(function () {
                selesai(el); infoSelesai(false);
                if (window.spjLoading) window.spjLoading.mulai(); // halaman dimuat ulang cara biasa
                kalauGagal();
            });
    }

    // ---------- Tautan
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[data-unduh][href]');
        if (!a || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (a.getAttribute('aria-disabled') === 'true') return;
        e.preventDefault();
        if (a.classList.contains('is-mengunduh')) return; // sedang berjalan: abaikan klik ganda
        var href = a.href;
        jalankan(a, { url: href, opsi: { credentials: 'same-origin' } }, 'unduhan', function () {
            location.href = href;
        });
    }, true);

    // ---------- Form (mis. Unduh ZIP). Tombol yang diklik ikut loading; bisa juga diatur lewat form._pemicu.
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f || !f.matches || !f.matches('form[data-unduh]')) return;
        e.preventDefault();
        if (f.dataset.mengunduh) return;
        var tombol = f._pemicu || e.submitter || f.querySelector('[type=submit]');
        f._pemicu = null;
        f.dataset.mengunduh = '1';
        var data = new FormData(f);
        if (e.submitter && e.submitter.name) data.append(e.submitter.name, e.submitter.value);
        var metode = (f.getAttribute('method') || 'GET').toUpperCase();
        var url = f.action;
        var opsi = { method: metode, credentials: 'same-origin', headers: { 'Accept': 'application/octet-stream, */*' } };
        if (metode === 'GET') url += (url.indexOf('?') < 0 ? '?' : '&') + new URLSearchParams(data).toString();
        else opsi.body = data;

        jalankan(tombol, { url: url, opsi: opsi }, 'unduhan', function () {
            delete f.dataset.mengunduh;
            HTMLFormElement.prototype.submit.call(f); // cara biasa: tampilkan pesan dari server
        });
        // Buka kunci form setelah selesai
        var buka = function () { delete f.dataset.mengunduh; tombol && tombol.removeEventListener('spj:unduh-selesai', buka); };
        if (tombol) tombol.addEventListener('spj:unduh-selesai', buka); else setTimeout(buka, 3000);
    }, true);
})();
