{{--
    Tab Rekap Perdin Pegawai: tiap pegawai dengan jumlah perjalanan dinas, hari, biaya, disposisi, dan detail kegiatannya.
    Data dari KinerjaController::rekapPerdin().
--}}
@php
    $rk = $rekapPerdin;
    $rp = fn($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $rpRingkas = function ($n) {
        $n = (int) $n;
        foreach ([[1000000000000, 'T'], [1000000000, 'M'], [1000000, 'jt']] as [$batas, $satuan]) {
            if ($n >= $batas) {
                return 'Rp ' . rtrim(rtrim(number_format($n / $batas, 2, ',', '.'), '0'), ',') . ' ' . $satuan;
            }
        }
        return 'Rp ' . number_format($n, 0, ',', '.');
    };
    $daftar = $rk['pegawai'];
    $maksBiaya = max(1, (int) $daftar->max('biaya'));
    $labelStatus = ['sp2d' => 'SP2D', 'sakti' => 'SAKTI', 'outstanding' => 'Outstanding', 'batal' => 'Batal'];
    $warnaStatus = array_map(fn($w) => $w['badge'], \App\Support\Warna::PETA['status']);
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $top = $daftar->take(10)->values();
    $dataTop = $top->map(fn($p) => ['nama' => $p['nama'], 'real' => $p['realisasi'], 'sisa' => $p['biaya'] - $p['realisasi'], 'jumlah' => $p['jumlah']])->all();
    $rataBiaya = $daftar->count() ? (int) round($rk['totalBiaya'] / $daftar->count()) : 0;

    $ikon = [
        'orang' => 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z',
        'pesawat' => 'M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5',
        'hari' => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'uang' => 'M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z',
    ];
@endphp

<div class="space-y-5">
    {{-- KPI --}}
    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['ikon' => $ikon['orang'], 'warna' => 'bg-blue-50 text-blue-600', 'label' => 'Pegawai yang perdin', 'nilai' => $daftar->count() . ' orang',
                'sub' => $daftar->where('status', 'PNS')->count() . ' PNS · ' . $daftar->where('status', '!=', 'PNS')->count() . ' Non PNS'],
            ['ikon' => $ikon['pesawat'], 'warna' => 'bg-indigo-50 text-indigo-600', 'label' => 'Perjalanan dinas', 'nilai' => $rk['jumlahPerjalanan'] . ' perjalanan',
                'sub' => 'dari ' . $rk['jumlahAgenda'] . ' agenda'],
            ['ikon' => $ikon['hari'], 'warna' => 'bg-amber-50 text-amber-600', 'label' => 'Total hari dinas', 'nilai' => number_format($rk['totalHari'], 0, ',', '.') . ' hari',
                'sub' => $daftar->count() ? 'rata-rata ' . number_format($rk['totalHari'] / $daftar->count(), 1, ',', '.') . ' hari / pegawai' : '–'],
            ['ikon' => $ikon['uang'], 'warna' => 'bg-emerald-50 text-emerald-600', 'label' => 'Total biaya perdin', 'nilai' => $rpRingkas($rk['totalBiaya']),
                'sub' => 'rata-rata ' . $rpRingkas($rataBiaya) . ' / pegawai', 'judul' => $rp($rk['totalBiaya'])],
        ] as $k)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg {{ $k['warna'] }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $k['ikon'] }}"/></svg>
                    </span>
                    <p class="truncate text-xs font-medium text-slate-500">{{ $k['label'] }}</p>
                </div>
                <p class="mt-3 truncate text-xl font-semibold tabular-nums tracking-tight text-slate-900 sm:text-2xl" title="{{ $k['judul'] ?? $k['nilai'] }}">{{ $k['nilai'] }}</p>
                <p class="mt-1.5 truncate text-[11px] text-slate-500">{{ $k['sub'] }}</p>
            </div>
        @endforeach
    </section>

    @if ($daftar->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-14 text-center text-sm text-slate-500">
            Belum ada perjalanan dinas pada tahun {{ $tahun }}.
        </div>
    @else
        {{-- Grafik --}}
        <section class="grid grid-cols-1 gap-5 lg:grid-cols-5">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-3">
                <header class="px-5 pt-4">
                    <h3 class="text-sm font-semibold text-slate-900">Perjalanan dinas per bulan {{ $tahun }}</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Batang: jumlah perjalanan. Garis: biaya (Rp juta).</p>
                </header>
                <div class="relative h-80 p-4"><canvas id="chart-perdin-bulan" role="img" aria-label="Grafik perjalanan dinas per bulan"></canvas></div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                <header class="px-5 pt-4">
                    <h3 class="text-sm font-semibold text-slate-900">10 pegawai dengan biaya terbesar</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Total biaya perdin {{ $tahun }} (Rp juta).</p>
                </header>
                <div class="relative h-80 p-4"><canvas id="chart-perdin-top" role="img" aria-label="Grafik pegawai dengan biaya perdin terbesar"></canvas></div>
            </div>
        </section>

        {{-- Tabel pegawai --}}
        <section x-data="{ q: '', status: '', urut: 'biaya',
                cocok(t, s) { const k = this.q.trim().toLowerCase(); return (!k || k.split(/\s+/).every((w) => t.includes(w))) && (!this.status || s === this.status); } }"
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">Rekap per pegawai</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Klik baris untuk melihat detail perjalanan dinasnya.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="relative">
                        <span class="sr-only">Cari pegawai</span>
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                        <input type="search" x-model="q" placeholder="Cari nama, NIP, jabatan, kegiatan, tujuan…"
                            class="w-72 rounded-xl border border-slate-200 py-2 pl-9 pr-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100">
                    </label>
                    <select x-model="status" aria-label="Status kepegawaian"
                        class="rounded-xl border border-slate-200 py-2 pl-3 pr-8 text-sm focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100">
                        <option value="">Semua status</option>
                        <option value="PNS">PNS</option>
                        <option value="Non PNS">Non PNS</option>
                    </select>
                    <button type="button" @click="$dispatch('pg-tutup')" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50">Tutup semua</button>
                </div>
            </header>

            <div class="hidden border-b border-slate-100 bg-slate-50/70 px-5 py-2 text-[10px] font-semibold uppercase tracking-wide text-slate-400 md:grid"
                style="grid-template-columns: minmax(0,1fr) 5.5rem 5rem 6rem 13rem 1rem; gap: 1.25rem">
                <span>Pegawai</span><span class="text-right">Perdin</span><span class="text-right">Hari</span><span class="text-right">Disposisi</span><span>Biaya</span><span></span>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($daftar as $pg)
                    @php
                        $teks = mb_strtolower(implode(' ', array_filter([
                            $pg['nama'], $pg['nip'], $pg['jabatan'], $pg['unit_kerja'],
                            $pg['perdin']->pluck('uraian')->implode(' '), $pg['perdin']->pluck('tujuan')->implode(' '),
                        ])));
                        $lebar = round($pg['biaya'] / $maksBiaya * 100, 1);
                        $lebarReal = $pg['biaya'] ? round($pg['realisasi'] / $maksBiaya * 100, 1) : 0;
                    @endphp
                    <div x-data="{ buka: false }" @pg-tutup.window="buka = false" x-show="cocok(@js($teks), @js($pg['status']))">
                        <button type="button" @click="buka = !buka" :aria-expanded="buka"
                            :class="buka ? 'bg-blue-50/50' : 'hover:bg-slate-50'"
                            class="pg-grid w-full px-5 py-3.5 text-left transition focus:outline-none focus-visible:ring-4 focus-visible:ring-inset focus-visible:ring-blue-100">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-100 text-xs font-bold text-slate-600">
                                    {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(preg_replace('/^(dr|ir|drs|dra|h|hj)\.?\s+/i', '', $pg['nama']), 0, 2)) }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900" title="{{ $pg['nama'] }}">{{ $pg['nama'] }}</p>
                                    <p class="truncate text-[11px] text-slate-500">
                                        <span class="font-medium {{ $pg['status'] === 'PNS' ? 'text-blue-700' : 'text-orange-600' }}">{{ $pg['status'] }}</span>
                                        @if ($pg['jabatan']) · {{ $pg['jabatan'] }}@endif
                                    </p>
                                </div>
                            </div>
                            <div class="pg-sel md:text-right"><span class="pg-label">Perdin</span><b class="text-base font-semibold tabular-nums text-slate-900">{{ $pg['jumlah'] }}</b><span class="text-[11px] text-slate-500"> kali</span></div>
                            <div class="pg-sel md:text-right"><span class="pg-label">Hari</span><b class="text-base font-semibold tabular-nums text-slate-900">{{ $pg['hari'] }}</b><span class="text-[11px] text-slate-500"> hari</span></div>
                            <div class="pg-sel md:text-right" title="{{ $pg['disposisi_selesai'] }} dari {{ $pg['disposisi'] }} disposisi sudah selesai">
                                <span class="pg-label">Disposisi</span>
                                <b class="text-base font-semibold tabular-nums {{ $pg['disposisi'] ? 'text-slate-900' : 'text-slate-300' }}">{{ $pg['disposisi'] }}</b>
                                @if ($pg['disposisi'])<span class="text-[11px] text-emerald-600"> ({{ $pg['disposisi_selesai'] }} ✓)</span>@endif
                            </div>
                            <div class="pg-sel min-w-0">
                                <span class="pg-label">Biaya</span>
                                <p class="text-sm font-semibold tabular-nums text-slate-900" title="{{ $rp($pg['biaya']) }}">{{ $rpRingkas($pg['biaya']) }}</p>
                                <div class="mt-1 flex h-1.5 w-full overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                    <div class="h-full bg-emerald-500" style="width: {{ $lebarReal }}%"></div>
                                    <div class="h-full bg-blue-300" style="width: {{ max(0, $lebar - $lebarReal) }}%"></div>
                                </div>
                            </div>
                            <svg class="hidden h-4 w-4 text-slate-400 transition-transform md:block" :class="buka ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                        </button>

                        <div x-show="buka" x-cloak class="space-y-3 border-t border-blue-100 bg-slate-50/70 px-5 py-4">
                            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-slate-600">
                                @if ($pg['nip'])<span>NIP <b class="font-semibold text-slate-800">{{ $pg['nip'] }}</b></span>@endif
                                @if ($pg['unit_kerja'])<span>{{ $pg['unit_kerja'] }}</span>@endif
                                <span>Sudah SP2D <b class="font-semibold text-emerald-700">{{ $rp($pg['realisasi']) }}</b></span>
                                <span class="flex items-center gap-1" aria-label="Perdin per bulan">
                                    @foreach ($pg['bulan'] as $i => $n)
                                        <span title="{{ $bulan[$i] }}: {{ $n }} perdin" class="grid h-5 w-5 place-items-center rounded text-[9px] font-semibold {{ $n ? 'bg-blue-600 text-white' : 'bg-slate-200/70 text-slate-400' }}">{{ $n ?: \Illuminate\Support\Str::substr($bulan[$i], 0, 1) }}</span>
                                    @endforeach
                                </span>
                            </div>
                            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                                <table class="min-w-full text-xs">
                                    <thead class="bg-slate-50 text-[10px] uppercase tracking-wide text-slate-400">
                                        <tr>
                                            <th class="px-3 py-2 text-left font-semibold">Tanggal</th>
                                            <th class="px-3 py-2 text-left font-semibold">Kegiatan</th>
                                            <th class="px-3 py-2 text-left font-semibold">Tujuan</th>
                                            <th class="px-3 py-2 text-right font-semibold">Hari</th>
                                            <th class="px-3 py-2 text-left font-semibold">Memo</th>
                                            <th class="px-3 py-2 text-right font-semibold">Biaya</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($pg['perdin'] as $b)
                                            <tr class="align-top">
                                                <td class="whitespace-nowrap px-3 py-2 text-slate-700">
                                                    {{ $b['mulai']?->translatedFormat('d M') }}@if ($b['selesai'] && !$b['selesai']->isSameDay($b['mulai'])) – {{ $b['selesai']->translatedFormat('d M') }}@endif
                                                </td>
                                                <td class="px-3 py-2">
                                                    <a href="{{ route('agendas.show', $b['agenda_id']) }}" class="font-medium text-slate-800 hover:text-blue-700 hover:underline">{{ $b['uraian'] }}</a>
                                                </td>
                                                <td class="px-3 py-2 text-slate-600">{{ $b['tujuan'] ?: '-' }}</td>
                                                <td class="px-3 py-2 text-right tabular-nums text-slate-700">{{ $b['hari'] }}</td>
                                                <td class="px-3 py-2">
                                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $warnaStatus[$b['status']] ?? 'bg-slate-100 text-slate-600' }}">{{ $labelStatus[$b['status']] ?? $b['status'] }}</span>
                                                    @if ($b['nomor_memo'])<span class="ml-1 text-[11px] text-slate-500">{{ $b['nomor_memo'] }}</span>@endif
                                                </td>
                                                <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-slate-900">{{ $rp($b['biaya']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="bg-slate-50">
                                        <tr>
                                            <td colspan="3" class="px-3 py-2 text-right font-semibold text-slate-600">Total</td>
                                            <td class="px-3 py-2 text-right font-semibold tabular-nums text-slate-900">{{ $pg['hari'] }}</td>
                                            <td></td>
                                            <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-slate-900">{{ $rp($pg['biaya']) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-slate-100 px-5 py-2.5 text-[11px] text-slate-500">
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-emerald-500"></span>Sudah SP2D</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-blue-300"></span>Belum SP2D</span>
                <span>Disposisi dihitung dari akun yang terhubung ke pegawai (User Manajemen). Tahun perdin mengikuti tanggal mulai agenda.</span>
            </p>
        </section>
    @endif
</div>

@once
    <style>
        .pg-grid { display: grid; grid-template-columns: minmax(0, 1fr) repeat(3, auto); gap: .75rem 1rem; align-items: center; }
        .pg-grid > .pg-sel:nth-of-type(5) { grid-column: 1 / -1; }
        .pg-label { display: block; font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: #94a3b8; }
        @media (max-width: 639px) { .pg-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } .pg-grid > div:first-child { grid-column: 1 / -1; } }
        @media (min-width: 768px) {
            .pg-grid { grid-template-columns: minmax(0, 1fr) 5.5rem 5rem 6rem 13rem 1rem; gap: 1.25rem; }
            .pg-grid > .pg-sel:nth-of-type(5) { grid-column: auto; }
            .pg-grid .pg-label { display: none; }
        }
    </style>
@endonce

@if ($daftar->isNotEmpty())
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            var juta = function (v) { return Number(v).toLocaleString('id-ID', { maximumFractionDigits: 0 }); };
            var rpJt = function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt'; };
            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.color = '#64748b';

            new Chart(document.getElementById('chart-perdin-bulan'), {
                data: {
                    labels: @json($bulan),
                    datasets: [
                        { type: 'bar', label: 'Jumlah perjalanan', yAxisID: 'y', order: 2, data: @json($rk['perBulan']['jumlah']), backgroundColor: '#6366f1', borderRadius: 4, maxBarThickness: 32 },
                        { type: 'line', label: 'Biaya', yAxisID: 'y2', order: 1, data: @json($rk['perBulan']['biaya']).map(function (n) { return n / 1e6; }),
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

            var top = @json($dataTop);
            new Chart(document.getElementById('chart-perdin-top'), {
                type: 'bar',
                data: {
                    labels: top.map(function (p) { return p.nama.length > 22 ? p.nama.slice(0, 22) + '…' : p.nama; }),
                    datasets: [
                        { label: 'Sudah SP2D', data: top.map(function (p) { return p.real / 1e6; }), backgroundColor: '#10b981', borderRadius: 4, maxBarThickness: 18 },
                        { label: 'Belum SP2D', data: top.map(function (p) { return p.sisa / 1e6; }), backgroundColor: '#93c5fd', borderRadius: 4, maxBarThickness: 18 }
                    ]
                },
                options: {
                    indexAxis: 'y',
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { stacked: true, beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { callback: juta } },
                        y: { stacked: true, grid: { display: false }, border: { display: false }, ticks: { font: { size: 11 } } }
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 14 } },
                        tooltip: {
                            callbacks: {
                                title: function (c) { return top[c[0].dataIndex].nama; },
                                label: function (c) { return c.dataset.label + '  ' + rpJt(c.parsed.x); },
                                footer: function (c) { var p = top[c[0].dataIndex]; return p.jumlah + ' perjalanan · total ' + rpJt((p.real + p.sisa) / 1e6); }
                            }
                        }
                    }
                }
            });
        })();
    </script>
@endif
