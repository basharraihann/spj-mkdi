{{-- Layar progres saat AI meringkas. Form yang punya atribut data-progres otomatis memicunya.
     Persen berupa estimasi (permintaan ke AI satu kali jalan, tidak ada angka asli dari server):
     naik cepat di awal lalu melambat, berhenti di ~92% sampai halaman selesai dimuat ulang. --}}
<div id="progres-ai" hidden role="status" aria-live="polite"
    style="position:fixed;inset:0;z-index:70;display:none;align-items:center;justify-content:center;background:rgba(15,23,42,.45);padding:1rem">
    <div class="w-full rounded-2xl bg-white p-6 shadow-xl" style="max-width:26rem">
        <div class="flex items-center gap-3">
            <svg class="h-6 w-6 animate-spin text-blue-600" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".2"/><path d="M22 12a10 10 0 00-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-slate-900">AI sedang meringkas…</p>
                <p id="progres-ai-tahap" class="text-xs text-slate-500">Menyiapkan data kegiatan</p>
            </div>
            <span id="progres-ai-persen" class="text-lg font-bold tabular-nums text-blue-700">0%</span>
        </div>
        <div class="mt-4 overflow-hidden rounded-full bg-slate-100" style="height:.625rem">
            <div id="progres-ai-bar" class="rounded-full bg-blue-600" style="height:100%;width:0%;transition:width .4s ease"></div>
        </div>
        <p class="mt-3 text-xs leading-relaxed text-slate-500">Biasanya 10–40 detik, tergantung banyaknya kegiatan dan lampiran. Jangan tutup atau muat ulang halaman ini. <span id="progres-ai-detik"></span></p>
    </div>
</div>
<script>
    (function () {
        var box = document.getElementById('progres-ai');
        if (!box) return;
        var bar = document.getElementById('progres-ai-bar');
        var pct = document.getElementById('progres-ai-persen');
        var tahap = document.getElementById('progres-ai-tahap');
        var detik = document.getElementById('progres-ai-detik');
        var tahapan = [[0, 'Menyiapkan data kegiatan'], [15, 'Membaca laporan dan lampiran'], [40, 'Mengirim ke AI'], [60, 'AI menyusun ringkasan'], [85, 'Menyimpan hasil']];
        var mulai = 0, timer = null;

        function mulaiProgres() {
            if (timer) return;
            mulai = Date.now();
            box.hidden = false;
            box.style.display = 'flex';
            timer = setInterval(function () {
                var s = (Date.now() - mulai) / 1000;
                var p = Math.min(92, 92 * (1 - Math.exp(-s / 18)));
                var bulat = Math.floor(p);
                bar.style.width = p.toFixed(1) + '%';
                pct.textContent = bulat + '%';
                for (var i = tahapan.length - 1; i >= 0; i--) { if (bulat >= tahapan[i][0]) { tahap.textContent = tahapan[i][1]; break; } }
                detik.textContent = s > 45 ? 'Masih berjalan (' + Math.floor(s) + ' dtk)…' : '';
            }, 250);
        }

        document.addEventListener('submit', function (e) {
            var f = e.target;
            if (!f || !f.hasAttribute || !f.hasAttribute('data-progres') || e.defaultPrevented) return;
            if (f.dataset.sedang === '1') { e.preventDefault(); return; }
            f.dataset.sedang = '1';
            mulaiProgres();
        });
        // Tombol Back / halaman dipulihkan dari cache: sembunyikan layar progres
        window.addEventListener('pageshow', function (e) {
            if (!e.persisted) return;
            clearInterval(timer); timer = null; box.hidden = true; box.style.display = 'none';
            document.querySelectorAll('form[data-progres]').forEach(function (f) { f.dataset.sedang = '0'; });
        });
    })();
</script>
