/*
 * Motion otomatis untuk isi halaman (<main>): kartu dalam grid muncul bertahap,
 * baris tabel memudar masuk, bar progres tumbuh. Hanya menambah kelas CSS
 * (lihat bagian "Motion" di css/spj-ui.css). Lewati bagian dengan data-tanpa-gerak.
 */
(function () {
    if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var main = document.querySelector('main');
    if (!main) return;
    var lewati = function (el) { return el.closest('[data-tanpa-gerak], .gerak-tumpuk, form, [role="dialog"], .modal'); };

    // Grid kartu (2–30 anak, bukan formulir)
    main.querySelectorAll('[class*="grid"]').forEach(function (el) {
        if (!/(^|\s)grid(\s|$)/.test(el.className)) return;
        var n = el.children.length;
        if (n < 2 || n > 30 || lewati(el) || el.querySelector('input, select, textarea')) return;
        el.classList.add('gerak-tumpuk');
    });

    // Baris tabel
    main.querySelectorAll('tbody').forEach(function (tb) {
        if (tb.closest('[data-tanpa-gerak]') || tb.children.length < 2) return;
        tb.classList.add('gerak-baris');
    });

    // Bar progres: anak ber-style width di wadah rounded-full overflow-hidden
    main.querySelectorAll('[style*="width"]').forEach(function (el) {
        var p = el.parentElement;
        if (!p || el.closest('[data-tanpa-gerak]') || el.classList.contains('gerak-bar')) return;
        if (/rounded-full/.test(p.className) && /overflow-hidden/.test(p.className) && !/(^|\s)gerak-bar(\s|$)/.test(p.className)) {
            el.classList.add('gerak-bar');
        }
    });
})();
