{{--
    Garis loading global (2px, gradasi biru -> ungu) di paling atas layar.
    Muncul saat pindah halaman: klik tautan / kirim form di tab yang sama.
    Tidak muncul untuk: tautan target _blank, tautan download, anchor (#), Ctrl/Cmd/Shift+klik,
    dan klik yang sudah dibatalkan skrip lain (preventDefault).
    Unduhan file tidak memindahkan halaman, jadi garis otomatis selesai sendiri setelah beberapa detik.
    Gaya: #spj-loading di public/css/spj-ui.css.
--}}
<div id="spj-loading" aria-hidden="true"></div>
<script>
    (function () {
        var bar = document.getElementById('spj-loading');
        if (!bar) return;
        var timer = null, aman = null;

        function selesai() {
            clearTimeout(timer); clearTimeout(aman);
            if (!bar.classList.contains('is-jalan')) return;
            bar.style.transition = '';
            bar.classList.add('is-selesai');
            timer = setTimeout(function () {
                bar.classList.remove('is-jalan', 'is-selesai');
                bar.style.transform = '';
            }, 350);
        }

        function mulai(tanpaBatas) {
            clearTimeout(timer); clearTimeout(aman);
            bar.classList.remove('is-selesai');
            bar.classList.add('is-jalan');
            // Cepat ke 30%, lalu merayap pelan sampai 90% sambil menunggu server
            bar.style.transition = 'none';
            bar.style.transform = 'scaleX(0)';
            void bar.offsetWidth;
            bar.style.transition = '';
            bar.style.transform = 'scaleX(.3)';
            timer = setTimeout(function () {
                bar.style.transition = 'transform 12s cubic-bezier(.08, .6, .2, 1), opacity .2s';
                bar.style.transform = 'scaleX(.9)';
            }, 250);
            // Jaga-jaga (mis. unduhan file): halaman tidak berganti, tutup sendiri
            if (!tanpaBatas) aman = setTimeout(selesai, 8000);
        }

        // Dipakai public/js/unduh-loading.js: garis tetap jalan sampai file unduhan benar-benar datang
        window.spjLoading = { mulai: function () { mulai(true); }, selesai: selesai };

        document.addEventListener('click', function (e) {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            var a = e.target.closest && e.target.closest('a[href]');
            if (!a || a.hasAttribute('download') || a.dataset.noLoading !== undefined) return;
            if (a.target && a.target !== '_self') return;
            var url;
            try { url = new URL(a.href, location.href); } catch (err) { return; }
            if (url.origin !== location.origin || !/^https?:$/.test(url.protocol)) return;
            if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
            mulai();
        });

        document.addEventListener('submit', function (e) {
            var f = e.target;
            if (e.defaultPrevented || !f || (f.target && f.target !== '_self') || f.dataset.noLoading !== undefined) return;
            mulai();
        });

        // Kembali lewat tombol Back (bfcache) atau halaman selesai dimuat: pastikan garis hilang
        window.addEventListener('pageshow', selesai);
    })();
</script>
