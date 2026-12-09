{{--
    Tab Rekap Perdin Pegawai: filter periode + isi (kinerja._perdin-isi).
    Mengganti bulan / tanggal tidak memuat ulang halaman: isi tab diambil lewat fetch (header X-Perdin-Isi)
    lalu ditukar, URL diperbarui dengan history.replaceState.
--}}
@php
    $periode = $rekapPerdin['periode'];
    $bulanPanjang = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $adaFilter = $periode['bulan'] || $periode['dariStr'] || $periode['sampaiStr'];
@endphp

<div class="space-y-5">
    {{-- Filter periode --}}
    <form method="GET" action="{{ route('kinerja.index') }}" id="perdin-filter"
        class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <input type="hidden" name="tampil" value="perdin">
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <div class="flex items-center gap-2.5 self-center pr-2">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-slate-900/5 text-slate-600 ring-1 ring-inset ring-slate-900/5">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z"/></svg>
            </span>
            <div>
                <p class="text-sm font-semibold text-slate-900">Periode</p>
                <p class="text-xs text-slate-500" data-periode-label>{{ $periode['label'] }}</p>
            </div>
        </div>
        <div class="w-full sm:w-48">
            <label for="pd-bulan" class="mb-1 block text-xs font-medium text-slate-500">Bulan</label>
            <select id="pd-bulan" name="bulan" class="js-searchable" data-allow-empty="1" data-placeholder="Semua bulan">
                <option value="">Semua bulan</option>
                @foreach ($bulanPanjang as $i => $b)
                    <option value="{{ $i + 1 }}" @selected($periode['bulan'] === $i + 1)>{{ $b }}</option>
                @endforeach
            </select>
        </div>
        <div class="w-full sm:w-52">
            <label for="pd-dari" class="mb-1 block text-xs font-medium text-slate-500">Dari tanggal</label>
            <input type="date" id="pd-dari" name="dari" value="{{ $periode['dariStr'] }}" min="{{ $tahun }}-01-01" max="{{ $tahun }}-12-31"
                class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
        </div>
        <div class="w-full sm:w-52">
            <label for="pd-sampai" class="mb-1 block text-xs font-medium text-slate-500">Sampai tanggal</label>
            <input type="date" id="pd-sampai" name="sampai" value="{{ $periode['sampaiStr'] }}" min="{{ $tahun }}-01-01" max="{{ $tahun }}-12-31"
                class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
        </div>
        <button type="button" data-perdin-reset @class(['inline-flex h-[42px] items-center rounded-lg px-3 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900', 'hidden' => !$adaFilter])>Reset</button>
        <span data-perdin-muat class="hidden h-[42px] items-center gap-2 text-xs text-slate-500">
            <svg class="h-4 w-4 animate-spin text-blue-600" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".2" stroke-width="3"/><path d="M21 12a9 9 0 00-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            Memuat…
        </span>
    </form>

    <div id="perdin-isi" class="transition-opacity duration-150">
        @include('kinerja._perdin-isi')
    </div>
</div>

<style>
    .pg-grid { display: grid; grid-template-columns: minmax(0, 1fr) repeat(2, auto); gap: .75rem 1rem; align-items: center; }
    .pg-grid > .pg-sel:nth-of-type(4) { grid-column: 1 / -1; }
    .pg-label { display: block; font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: #94a3b8; }
    @media (max-width: 639px) { .pg-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .pg-grid > div:first-child { grid-column: 1 / -1; } }
    @media (min-width: 768px) {
        .pg-grid { grid-template-columns: minmax(0, 1fr) 5.5rem 5rem 13rem 1rem; gap: 1.25rem; }
        .pg-grid > .pg-sel:nth-of-type(4) { grid-column: auto; }
        .pg-grid .pg-label { display: none; }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        var BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        var juta = function (v) { return Number(v).toLocaleString('id-ID', { maximumFractionDigits: 0 }); };
        var rpJt = function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt'; };
        var grafik = null;

        // Gambar ulang grafik per bulan dari data JSON (#perdin-data) di isi tab
        function perdinGrafik() {
            if (grafik) { grafik.destroy(); grafik = null; }
            var kanvas = document.getElementById('chart-perdin-bulan');
            var sumber = document.getElementById('perdin-data');
            if (!kanvas || !sumber || !window.Chart) return;
            var d = JSON.parse(sumber.textContent);
            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.color = '#64748b';
            grafik = new Chart(kanvas, {
                data: {
                    labels: BULAN,
                    datasets: [
                        { type: 'bar', label: 'Jumlah perjalanan', yAxisID: 'y', order: 2, data: d.jumlah, backgroundColor: '#6366f1', borderRadius: 4, maxBarThickness: 32 },
                        { type: 'line', label: 'Biaya', yAxisID: 'y2', order: 1, data: d.biaya.map(function (n) { return n / 1e6; }),
                            borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.08)', fill: true, borderWidth: 2, tension: .35, pointRadius: 2.5, pointBackgroundColor: '#10b981' }
                    ]
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { grid: { display: false }, border: { display: false } },
                        y: { beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { precision: 0 } },
                        y2: { position: 'right', beginAtZero: true, grid: { display: false }, border: { display: false }, ticks: { callback: juta } }
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 14 } },
                        tooltip: { callbacks: { label: function (c) { return c.dataset.yAxisID === 'y2' ? 'Biaya  ' + rpJt(c.parsed.y) : 'Perjalanan  ' + c.parsed.y; } } }
                    }
                }
            });
        }

        var form = document.getElementById('perdin-filter');
        var isi = document.getElementById('perdin-isi');
        var label = form.querySelector('[data-periode-label]');
        var tReset = form.querySelector('[data-perdin-reset]');
        var muat = form.querySelector('[data-perdin-muat]');
        var urutan = 0;

        function tampilMuat(ya) {
            muat.classList.toggle('hidden', !ya);
            muat.classList.toggle('inline-flex', ya);
            isi.style.opacity = ya ? '.5' : '';
            isi.style.pointerEvents = ya ? 'none' : '';
        }

        function terapkan() {
            var params = new URLSearchParams(new FormData(form));
            ['bulan', 'dari', 'sampai'].forEach(function (k) { if (!params.get(k)) params.delete(k); });
            var url = form.action + '?' + params.toString();
            var nomor = ++urutan;
            tReset.classList.toggle('hidden', !(params.get('bulan') || params.get('dari') || params.get('sampai')));
            tampilMuat(true);
            fetch(url, { headers: { 'X-Perdin-Isi': '1', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
                .then(function (html) {
                    if (nomor !== urutan) return; // ada permintaan yang lebih baru
                    isi.innerHTML = html;
                    var akar = isi.querySelector('[data-periode]');
                    if (akar) label.textContent = akar.getAttribute('data-periode');
                    history.replaceState(null, '', url);
                    perdinGrafik();
                })
                .catch(function () { window.location.href = url; })
                .finally(function () { if (nomor === urutan) tampilMuat(false); });
        }

        // Kosongkan bulan tanpa memicu filter; event change perlu supaya kotak dropdown (searchable.js) ikut kosong
        var diam = false;
        function kosongkanBulan() {
            if (!form.bulan.value) return;
            diam = true;
            form.bulan.value = '';
            form.bulan.dispatchEvent(new Event('change', { bubbles: true }));
            diam = false;
        }

        // Bulan dan rentang tanggal saling mengosongkan
        form.bulan.addEventListener('change', function () {
            if (diam) return;
            if (form.bulan.value) { form.dari.value = ''; form.sampai.value = ''; }
            terapkan();
        });
        [form.dari, form.sampai].forEach(function (el) {
            el.addEventListener('change', function () {
                if (el.value) kosongkanBulan();
                terapkan();
            });
        });
        tReset.addEventListener('click', function () {
            kosongkanBulan();
            form.dari.value = ''; form.sampai.value = '';
            terapkan();
        });
        form.addEventListener('submit', function (e) { e.preventDefault(); terapkan(); });

        perdinGrafik();
    })();
</script>
