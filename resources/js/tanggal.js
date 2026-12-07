/*
 * Pemilih tanggal seragam untuk seluruh aplikasi (tanpa library tambahan).
 *
 * Semua <input type="date"> otomatis diganti tampilannya:
 *   - kotak menampilkan tanggal panjang, mis. "Selasa, 8 Desember 2026", dengan ikon kalender di kanan
 *   - klik membuka kalender bulat: judul bulan, tombol bulat < >, Sen..Min, Sabtu & Minggu merah,
 *     tanggal terpilih lingkaran biru-ungu penuh, hari ini lingkaran bergaris
 * Input aslinya TETAP ada (disembunyikan di bawah kotak tampilan), jadi:
 *   - nilai yang dikirim ke server tetap format Y-m-d seperti sebelumnya
 *   - required / min / max / x-model / onchange / skrip lain yang membaca .value tetap jalan
 *   - mengubah .value lewat JavaScript otomatis memperbarui tampilan
 * Input yang dibuat belakangan (baris tambahan, modal) ikut diproses otomatis.
 *
 * Kecualikan satu input dengan atribut data-tanggal="asli".
 * Paksa format pendek ("8 Des 2026") dengan data-tanggal="pendek" (otomatis bila kotaknya sempit).
 */

const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const HARI_SINGKAT = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const BULAN_SINGKAT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

const deskriptor = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
const terpasang = new WeakSet();

const pad = (n) => String(n).padStart(2, '0');
const keIso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
function dariIso(s) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || '');
    if (!m) return null;
    const d = new Date(+m[1], +m[2] - 1, +m[3]);
    return isNaN(d) ? null : d;
}
function formatPanjang(d) {
    return `${HARI[d.getDay()]}, ${d.getDate()} ${BULAN[d.getMonth()]} ${d.getFullYear()}`;
}
function formatPendek(d) {
    return `${d.getDate()} ${BULAN_SINGKAT[d.getMonth()]} ${d.getFullYear()}`;
}

const IKON_KALENDER = '<svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4.5" width="18" height="16.5" rx="2.5"/><path d="M16 2.5v4M8 2.5v4M3 10h18"/></svg>';
const PANAH_KIRI = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>';
const PANAH_KANAN = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>';

// Kelas Tailwind ditulis lengkap di sini (tailwind.config.js memindai resources/js).
const K = {
    wrap: 'tgl-wrap relative',
    tampil: 'tgl-tampil block w-full min-w-0 cursor-pointer select-none !pr-10 truncate caret-transparent',
    ikon: 'pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-slate-400',
    asli: 'tgl-asli pointer-events-none absolute inset-0 h-full w-full opacity-0',
    popup: 'tgl-popup fixed z-[9999] w-[19rem] rounded-2xl border border-slate-200 bg-white p-4 shadow-xl shadow-slate-900/10',
    kepala: 'mb-3 flex items-center justify-between',
    navBtn: 'grid h-9 w-9 place-items-center rounded-full bg-slate-100 text-slate-600 transition-colors hover:bg-slate-200 hover:text-slate-900 disabled:cursor-not-allowed disabled:opacity-40',
    judul: 'rounded-lg px-2 py-1 text-[15px] font-bold text-slate-800 transition-colors hover:bg-slate-100',
    gridHari: 'grid grid-cols-7 gap-y-1 text-center',
    namaHari: 'pb-1 text-xs font-semibold text-slate-400',
    namaLibur: 'pb-1 text-xs font-semibold text-rose-500',
    sel: 'mx-auto grid h-9 w-9 place-items-center rounded-full text-sm font-medium transition-colors',
    biasa: 'text-slate-700 hover:bg-slate-100',
    libur: 'text-rose-500 hover:bg-rose-50',
    mati: 'cursor-not-allowed text-slate-300',
    hariIni: 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-300 hover:bg-indigo-100',
    pilih: 'bg-indigo-600 font-semibold text-white shadow-sm shadow-indigo-600/30 hover:bg-indigo-700',
    gridBulan: 'grid grid-cols-3 gap-2',
    selBulan: 'rounded-xl px-2 py-2.5 text-sm font-medium transition-colors',
    kaki: 'mt-3 flex items-center justify-between border-t border-slate-100 pt-3 text-xs font-medium',
    kakiBtn: 'rounded-md px-2 py-1 text-indigo-600 transition-colors hover:bg-indigo-50',
    kakiHapus: 'rounded-md px-2 py-1 text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-700',
};

let aktif = null; // { el, popup, bulan: Date (tgl 1), mode: 'hari'|'bulan' }

function tutup() {
    if (!aktif) return;
    aktif.popup.remove();
    aktif.tampil.setAttribute('aria-expanded', 'false');
    aktif = null;
}

function setNilai(el, iso) {
    deskriptor.set.call(el, iso);
    perbaruiTampilan(el);
    el.dispatchEvent(new Event('input', { bubbles: true }));
    el.dispatchEvent(new Event('change', { bubbles: true }));
}

function perbaruiTampilan(el) {
    const tampil = el._tglTampil;
    if (!tampil) return;
    const d = dariIso(deskriptor.get.call(el));
    // Format pendek bila dipaksa, atau bila kotaknya sempit (diukur ulang tiap kali, termasuk setelah muncul dari hidden)
    const lebar = tampil.clientWidth;
    const pendek = el.dataset.tanggal === 'pendek' || (lebar > 0 && lebar < 200);
    tampil.value = d ? (pendek ? formatPendek(d) : formatPanjang(d)) : '';
    tampil.disabled = el.disabled;
    tampil.title = d ? formatPanjang(d) : '';
}

function posisikan() {
    if (!aktif) return;
    const r = aktif.tampil.getBoundingClientRect();
    const p = aktif.popup;
    const lebar = p.offsetWidth;
    const tinggi = p.offsetHeight;
    let kiri = Math.min(r.left, window.innerWidth - lebar - 8);
    kiri = Math.max(8, kiri);
    let atas = r.bottom + 6;
    if (atas + tinggi > window.innerHeight - 8 && r.top - tinggi - 6 > 8) atas = r.top - tinggi - 6;
    p.style.left = kiri + 'px';
    p.style.top = atas + 'px';
}

function batas(el) {
    return { min: dariIso(el.getAttribute('min')), max: dariIso(el.getAttribute('max')) };
}

function render() {
    if (!aktif) return;
    const { el, popup, bulan, mode } = aktif;
    const { min, max } = batas(el);
    const pilihan = dariIso(deskriptor.get.call(el));
    const hariIni = keIso(new Date());
    const th = bulan.getFullYear();
    const bl = bulan.getMonth();

    let html = `<div class="${K.kepala}">
        <button type="button" class="${K.navBtn}" data-aksi="mundur" aria-label="Sebelumnya">${PANAH_KIRI}</button>
        <button type="button" class="${K.judul}" data-aksi="mode" aria-label="Pilih bulan">${mode === 'hari' ? `${BULAN[bl]} ${th}` : th}</button>
        <button type="button" class="${K.navBtn}" data-aksi="maju" aria-label="Berikutnya">${PANAH_KANAN}</button>
    </div>`;

    if (mode === 'bulan') {
        html += `<div class="${K.gridBulan}">`;
        BULAN_SINGKAT.forEach((nama, i) => {
            const awal = new Date(th, i, 1);
            const akhir = new Date(th, i + 1, 0);
            const mati = (min && akhir < min) || (max && awal > max);
            const dipilih = pilihan && pilihan.getFullYear() === th && pilihan.getMonth() === i;
            const kelas = mati ? K.mati : dipilih ? K.pilih : K.biasa;
            html += `<button type="button" class="${K.selBulan} ${kelas}" data-bulan="${i}" ${mati ? 'disabled' : ''}>${nama}</button>`;
        });
        html += '</div>';
    } else {
        html += `<div class="${K.gridHari}">`;
        HARI_SINGKAT.forEach((h, i) => {
            html += `<div class="${i >= 5 ? K.namaLibur : K.namaHari}">${h}</div>`;
        });
        const geser = (new Date(th, bl, 1).getDay() + 6) % 7; // Senin = kolom pertama
        for (let i = 0; i < geser; i++) html += '<div></div>';
        const jumlah = new Date(th, bl + 1, 0).getDate();
        for (let t = 1; t <= jumlah; t++) {
            const d = new Date(th, bl, t);
            const iso = keIso(d);
            const mati = (min && d < min) || (max && d > max);
            const akhirPekan = d.getDay() === 0 || d.getDay() === 6;
            let kelas;
            if (mati) kelas = K.mati;
            else if (pilihan && iso === keIso(pilihan)) kelas = K.pilih;
            else if (iso === hariIni) kelas = K.hariIni;
            else kelas = akhirPekan ? K.libur : K.biasa;
            html += `<div><button type="button" class="${K.sel} ${kelas}" data-tgl="${iso}" ${mati ? 'disabled' : ''} aria-label="${formatPanjang(d)}">${t}</button></div>`;
        }
        html += '</div>';
    }

    const bisaHariIni = !((min && new Date() < min && hariIni !== keIso(min)) || (max && new Date() > max && hariIni !== keIso(max)));
    html += `<div class="${K.kaki}">
        <button type="button" class="${K.kakiHapus}" data-aksi="hapus" ${el.required ? 'hidden' : ''}>Kosongkan</button>
        <span></span>
        ${bisaHariIni ? `<button type="button" class="${K.kakiBtn}" data-aksi="hariini">Hari ini</button>` : ''}
    </div>`;

    popup.innerHTML = html;

    const tMundur = popup.querySelector('[data-aksi="mundur"]');
    const tMaju = popup.querySelector('[data-aksi="maju"]');
    if (mode === 'hari') {
        if (min && new Date(th, bl, 0) < min) tMundur.disabled = true;
        if (max && new Date(th, bl + 1, 1) > max) tMaju.disabled = true;
    } else {
        if (min && th - 1 < min.getFullYear()) tMundur.disabled = true;
        if (max && th + 1 > max.getFullYear()) tMaju.disabled = true;
    }
    posisikan();
}

function buka(el) {
    if (el.disabled || el.readOnly) return;
    if (aktif && aktif.el === el) return;
    tutup();
    const awal = dariIso(deskriptor.get.call(el)) || (() => {
        const { min, max } = batas(el);
        const sekarang = new Date();
        if (min && sekarang < min) return min;
        if (max && sekarang > max) return max;
        return sekarang;
    })();
    const popup = document.createElement('div');
    popup.className = K.popup;
    popup.setAttribute('role', 'dialog');
    popup.setAttribute('aria-label', 'Pilih tanggal');
    document.body.appendChild(popup);
    aktif = { el, tampil: el._tglTampil, popup, bulan: new Date(awal.getFullYear(), awal.getMonth(), 1), mode: 'hari' };
    el._tglTampil.setAttribute('aria-expanded', 'true');

    popup.addEventListener('mousedown', (e) => e.preventDefault()); // jangan curi fokus
    popup.addEventListener('click', (e) => {
        e.stopPropagation();
        const t = e.target.closest('button');
        if (!t || t.disabled || !aktif) return;
        const a = aktif;
        if (t.dataset.tgl) {
            setNilai(a.el, t.dataset.tgl);
            tutup();
            return;
        }
        if (t.dataset.bulan !== undefined) {
            a.bulan = new Date(a.bulan.getFullYear(), +t.dataset.bulan, 1);
            a.mode = 'hari';
            render();
            return;
        }
        const aksi = t.dataset.aksi;
        if (aksi === 'mundur') a.bulan = a.mode === 'hari' ? new Date(a.bulan.getFullYear(), a.bulan.getMonth() - 1, 1) : new Date(a.bulan.getFullYear() - 1, a.bulan.getMonth(), 1);
        if (aksi === 'maju') a.bulan = a.mode === 'hari' ? new Date(a.bulan.getFullYear(), a.bulan.getMonth() + 1, 1) : new Date(a.bulan.getFullYear() + 1, a.bulan.getMonth(), 1);
        if (aksi === 'mode') a.mode = a.mode === 'hari' ? 'bulan' : 'hari';
        if (aksi === 'hariini') {
            setNilai(a.el, keIso(new Date()));
            tutup();
            return;
        }
        if (aksi === 'hapus') {
            setNilai(a.el, '');
            tutup();
            return;
        }
        render();
    });
    render();
}

// Kelas input asli dibagi dua: kelas tata letak (lebar, margin, flex/grid) pindah ke pembungkus,
// sisanya (border, rounded, padding, warna, ukuran teks) ke kotak tampilan. Semua kelas disalin apa adanya,
// jadi tidak bergantung pada stylesheet mana yang terbaca (aman untuk npm run dev maupun build).
// Input asli diletakkan PERTAMA di pembungkus, jadi querySelector('.penanda') skrip lama tetap menemukannya.
const POLA_TATA_LETAK = /^(?:[\w-]+:)*-?(?:m[trblxyse]?-|w-|min-w-|max-w-|flex-|basis-|grow|shrink|col-|row-|self-|justify-self-|order-|place-self-|block$|inline-block$|inline$|flex$|grid$|contents$)/;
const KELAS_INPUT_BAWAAN = 'w-full rounded-lg border border-gray-200 bg-white px-3.5 py-2.5 text-sm text-gray-700 shadow-sm focus:border-blue-400 focus:outline-none focus:ring-1 focus:ring-blue-400';

function bagiKelas(el) {
    const tataLetak = [];
    const gaya = [];
    el.classList.forEach((k) => {
        if (k.startsWith('tgl-')) return;
        (POLA_TATA_LETAK.test(k) ? tataLetak : gaya).push(k);
    });
    // Input tanpa kelas gaya (mis. hanya bergantung pada CSS bawaan) tetap tampil rapi seperti input lain.
    const adaBingkai = gaya.some((k) => /(?:^|:)(?:border|rounded|ring|bg-|p[xytblr]?-)/.test(k));
    return { tataLetak, gaya: adaBingkai ? gaya : [...gaya, ...KELAS_INPUT_BAWAAN.split(' ')] };
}

function pasang(el) {
    if (terpasang.has(el) || el.dataset.tanggal === 'asli' || el.closest('template')) return;
    terpasang.add(el);

    const { tataLetak, gaya } = bagiKelas(el);
    const blok = tataLetak.some((k) => /(?:^|:)(?:w-full|block|flex-1|grow|col-span)/.test(k))
        || ['block', 'flex', 'grid'].includes(getComputedStyle(el).display)
        || ['flex', 'grid', 'inline-flex', 'inline-grid'].includes(getComputedStyle(el.parentElement).display);
    const wrap = document.createElement('span');
    const adaDisplay = tataLetak.some((k) => /^(?:block|inline-block|inline|flex|grid)$/.test(k));
    wrap.className = [K.wrap, adaDisplay ? '' : (blok ? 'block' : 'inline-block'), blok && !tataLetak.some((k) => /(?:^|:)w-/.test(k)) ? 'w-full' : '', ...tataLetak]
        .filter(Boolean).join(' ');

    const tampil = document.createElement('input');
    tampil.type = 'text';
    tampil.readOnly = true;
    tampil.tabIndex = el.tabIndex;
    tampil.className = [...gaya, K.tampil].join(' ');
    tampil.placeholder = el.getAttribute('placeholder') || 'Pilih tanggal';
    tampil.setAttribute('aria-haspopup', 'dialog');
    tampil.setAttribute('aria-expanded', 'false');
    if (el.getAttribute('aria-label')) tampil.setAttribute('aria-label', el.getAttribute('aria-label'));

    const ikon = document.createElement('span');
    ikon.className = K.ikon;
    ikon.innerHTML = IKON_KALENDER;

    el.parentNode.insertBefore(wrap, el);
    wrap.appendChild(el);
    wrap.appendChild(tampil);
    wrap.appendChild(ikon);
    el.dataset.tglKelas = el.className; // untuk memulihkan baris hasil kloning
    el.classList.add(...K.asli.split(' '));
    el.tabIndex = -1;
    el._tglTampil = tampil;
    wrap._tglAsli = el;

    // .value lewat JS (skrip lama, Alpine) tetap memperbarui tampilan
    Object.defineProperty(el, 'value', {
        configurable: true,
        get() { return deskriptor.get.call(this); },
        set(v) { deskriptor.set.call(this, v); perbaruiTampilan(this); },
    });

    tampil.addEventListener('click', () => buka(el));
    tampil.addEventListener('keydown', (e) => {
        if (['Enter', ' ', 'ArrowDown'].includes(e.key)) { e.preventDefault(); buka(el); }
        else if (e.key === 'Escape') tutup();
        else if ((e.key === 'Backspace' || e.key === 'Delete') && !el.required) { e.preventDefault(); setNilai(el, ''); }
    });
    // Klik label / validasi browser memfokuskan input asli -> alihkan ke kotak tampilan
    el.addEventListener('focus', () => { tampil.focus(); buka(el); });
    el.addEventListener('invalid', () => {
        tampil.classList.add('!border-red-400', '!ring-4', '!ring-red-100');
        setTimeout(() => tampil.classList.remove('!border-red-400', '!ring-4', '!ring-red-100'), 2500);
    });

    new MutationObserver(() => perbaruiTampilan(el)).observe(el, { attributes: true, attributeFilter: ['disabled', 'min', 'max'] });
    if (window.ResizeObserver) new ResizeObserver(() => perbaruiTampilan(el)).observe(tampil);
    perbaruiTampilan(el);
}

// Baris hasil cloneNode dari input yang sudah dipasang: kembalikan dulu ke bentuk asli lalu pasang ulang.
function pulihkanKloning(wrap) {
    if (wrap._tglAsli) return;
    const asli = wrap.querySelector('input.tgl-asli');
    if (!asli) return;
    if (asli.dataset.tglKelas !== undefined) asli.className = asli.dataset.tglKelas;
    else asli.classList.remove(...K.asli.split(' '));
    delete asli.dataset.tglKelas;
    asli.removeAttribute('tabindex');
    wrap.parentNode.insertBefore(asli, wrap);
    wrap.remove();
    pasang(asli);
}

function pindai(akar) {
    if (!(akar instanceof Element || akar instanceof Document)) return;
    if (akar instanceof Element && akar.matches('.tgl-wrap')) pulihkanKloning(akar);
    akar.querySelectorAll('.tgl-wrap').forEach(pulihkanKloning);
    if (akar instanceof Element && akar.matches('input[type="date"]')) pasang(akar);
    akar.querySelectorAll('input[type="date"]').forEach(pasang);
}

function mulai() {
    pindai(document);
    new MutationObserver((daftar) => {
        daftar.forEach((m) => m.addedNodes.forEach((n) => n.nodeType === 1 && pindai(n)));
    }).observe(document.body, { childList: true, subtree: true });

    document.addEventListener('mousedown', (e) => {
        if (aktif && !aktif.popup.contains(e.target) && e.target !== aktif.tampil) tutup();
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') tutup(); });
    window.addEventListener('resize', posisikan);
    window.addEventListener('scroll', posisikan, true);
    // Form di-reset: tampilan ikut kosong / kembali
    document.addEventListener('reset', (e) => {
        setTimeout(() => e.target.querySelectorAll?.('input.tgl-asli').forEach(perbaruiTampilan), 0);
    }, true);
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mulai);
else mulai();
