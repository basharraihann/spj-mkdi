{{--
    Wawasan lintas menu di dashboard (memo, kegiatan, disposisi). Data: App\Services\DashboardWawasan::untuk().
    Blok yang tampil mengikuti data yang dikirim untuk role tersebut (lihat service).
--}}
@php
    $W = \App\Support\Warna::class;
    $wa = $wawasan ?? [];
    $memo = $wa['memo'] ?? null;
    $keg = $wa['kegiatan'] ?? null;
    $dis = $wa['disposisi'] ?? null;
    $iku = !empty($wa['iku']['label']) ? $wa['iku'] : null;
    $bolehMonitoring = auth()->user() && !auth()->user()->isEselon2();
    $rpR = function ($n) {
        $n = (int) $n;
        foreach ([[1e12, 'T'], [1e9, 'M'], [1e6, 'jt']] as [$b, $s]) {
            if ($n >= $b) return 'Rp ' . rtrim(rtrim(number_format($n / $b, 2, ',', '.'), '0'), ',') . ' ' . $s;
        }
        return 'Rp ' . number_format($n, 0, ',', '.');
    };
    $kartu = 'rounded-2xl border border-slate-200 bg-white shadow-sm';
    $judul = 'text-sm font-semibold text-slate-900';
    $sub = 'mt-0.5 text-xs text-slate-500';
    $chart = [
        'bulan' => $wa['bulan'] ?? [],
        'tahap' => $memo ? [
            'label' => array_values(\App\Services\DashboardWawasan::TAHAP),
            'nilai' => array_values($memo['perTahap']),
            'warna' => collect(array_keys(\App\Services\DashboardWawasan::TAHAP))->map(fn($k) => $W::hex('tahap', $k))->all(),
        ] : null,
        'nominal' => $memo ? [
            'label' => ['Outstanding', 'SAKTI', 'SP2D'],
            'nilai' => array_values($memo['nominal']),
            'warna' => [$W::hex('status', 'outstanding'), $W::hex('status', 'sakti'), $W::hex('status', 'sp2d')],
        ] : null,
        'memoBulan' => $memo ? $memo['perBulan'] : null,
        'jenis' => $memo && $memo['perJenis'] ? ['label' => array_keys($memo['perJenis']), 'nilai' => array_values($memo['perJenis'])] : null,
        'unit' => $memo && $memo['perUnit'] ? [
            'label' => array_keys($memo['perUnit']),
            'outstanding' => array_column($memo['perUnit'], 'outstanding'),
            'sakti' => array_column($memo['perUnit'], 'sakti'),
            'sp2d' => array_column($memo['perUnit'], 'sp2d'),
        ] : null,
        'kegiatan' => $keg,
        'iku' => $iku,
        'disposisi' => $dis ? [
            'perBulan' => $dis['perBulan'],
            'saya' => ['label' => array_keys($dis['statusSaya']), 'nilai' => array_values($dis['statusSaya'])],
        ] : null,
        'warna' => [
            'outstanding' => $W::hex('status', 'outstanding'),
            'sakti' => $W::hex('status', 'sakti'),
            'sp2d' => $W::hex('status', 'sp2d'),
        ],
    ];
@endphp

@if ($memo || $keg || $dis || $iku)
    <div class="space-y-4" data-wawasan>

        {{-- ================= KPI ringkas ================= --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @if ($memo)
                <div class="{{ $kartu }} p-4">
                    <p class="text-xs font-medium text-slate-500">Memo TA {{ $wa['ta'] }}</p>
                    <p class="mt-1.5 text-xl font-semibold tabular-nums text-slate-900">{{ $memo['jumlah'] }}</p>
                    <p class="mt-1 truncate text-xs text-slate-500" title="{{ number_format($memo['total'], 0, ',', '.') }}">{{ $rpR($memo['total']) }}</p>
                </div>
                <div class="{{ $kartu }} p-4">
                    <p class="flex items-center gap-1.5 text-xs font-medium text-slate-500"><span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>Lagi di Keuangan</p>
                    <p class="mt-1.5 text-xl font-semibold tabular-nums text-slate-900">{{ $memo['diKeuangan'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $memo['draft'] }} masih draft di unit</p>
                </div>
                <div class="{{ $kartu }} p-4">
                    <p class="flex items-center gap-1.5 text-xs font-medium text-slate-500"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Sudah cair (SP2D)</p>
                    <p class="mt-1.5 text-xl font-semibold tabular-nums text-slate-900">{{ str_replace('.', ',', $memo['pctSp2d']) }}%</p>
                    <div class="mt-2 h-1 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $memo['pctSp2d']) }}%"></div></div>
                </div>
            @endif
            @if ($dis)
                <div class="{{ $kartu }} p-4">
                    <p class="flex items-center gap-1.5 text-xs font-medium text-slate-500"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Disposisi buat kamu</p>
                    <p class="mt-1.5 text-xl font-semibold tabular-nums text-slate-900">{{ $dis['perluTindakan'] }}</p>
                    <p class="mt-1 text-xs text-slate-500">perlu ditindaklanjuti · {{ $dis['total'] }} surat</p>
                </div>
            @elseif ($keg)
                <div class="{{ $kartu }} p-4">
                    <p class="text-xs font-medium text-slate-500">Kegiatan TA {{ $wa['ta'] }}</p>
                    <p class="mt-1.5 text-xl font-semibold tabular-nums text-slate-900">{{ $keg['totalAgenda'] }} agenda</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $keg['totalSt'] }} surat tugas</p>
                </div>
            @endif
        </div>

        {{-- ================= Memo ================= --}}
        @if ($memo)
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <section class="{{ $kartu }} p-4 sm:p-5 lg:col-span-2">
                    <h3 class="{{ $judul }}">Alur memo sekarang</h3>
                    <p class="{{ $sub }}">Jumlah memo di tiap tahap, dari draft sampai cair.</p>
                    <div class="relative mt-3 h-56"><canvas id="ws-tahap"></canvas></div>
                </section>
                <section class="{{ $kartu }} p-4 sm:p-5">
                    <h3 class="{{ $judul }}">Komposisi nominal</h3>
                    <p class="{{ $sub }}">Outstanding, SAKTI, dan SP2D.</p>
                    <div class="relative mx-auto mt-3 h-44 max-w-[14rem]"><canvas id="ws-nominal"></canvas></div>
                    <ul class="mt-3 space-y-1.5 text-xs">
                        @foreach (['outstanding' => 'Outstanding', 'sakti' => 'SAKTI', 'sp2d' => 'SP2D'] as $k => $l)
                            <li class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-1.5 text-slate-600"><span class="h-1.5 w-1.5 rounded-full {{ $W::dot('status', $k) }}"></span>{{ $l }}</span>
                                <b class="font-semibold tabular-nums text-slate-900">{{ $rpR($memo['nominal'][$k]) }}</b>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <section class="{{ $kartu }} p-4 sm:p-5 lg:col-span-2">
                    <h3 class="{{ $judul }}">Memo per bulan</h3>
                    <p class="{{ $sub }}">Banyaknya memo yang dibuat tiap bulan, dipisah statusnya.</p>
                    <div class="relative mt-3 h-56"><canvas id="ws-memo-bulan"></canvas></div>
                </section>
                <section class="{{ $kartu }} p-4 sm:p-5">
                    <h3 class="{{ $judul }}">Nominal per jenis memo</h3>
                    <p class="{{ $sub }}">Jenis memo dengan anggaran terbesar.</p>
                    @if ($chart['jenis'])
                        <div class="relative mt-3 h-56"><canvas id="ws-jenis"></canvas></div>
                    @else
                        <p class="mt-6 text-center text-xs text-slate-400">Belum ada memo nih.</p>
                    @endif
                </section>
            </div>

            @if ($chart['unit'])
                <section class="{{ $kartu }} p-4 sm:p-5">
                    <h3 class="{{ $judul }}">Nominal memo per unit</h3>
                    <p class="{{ $sub }}">10 unit dengan memo terbesar, dipisah statusnya.</p>
                    <div class="relative mt-3 h-64"><canvas id="ws-unit"></canvas></div>
                </section>
            @endif

            @if ($memo['tertahan'])
                <section class="{{ $kartu }} overflow-hidden">
                    <div class="flex flex-wrap items-end justify-between gap-2 border-b border-slate-100 px-4 py-3.5 sm:px-5">
                        <div>
                            <h3 class="{{ $judul }}">Memo yang paling lama tertahan</h3>
                            <p class="{{ $sub }}">Belum cair, diurutkan dari yang paling lama.</p>
                        </div>
                        @if ($bolehMonitoring)
                            <a href="{{ route('monitoring.index') }}" class="text-xs font-medium text-blue-600 hover:text-blue-800">Buka Monitoring Memo →</a>
                        @endif
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($memo['tertahan'] as $t)
                            <li class="flex items-center gap-3 px-4 py-3 sm:px-5">
                                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-xs font-semibold tabular-nums {{ $t['umur'] > 30 ? 'bg-red-50 text-red-700' : ($t['umur'] > 14 ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}"><span class="leading-none">{{ $t['umur'] }}<span class="block text-[9px] font-medium opacity-70">hari</span></span></span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-slate-800" title="{{ $t['uraian'] }}">{{ $t['uraian'] ?: $t['nomor'] }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $t['nomor'] }}@if ($t['unit']) · {{ $t['unit'] }}@endif · {{ $t['tahap'] }}</p>
                                </div>
                                <span class="shrink-0 text-sm font-semibold tabular-nums text-slate-900">{{ $rpR($t['nominal']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif

        {{-- ================= Anggaran per IKU ================= --}}
        @if ($iku)
            <section class="{{ $kartu }} p-4 sm:p-5">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h3 class="{{ $judul }}">Anggaran memo per IKU</h3>
                        <p class="{{ $sub }}">IKU dengan anggaran terbesar: sudah cair vs masih proses.</p>
                    </div>
                    <a href="{{ route('kinerja.index', ['tampil' => 'iku']) }}" class="text-xs font-medium text-blue-600 hover:text-blue-800">Buka Kinerja →</a>
                </div>
                <div class="relative mt-3 h-64"><canvas id="ws-iku"></canvas></div>
            </section>
        @endif

        {{-- ================= Kegiatan & Disposisi ================= --}}
        @if ($keg || $dis)
            <div class="grid grid-cols-1 gap-4 {{ $keg && $dis ? 'lg:grid-cols-2' : '' }}">
                @if ($keg)
                    <section class="{{ $kartu }} p-4 sm:p-5">
                        <h3 class="{{ $judul }}">Agenda & surat tugas per bulan</h3>
                        <p class="{{ $sub }}">{{ $keg['totalAgenda'] }} agenda dan {{ $keg['totalSt'] }} surat tugas di TA {{ $wa['ta'] }}.</p>
                        <div class="relative mt-3 h-56"><canvas id="ws-kegiatan"></canvas></div>
                    </section>
                @endif
                @if ($dis)
                    <section class="{{ $kartu }} p-4 sm:p-5">
                        <div class="flex flex-wrap items-end justify-between gap-2">
                            <div>
                                <h3 class="{{ $judul }}">Surat masuk & disposisi</h3>
                                <p class="{{ $sub }}">{{ $dis['statusSurat']['proses'] }} masih diproses, {{ $dis['statusSurat']['selesai'] }} sudah selesai.</p>
                            </div>
                            <a href="{{ route('disposisi.index') }}" class="text-xs font-medium text-blue-600 hover:text-blue-800">Buka Disposisi →</a>
                        </div>
                        <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-5">
                            <div class="relative h-48 sm:col-span-3"><canvas id="ws-dis-bulan"></canvas></div>
                            <div class="relative h-48 sm:col-span-2"><canvas id="ws-dis-saya"></canvas></div>
                        </div>
                    </section>
                @endif
            </div>
        @endif
    </div>

    <script type="application/json" id="ws-data">@json($chart)</script>
    @once
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    @endonce
    <script>
        (function () {
            function mulai() {
                if (typeof Chart === 'undefined') return;
                const D = JSON.parse(document.getElementById('ws-data').textContent);
                const font = getComputedStyle(document.body).fontFamily;
                Chart.defaults.font.family = font;
                Chart.defaults.font.size = 11;
                Chart.defaults.color = '#64748b';
                Chart.defaults.animation.duration = 1100;
                Chart.defaults.animation.easing = 'easeOutQuart';
                const grid = { color: '#f1f5f9', drawTicks: false };
                const rpR = (n) => {
                    for (const [b, s] of [[1e12, 'T'], [1e9, 'M'], [1e6, 'jt']]) if (n >= b) return 'Rp ' + (n / b).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' ' + s;
                    return 'Rp ' + Math.round(n).toLocaleString('id-ID');
                };
                const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
                const legenda = { position: 'bottom', labels: { boxWidth: 8, boxHeight: 8, usePointStyle: true, pointStyle: 'circle', padding: 14 } };
                const el = (id) => document.getElementById(id);
                const W = D.warna;

                if (D.tahap && el('ws-tahap')) new Chart(el('ws-tahap'), {
                    type: 'bar',
                    data: { labels: D.tahap.label, datasets: [{ data: D.tahap.nilai, backgroundColor: D.tahap.warna, borderRadius: 6, maxBarThickness: 22 }] },
                    options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => ' ' + c.raw + ' memo' } } },
                        scales: { x: { grid, beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } } },
                });

                if (D.nominal && el('ws-nominal')) new Chart(el('ws-nominal'), {
                    type: 'doughnut',
                    data: { labels: D.nominal.label, datasets: [{ data: D.nominal.nilai, backgroundColor: D.nominal.warna, borderWidth: 2, borderColor: '#fff', hoverOffset: 6 }] },
                    options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => ' ' + c.label + ': ' + rp(c.raw) } } } },
                });

                if (D.memoBulan && el('ws-memo-bulan')) new Chart(el('ws-memo-bulan'), {
                    type: 'bar',
                    data: { labels: D.bulan, datasets: [
                        { label: 'Outstanding', data: D.memoBulan.outstanding, backgroundColor: W.outstanding, borderRadius: 4, maxBarThickness: 26 },
                        { label: 'SAKTI', data: D.memoBulan.sakti, backgroundColor: W.sakti, borderRadius: 4, maxBarThickness: 26 },
                        { label: 'SP2D', data: D.memoBulan.sp2d, backgroundColor: W.sp2d, borderRadius: 4, maxBarThickness: 26 },
                    ] },
                    options: { maintainAspectRatio: false, plugins: { legend: legenda },
                        scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, grid, beginAtZero: true, ticks: { precision: 0 } } } },
                });

                if (D.jenis && el('ws-jenis')) new Chart(el('ws-jenis'), {
                    type: 'bar',
                    data: { labels: D.jenis.label, datasets: [{ data: D.jenis.nilai, backgroundColor: '#2563eb', borderRadius: 6, maxBarThickness: 18 }] },
                    options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => ' ' + rp(c.raw) } } },
                        scales: { x: { grid, beginAtZero: true, ticks: { callback: (v) => rpR(v), maxTicksLimit: 4, maxRotation: 0 } }, y: { grid: { display: false }, ticks: { callback: function (v) { const t = this.getLabelForValue(v); return t.length > 18 ? t.slice(0, 17) + '…' : t; } } } } },
                });

                if (D.unit && el('ws-unit')) new Chart(el('ws-unit'), {
                    type: 'bar',
                    data: { labels: D.unit.label, datasets: [
                        { label: 'Outstanding', data: D.unit.outstanding, backgroundColor: W.outstanding, borderRadius: 4, maxBarThickness: 34 },
                        { label: 'SAKTI', data: D.unit.sakti, backgroundColor: W.sakti, borderRadius: 4, maxBarThickness: 34 },
                        { label: 'SP2D', data: D.unit.sp2d, backgroundColor: W.sp2d, borderRadius: 4, maxBarThickness: 34 },
                    ] },
                    options: { maintainAspectRatio: false, plugins: { legend: legenda, tooltip: { callbacks: { label: (c) => ' ' + c.dataset.label + ': ' + rp(c.raw) } } },
                        scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, grid, beginAtZero: true, ticks: { callback: (v) => rpR(v), maxTicksLimit: 5 } } } },
                });

                if (D.iku && el('ws-iku')) new Chart(el('ws-iku'), {
                    type: 'bar',
                    data: { labels: D.iku.label, datasets: [
                        { label: 'Sudah cair (SP2D)', data: D.iku.realisasi, backgroundColor: '#2563eb', borderRadius: 4, maxBarThickness: 30 },
                        { label: 'Masih proses', data: D.iku.proses, backgroundColor: '#bfdbfe', borderRadius: 4, maxBarThickness: 30 },
                    ] },
                    options: { maintainAspectRatio: false, plugins: { legend: legenda, tooltip: { callbacks: {
                        title: (it) => it[0].label + (D.iku.judul[it[0].dataIndex] ? ' · ' + D.iku.judul[it[0].dataIndex].slice(0, 70) : ''),
                        label: (c) => ' ' + c.dataset.label + ': ' + rp(c.raw) } } },
                        scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, grid, beginAtZero: true, ticks: { callback: (v) => rpR(v), maxTicksLimit: 5 } } } },
                });

                if (D.kegiatan && el('ws-kegiatan')) new Chart(el('ws-kegiatan'), {
                    type: 'line',
                    data: { labels: D.bulan, datasets: [
                        { label: 'Agenda', data: D.kegiatan.agenda, borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,.10)', fill: true, tension: .35, pointRadius: 2.5, borderWidth: 2 },
                        { label: 'Surat tugas', data: D.kegiatan.suratTugas, borderColor: '#1e293b', backgroundColor: 'transparent', tension: .35, pointRadius: 2.5, borderWidth: 2, borderDash: [5, 4] },
                    ] },
                    options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, plugins: { legend: legenda },
                        scales: { x: { grid: { display: false } }, y: { grid, beginAtZero: true, ticks: { precision: 0 } } } },
                });

                if (D.disposisi && el('ws-dis-bulan')) new Chart(el('ws-dis-bulan'), {
                    type: 'bar',
                    data: { labels: D.bulan, datasets: [{ label: 'Surat masuk', data: D.disposisi.perBulan, backgroundColor: '#2563eb', borderRadius: 4, maxBarThickness: 18 }] },
                    options: { maintainAspectRatio: false, plugins: { legend: { display: false } },
                        scales: { x: { grid: { display: false } }, y: { grid, beginAtZero: true, ticks: { precision: 0 } } } },
                });

                if (D.disposisi && el('ws-dis-saya')) new Chart(el('ws-dis-saya'), {
                    type: 'doughnut',
                    data: { labels: D.disposisi.saya.label, datasets: [{ data: D.disposisi.saya.nilai, backgroundColor: ['#f59e0b', '#3b82f6', '#8b5cf6', '#10b981'], borderWidth: 2, borderColor: '#fff' }] },
                    options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: legenda, title: { display: true, text: 'Disposisi buat kamu', font: { size: 11, weight: '600' }, color: '#334155' } } },
                });
            }
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mulai); else mulai();
        })();
    </script>
@endif
