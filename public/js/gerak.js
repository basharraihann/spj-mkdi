/*
 * Motion otomatis untuk isi halaman (<main>), lihat bagian "Motion" di css/spj-ui.css.
 *  - Grid kartu muncul bergantian, baris tabel memudar masuk, bar progres tumbuh.
 *  - Blok besar (kartu/section) muncul pelan saat masuk layar ketika di-scroll.
 *  - Semua animasi ditahan (.gerak-tunggu) sampai elemennya terlihat di layar.
 * Lewati bagian dengan atribut data-tanpa-gerak.
 */
(function () {
    if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var main = document.querySelector('main');
    if (!main) return;
    var punyaKelas = function (el, k) { return (' ' + el.className + ' ').indexOf(' ' + k + ' ') > -1; };
    var dilewati = function (el) { return el.closest('[data-tanpa-gerak], form, [role="dialog"], .modal'); };

    // 1. Grid kartu (2–30 anak, bukan formulir). Duluan, supaya kartunya tidak ikut dapat efek blok (animasi dobel).
    main.querySelectorAll('[class*="grid"]').forEach(function (el) {
        if (typeof el.className !== 'string' || !punyaKelas(el, 'grid')) return;
        var n = el.children.length;
        if (n < 2 || n > 30 || dilewati(el) || el.closest('.gerak-tumpuk')) return;
        if (el.querySelector('input, select, textarea')) return;
        el.classList.add('gerak-tumpuk');
    });

    // 2. Blok besar: section dan kartu rounded-2xl yang tidak bersarang di blok/grid lain
    main.querySelectorAll('section, [class*="rounded-2xl"]').forEach(function (el) {
        if (typeof el.className !== 'string' || dilewati(el)) return;
        if (el.tagName !== 'SECTION' && !punyaKelas(el, 'rounded-2xl')) return;
        if (el.classList.contains('gerak-tumpuk') || (el.parentElement && el.parentElement.closest('.gerak-sorot, .gerak-tumpuk'))) return;
        el.classList.add('gerak-sorot');
        // Lepas kelas setelah selesai supaya transform tidak mengganggu sticky/fixed di dalamnya
        el.addEventListener('animationend', function lepas(e) {
            if (e.target !== el) return;
            el.classList.remove('gerak-sorot', 'gerak-tunggu');
            el.removeEventListener('animationend', lepas);
        });
    });

    // 3. Baris tabel
    main.querySelectorAll('tbody').forEach(function (tb) {
        if (tb.closest('[data-tanpa-gerak]') || tb.children.length < 2) return;
        tb.classList.add('gerak-baris');
    });

    // 4. Bar progres: anak ber-style width di wadah rounded-full overflow-hidden
    main.querySelectorAll('[style*="width"]').forEach(function (el) {
        var p = el.parentElement;
        if (!p || typeof p.className !== 'string' || el.closest('[data-tanpa-gerak]') || el.classList.contains('gerak-bar')) return;
        if (punyaKelas(p, 'rounded-full') && punyaKelas(p, 'overflow-hidden') && !punyaKelas(p, 'gerak-bar')) {
            el.classList.add('gerak-bar');
        }
    });

    // 5. Tahan semua animasi sampai terlihat (scroll reveal)
    if (!('IntersectionObserver' in window)) return;
    var io = new IntersectionObserver(function (entri) {
        entri.forEach(function (e) {
            if (!e.isIntersecting) return;
            e.target.classList.remove('gerak-tunggu');
            io.unobserve(e.target);
        });
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0 });

    main.querySelectorAll('.gerak-sorot, .gerak-tumpuk, .gerak-baris, .gerak-bar').forEach(function (el) {
        el.classList.add('gerak-tunggu');
        io.observe(el);
    });
})();
