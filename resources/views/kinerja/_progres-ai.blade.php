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
                <p data-pa-tahap class="text-xs text-slate-500">Menyiapkan data kegiatan</p>
            </div>
            <span data-pa-persen class="text-lg font-bold tabular-nums text-blue-700">0%</span>
            <button type="button" id="progres-ai-kecil" title="Kecilkan" aria-label="Kecilkan ke pojok kanan bawah"
                class="-mr-2 shrink-0 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100">
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4 10a.75.75 0 01.75-.75h10.5a.75.75 0 010 1.5H4.75A.75.75 0 014 10z" clip-rule="evenodd"/></svg>
            </button>
        </div>
        <div class="mt-4 overflow-hidden rounded-full bg-slate-100" style="height:.625rem">
            <div data-pa-bar class="rounded-full bg-blue-600" style="height:100%;width:0%;transition:width .4s ease"></div>
        </div>
        <p class="mt-3 text-xs leading-relaxed text-slate-500">Biasanya 10–40 detik, tergantung banyaknya kegiatan dan lampiran. Tunggu sebentar ya, jangan tutup atau muat ulang halaman ini. <span id="progres-ai-detik"></span></p>
    </div>
</div>

{{-- Versi kecil (pojok kanan bawah) saat dikecilkan: halaman di belakangnya bisa dipakai lagi --}}
<style>@media (max-width:1023px){#progres-ai-mini{bottom:5rem !important}}</style>
<div id="progres-ai-mini" hidden role="status" aria-live="polite"
    style="position:fixed;right:1rem;bottom:1rem;z-index:70;display:none;width:18rem;max-width:calc(100vw - 2rem)"
    class="rounded-2xl border border-slate-200 bg-white p-3 shadow-xl">
    <div class="flex items-center gap-2.5">
        <svg class="h-5 w-5 shrink-0 animate-spin text-blue-600" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".2"/><path d="M22 12a10 10 0 00-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
        <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold text-slate-900">AI sedang meringkas…</p>
            <p data-pa-tahap class="truncate text-[11px] text-slate-500"></p>
        </div>
        <span data-pa-persen class="text-sm font-bold tabular-nums text-blue-700">0%</span>
        <button type="button" id="progres-ai-besar" title="Perbesar" aria-label="Perbesar"
            class="shrink-0 rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/></svg>
        </button>
    </div>
    <div class="mt-2 overflow-hidden rounded-full bg-slate-100" style="height:.375rem">
        <div data-pa-bar class="rounded-full bg-blue-600" style="height:100%;width:0%;transition:width .4s ease"></div>
    </div>
</div>
<script>
    (function () {
        var box = document.getElementById('progres-ai');
        if (!box) return;
        var mini = document.getElementById('progres-ai-mini');
        var detik = document.getElementById('progres-ai-detik');
        var set = function (sel, fn) { document.querySelectorAll(sel).forEach(fn); };
        function tampil(besar) {
            box.hidden = !besar; box.style.display = besar ? 'flex' : 'none';
            mini.hidden = besar; mini.style.display = besar ? 'none' : 'block';
        }
        var tahapan = [[0, 'Menyiapkan data kegiatan'], [15, 'Membaca laporan dan lampiran'], [40, 'Mengirim ke AI'], [60, 'AI menyusun ringkasan'], [85, 'Menyimpan hasil']];
        var mulai = 0, timer = null;

        function mulaiProgres() {
            if (timer) return;
            mulai = Date.now();
            tampil(true);
            timer = setInterval(function () {
                var s = (Date.now() - mulai) / 1000;
                var p = Math.min(92, 92 * (1 - Math.exp(-s / 18)));
                var bulat = Math.floor(p);
                var nama = tahapan[0][1];
                for (var i = tahapan.length - 1; i >= 0; i--) { if (bulat >= tahapan[i][0]) { nama = tahapan[i][1]; break; } }
                set('[data-pa-bar]', function (el) { el.style.width = p.toFixed(1) + '%'; });
                set('[data-pa-persen]', function (el) { el.textContent = bulat + '%'; });
                set('[data-pa-tahap]', function (el) { el.textContent = nama; });
                detik.textContent = s > 45 ? 'Masih berjalan (' + Math.floor(s) + ' dtk)…' : '';
            }, 250);
        }

        document.getElementById('progres-ai-kecil').addEventListener('click', function () { tampil(false); });
        document.getElementById('progres-ai-besar').addEventListener('click', function () { tampil(true); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !box.hidden) tampil(false); });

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
            clearInterval(timer); timer = null; box.hidden = true; box.style.display = 'none'; mini.hidden = true; mini.style.display = 'none';
            document.querySelectorAll('form[data-progres]').forEach(function (f) { f.dataset.sedang = '0'; });
        });
    })();
</script>
