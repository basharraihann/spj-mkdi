{{--
    Tab "Matriks Disposisi" (?tampil=matriks): ringkasan, grafik, dan matriks pegawai x tanggal.
    Data dari JadwalPegawaiController::dataMatriksTab(). Hanya admin, TU Unit, dan Eselon II.
    Disposisi yang diterima Eselon II hanya dihitung kalau ia menandai "Saya ikut".
--}}
<x-app-layout title="Disposisi">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Disposisi</h2>
    </x-slot>

    @php
        $C = \Illuminate\Support\Carbon::class;
        $jumlahFilter = count(array_filter([$f['status'], $f['sifat'], $f['jenis'], $f['q']]));
        $jumlahLanjutan = count(array_filter([$f['status'], $f['sifat'], $f['jenis']]));
        $resetUrl = $jumlahFilter ? route('disposisi.index', ['tampil' => 'matriks', 'dari' => $dari, 'sampai' => $sampai]) : null;
        $paramPegawai = array_filter(['dari' => $dari, 'sampai' => $sampai, 'status' => $f['status'] ?: null, 'sifat' => $f['sifat'] ?: null, 'jenis' => $f['jenis'] ?: null, 'q' => $f['q'] ?: null]);
        $rg = $ringkasan;
        $labelPeriode = $C::parse($dari)->translatedFormat('j M Y') . ' – ' . $C::parse($sampai)->translatedFormat('j M Y');
        $jumlahHari = $hariKolom->count();

        // Pintasan rentang
        $pintasan = [
            ['14 hari ke depan', now()->toDateString(), now()->addDays(13)->toDateString()],
            ['7 hari terakhir', now()->subDays(6)->toDateString(), now()->toDateString()],
            ['Bulan ini', now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()],
            ['Bulan lalu', now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
        ];

        $ikon = [
            'surat' => 'M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75',
            'orang' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
            'cek' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            'api' => 'M15.362 5.214A8.252 8.252 0 0112 21 8.25 8.25 0 016.038 7.048 8.287 8.287 0 009 9.6a8.983 8.983 0 013.361-6.867 8.21 8.21 0 003 2.48z M12 18a3.75 3.75 0 00.495-7.467 5.99 5.99 0 00-1.925 3.546 5.974 5.974 0 01-2.133-1A3.75 3.75 0 0012 18z',
        ];
        $kpi = [
            ['ikon' => $ikon['surat'], 'warna' => 'from-blue-600 to-indigo-600 shadow-blue-600/25', 'label' => 'Disposisi diterima', 'nilai' => number_format($rg['total'], 0, ',', '.'),
                'sub' => $jumlahHari . ' hari · ' . $labelPeriode],
            ['ikon' => $ikon['orang'], 'warna' => 'from-indigo-500 to-violet-600 shadow-indigo-500/25', 'label' => 'Pegawai terlibat', 'nilai' => $rg['aktif'] . ' / ' . $rg['pegawai'],
                'sub' => 'rata-rata ' . number_format($rg['rata'], 1, ',', '.') . ' disposisi / pegawai'],
            ['ikon' => $ikon['cek'], 'warna' => 'from-emerald-500 to-teal-600 shadow-emerald-500/25', 'label' => 'Sudah selesai', 'nilai' => $rg['persenSelesai'] . '%',
                'sub' => $rg['selesai'] . ' dari ' . $rg['total'] . ' disposisi'],
            ['ikon' => $ikon['api'], 'warna' => 'from-amber-400 to-orange-500 shadow-amber-500/25', 'label' => 'Hari terpadat',
                'nilai' => $rg['hariPadat'] ? $C::parse($rg['hariPadat'])->translatedFormat('D, j M') : '–',
                'sub' => $rg['hariPadat'] ? $rg['hariPadatN'] . ' disposisi' : 'belum ada disposisi'],
        ];
    @endphp

    @include('disposisi._gaya')
    @include('disposisi._gaya-kalender')
    @include('disposisi._gaya-jadwal')

    <div class="mx-auto max-w-7xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">

        <x-disposisi.kartu-atas tampil="matriks" :q="$f['q']" placeholder="Cari perihal, nomor, asal, tempat…"
            :lanjut="$jumlahLanjutan > 0" :reset-url="$resetUrl" :boleh-catat="$bolehCatat ?? false">

            <x-slot name="hidden">
                <input type="hidden" name="tampil" value="matriks">
            </x-slot>

            <x-slot name="tambahan">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <x-disposisi.kolom name="dari" label="Dari tanggal" type="date" id="m-dari" :value="$dari" :auto="true" />
                    <x-disposisi.kolom name="sampai" label="Sampai tanggal" type="date" id="m-sampai" :value="$sampai" :min="$dari" :auto="true" />
                </div>
                <div class="kd-seg">
                    @foreach ($pintasan as [$nama, $d1, $d2])
                        <a href="{{ route('disposisi.index', array_merge($paramPegawai, ['tampil' => 'matriks', 'dari' => $d1, 'sampai' => $d2])) }}"
                            class="kd-btn-{{ $dari === $d1 && $sampai === $d2 ? 'primary' : 'soft' }} kd-kecil">{{ $nama }}</a>
                    @endforeach
                </div>
                @if ($dipotong)
                    <p class="text-xs text-amber-700">Rentang maksimal 31 hari, ditampilkan sampai {{ $C::parse($sampai)->translatedFormat('j M Y') }}.</p>
                @endif
            </x-slot>

            {{-- Filter lanjutan --}}
            <x-disposisi.pilih name="status" label="Status" id="m-status">
                <option value="">Semua status</option>
                <option value="perlu" @selected($f['status'] === 'perlu')>Perlu tindakan</option>
                @foreach (\App\Models\Disposisi::STATUS as $k => $v)
                    <option value="{{ $k }}" @selected($f['status'] === $k)>{{ $v }}</option>
                @endforeach
            </x-disposisi.pilih>

            @if ($adaJenis)
                <x-disposisi.pilih name="jenis" label="Jenis dokumen" id="m-jenis">
                    <option value="">Semua jenis</option>
                    @foreach ($jenisList as $k => $v)
                        <option value="{{ $k }}" @selected($f['jenis'] === $k)>{{ $v }}</option>
                    @endforeach
                </x-disposisi.pilih>
            @endif

            <x-disposisi.pilih name="sifat" label="Sifat surat" id="m-sifat">
                <option value="">Semua sifat</option>
                @foreach (\App\Models\DisposisiSurat::SIFAT as $k => $v)
                    <option value="{{ $k }}" @selected($f['sifat'] === $k)>{{ $v }}</option>
                @endforeach
            </x-disposisi.pilih>

            <x-slot name="bawah">
                {{-- Tampilan disamakan dengan tab Rekap Perdin Pegawai (menu Kinerja); isi data tidak berubah. --}}
                <div class="mx-wrap space-y-5 p-3 sm:p-4">

                    {{-- Ringkasan: empat sel menyatu dalam satu kartu --}}
                    <section class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 shadow-sm lg:grid-cols-4">
                        @foreach ($kpi as $k)
                            <div class="min-w-0 bg-white px-4 py-4 sm:px-5">
                                <p class="flex items-center gap-2 truncate text-xs font-medium text-slate-500">
                                    <svg class="h-4 w-4 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $k['ikon'] }}"/></svg>{{ $k['label'] }}
                                </p>
                                <p class="mt-2 truncate text-xl font-semibold tabular-nums tracking-tight text-slate-900" title="{{ $k['nilai'] }}">{{ $k['nilai'] }}</p>
                                <p class="mt-1 truncate text-[11px] text-slate-500" title="{{ $k['sub'] }}">{{ $k['sub'] }}</p>
                            </div>
                        @endforeach
                    </section>

                    @if ($rg['total'])
                        {{-- Grafik --}}
                        <section class="grid grid-cols-1 gap-5 lg:grid-cols-5">
                            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-3">
                                <header class="px-5 pt-4">
                                    <h3 class="mx-judul">Disposisi per hari</h3>
                                    <p class="mt-0.5 text-xs text-slate-500">Jumlah disposisi diterima pada tiap tanggal kegiatan · {{ $labelPeriode }}.</p>
                                </header>
                                <div class="relative h-72 px-4 pt-4 pb-3"><canvas id="chart-mx-hari" role="img" aria-label="Grafik disposisi per hari"></canvas></div>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                                <header class="px-5 pt-4">
                                    <h3 class="mx-judul">Status disposisi</h3>
                                    <p class="mt-0.5 text-xs text-slate-500">Posisi tindak lanjut saat ini.</p>
                                </header>
                                <div class="relative h-72 px-4 pt-4 pb-3"><canvas id="chart-mx-status" role="img" aria-label="Grafik status disposisi"></canvas></div>
                            </div>
                            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-5">
                                <header class="px-5 pt-4">
                                    <h3 class="mx-judul">Beban disposisi per pegawai</h3>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ count($grafik['orang']) }} pegawai dengan disposisi terbanyak pada periode ini.</p>
                                </header>
                                <div class="relative px-4 pt-4 pb-2" style="height: {{ max(180, count($grafik['orang']) * 30 + 50) }}px"><canvas id="chart-mx-orang" role="img" aria-label="Grafik disposisi per pegawai"></canvas></div>
                                <p class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 px-4 pb-3.5 pt-1 text-[11px] text-slate-600">
                                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Selesai</span>
                                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-500"></span>Belum selesai</span>
                                </p>
                            </div>
                        </section>
                    @endif

                    {{-- Matriks --}}
                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                            <div>
                                <h3 class="mx-judul text-base">Matriks pegawai × tanggal</h3>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $labelPeriode }} · klik nama buat buka aktivitasnya di Jadwal Pegawai.</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-50 px-2.5 py-1 text-xs text-slate-600 ring-1 ring-inset ring-slate-200">
                                <b class="font-semibold tabular-nums text-slate-800">{{ $baris->count() }}</b> pegawai · <b class="font-semibold tabular-nums text-slate-800">{{ $jumlahHari }}</b> hari
                            </span>
                        </header>
                        <div class="mx-scroll">
                            <table class="mx-tabel">
                                <thead>
                                    <tr>
                                        <th class="mx-nm">Pegawai</th>
                                        @foreach ($hariKolom as $h)
                                            <th @class(['mx-libur' => $h->isWeekend(), 'mx-kini' => $h->toDateString() === $hariIni])>
                                                <span class="block">{{ $h->translatedFormat('D') }}</span>
                                                <span class="block text-[11px] font-semibold normal-case tracking-normal tabular-nums">{{ $h->format('d/m') }}</span>
                                            </th>
                                        @endforeach
                                        <th class="mx-jml" title="Jumlah disposisi diterima pada periode yang tampil">Periode</th>
                                        <th class="mx-jml" title="Seluruh disposisi yang pernah diterima">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($baris as $p)
                                        @php $jmlPeriode = collect($sel[$p->id] ?? [])->sum(); @endphp
                                        <tr>
                                            <td class="mx-nm">
                                                <div class="flex min-w-0 items-center gap-3">
                                                    <x-avatar :user="$p" class="h-8 w-8 text-[10px] ring-1 ring-slate-200" />
                                                    <div class="min-w-0">
                                                        <a href="{{ route('disposisi.index', ['tampil' => 'jadwal', 'pegawai' => $p->id] + $paramPegawai) }}"
                                                            class="block truncate text-sm font-semibold text-slate-900 hover:text-blue-700 hover:underline" title="{{ $p->name }}">{{ $p->name }}</a>
                                                        <p class="mt-0.5 truncate text-[11px] text-slate-500">
                                                            {{ $p->unit?->kode ?? $p->unit?->nama }}@if ($p->role === \App\Models\User::ROLE_ESELON2) · dihitung bila "ikut"@endif
                                                        </p>
                                                    </div>
                                                </div>
                                            </td>
                                            @foreach ($hariKolom as $h)
                                                @php $c = $sel[$p->id][$h->toDateString()] ?? 0; @endphp
                                                <td @class(['mx-libur' => $h->isWeekend(), 'mx-kini' => $h->toDateString() === $hariIni])>
                                                    @if ($c)
                                                        <span class="mx-sel {{ $c >= 3 ? 'mx-sel-padat' : 'mx-sel-isi' }}">{{ $c }}</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="mx-jml"><b class="{{ $jmlPeriode ? 'text-slate-900' : 'text-slate-300' }}">{{ $jmlPeriode }}</b></td>
                                            <td class="mx-jml"><b>{{ $diterima[$p->id] ?? 0 }}</b></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-slate-100 px-5 py-2.5 text-[11px] text-slate-500">
                            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>1–2 disposisi diterima</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-500"></span>3+ disposisi diterima (padat)</span>
                            <span>Angka di sel = jumlah disposisi yang diterima pegawai pada tanggal itu. Eselon II hanya dihitung kalau menandai "Saya ikut" saat mendisposisikan.</span>
                        </p>
                    </section>
                    @if ($terpotong)
                        <p class="text-xs text-slate-500">Hanya {{ $baris->count() }} pegawai pertama yang ditampilkan.</p>
                    @endif
                </div>

                <style>
                    .mx-judul { display: flex; align-items: center; gap: .5rem; font-size: .875rem; font-weight: 600; color: #0f172a; }
                    .mx-judul.text-base { font-size: 1rem; }
                    .mx-judul::before { content: ''; width: 4px; height: 1rem; flex: none; border-radius: 9999px; background: #f97316; }
                    .mx-scroll { overflow-x: auto; }
                    .mx-tabel { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .8125rem; }
                    .mx-tabel thead th { position: sticky; top: 0; z-index: 1; background: #f8fafc; color: #94a3b8; font-size: 10px; font-weight: 600;
                        text-transform: uppercase; letter-spacing: .05em; padding: .55rem .4rem; text-align: center; white-space: nowrap; border-bottom: 1px solid #e2e8f0; }
                    .mx-tabel thead th span:last-child { color: #64748b; }
                    .mx-tabel td { padding: .5rem .4rem; text-align: center; border-bottom: 1px solid #f1f5f9; min-width: 2.6rem; }
                    .mx-tabel tbody tr { transition: background-color .15s; }
                    .mx-tabel tbody tr:hover td { background: #f8fafc; }
                    .mx-tabel tbody tr:last-child td { border-bottom: 0; }
                    .mx-tabel .mx-nm { position: sticky; left: 0; z-index: 2; background: #fff; text-align: left; min-width: 15rem; max-width: 18rem; padding-left: 1.25rem; padding-right: .75rem; box-shadow: inset -1px 0 0 #e2e8f0; }
                    .mx-tabel thead .mx-nm { z-index: 3; background: #f8fafc; }
                    .mx-tabel tbody tr:hover .mx-nm { background: #f8fafc; }
                    .mx-tabel .mx-libur { background: #fafafa; }
                    .mx-tabel thead .mx-libur { background: #f1f5f9; }
                    .mx-tabel thead .mx-kini, .mx-tabel thead .mx-kini span:last-child { color: #2563eb; }
                    .mx-tabel td.mx-kini { background: rgba(239, 246, 255, .6); }
                    .mx-tabel .mx-jml { text-align: right; padding-right: 1.25rem; font-variant-numeric: tabular-nums; color: #0f172a; min-width: 4.5rem; }
                    .mx-tabel thead .mx-jml { text-align: right; }
                    .mx-tabel td.mx-jml b { font-weight: 600; }
                    .mx-sel { display: inline-grid; place-items: center; min-width: 1.75rem; height: 1.6rem; padding: 0 .35rem; border-radius: .5rem;
                        font-size: .75rem; font-weight: 600; font-variant-numeric: tabular-nums; }
                    .mx-sel-isi { background: #ecfdf5; color: #047857; box-shadow: inset 0 0 0 1px #a7f3d0; }
                    .mx-sel-padat { background: #fffbeb; color: #b45309; box-shadow: inset 0 0 0 1px #fde68a; }
                </style>
            </x-slot>
        </x-disposisi.kartu-atas>
    </div>

    @if ($rg['total'])
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            (function () {
                var g = @json($grafik);
                Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
                Chart.defaults.color = '#64748b';
                var legenda = { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 14 } };

                new Chart(document.getElementById('chart-mx-hari'), {
                    type: 'bar',
                    data: { labels: g.hari.label, datasets: [{ label: 'Disposisi', data: g.hari.nilai, backgroundColor: '#3b82f6', hoverBackgroundColor: '#2563eb', borderRadius: 6, maxBarThickness: 28 }] },
                    options: {
                        maintainAspectRatio: false,
                        scales: {
                            x: { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkip: true } },
                            y: { beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { precision: 0 } }
                        },
                        plugins: { legend: { display: false } }
                    }
                });

                var warnaStatus = { baru: '#3b82f6', dibaca: '#0ea5e9', diteruskan: '#6366f1', selesai: '#10b981' };
                var st = g.status.filter(function (s) { return s.n > 0; });
                new Chart(document.getElementById('chart-mx-status'), {
                    type: 'doughnut',
                    data: {
                        labels: st.map(function (s) { return s.label; }),
                        datasets: [{ data: st.map(function (s) { return s.n; }), backgroundColor: st.map(function (s) { return warnaStatus[s.kunci] || '#94a3b8'; }), borderWidth: 2, borderColor: '#fff' }]
                    },
                    options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: legenda } }
                });

                new Chart(document.getElementById('chart-mx-orang'), {
                    type: 'bar',
                    data: {
                        labels: g.orang.map(function (p) { return p.nama.length > 28 ? p.nama.slice(0, 28) + '…' : p.nama; }),
                        datasets: [
                            { label: 'Selesai', data: g.orang.map(function (p) { return p.selesai; }), backgroundColor: '#10b981', borderRadius: 4, maxBarThickness: 18 },
                            { label: 'Belum selesai', data: g.orang.map(function (p) { return p.belum; }), backgroundColor: '#f59e0b', borderRadius: 4, maxBarThickness: 18 }
                        ]
                    },
                    options: {
                        indexAxis: 'y',
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { stacked: true, beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { precision: 0 } },
                            y: { stacked: true, grid: { display: false }, border: { display: false } }
                        },
                        plugins: {
                            legend: { display: false }, // legenda berupa titik di bawah grafik (seperti Rekap Perdin)
                            tooltip: { callbacks: { title: function (c) { return g.orang[c[0].dataIndex].nama; }, footer: function (c) { return 'Total ' + g.orang[c[0].dataIndex].total; } } }
                        }
                    }
                });
            })();
        </script>
    @endif

    @include('disposisi._popup', ['dari' => 'jadwal'])
</x-app-layout>
