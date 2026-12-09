@php
    $rp = fn($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    // Versi ringkas agar muat di kartu sempit: 1.250.000 -> Rp 1,25 jt
    $rpRingkas = function ($n) {
        $n = (int) $n;
        $neg = $n < 0 ? '-' : '';
        $n = abs($n);
        foreach ([[1000000000000, 'T'], [1000000000, 'M'], [1000000, 'jt']] as [$batas, $satuan]) {
            if ($n >= $batas) {
                return $neg . 'Rp ' . rtrim(rtrim(number_format($n / $batas, 2, ',', '.'), '0'), ',') . ' ' . $satuan;
            }
        }
        return $neg . 'Rp ' . number_format($n, 0, ',', '.');
    };

    $per = $data['per'];
    $ringkasanBaris = fn(string $kunci) => $per[$kunci] ?? ['jumlah' => 0, 'realisasi' => 0, 'proses' => 0, 'baris' => collect()];
    $totalAng = fn($r) => (int) ($r['realisasi'] ?? 0) + (int) ($r['proses'] ?? 0);
    $belum = $ringkasanBaris('belum');

    $paguTotal = (int) collect($anggaranUnit ?? [])->sum('pagu');
    $realUnitTotal = (int) collect($anggaranUnit ?? [])->sum('realisasi');
    $totalSemua = (int) $data['total_realisasi'] + (int) $data['total_proses'];
    $pctReal = $totalSemua > 0 ? (int) round($data['total_realisasi'] / $totalSemua * 100) : 0;
    $pctPagu = $paguTotal > 0 ? round($realUnitTotal / $paguTotal * 100, 1) : null;

    // Baris IKU + folder luar (Non-IKU, Belum bertag), dipakai tabel dan chart
    $luar = [
        'non' => ['kode' => 'Non', 'judul' => 'Kegiatan di luar IKU', 'peringatan' => false],
        'belum' => ['kode' => '!', 'judul' => 'Belum bertag IKU (perlu dilengkapi)', 'peringatan' => true],
    ];
    $rLuar = collect($luar)->map(fn($m, $k) => $perLuar[$k] ?? ['jumlah' => 0, 'realisasi' => 0, 'proses' => 0, 'baris' => collect()]);

    $semuaIku = $sasaran->flatMap(fn($s) => $s->iku);
    $totalPerIku = $semuaIku->map(fn($i) => $totalAng($ringkasanBaris((string) $i->id)));
    $grandTotal = (int) $totalPerIku->sum() + (int) $rLuar->sum(fn($r) => $totalAng($r));
    $maksAnggaran = max(1, (int) $totalPerIku->max(), (int) $rLuar->map(fn($r) => $totalAng($r))->max());

    $totalKeg = $kegPerIku->flatten(1)->count();
    $kegBerIku = $semuaIku->sum(fn($i) => $kegPerIku->get((string) $i->id, collect())->count());
    $ikuAktif = $semuaIku->filter(fn($i) => $kegPerIku->get((string) $i->id, collect())->isNotEmpty() || $totalAng($ringkasanBaris((string) $i->id)) > 0)->count();

    // Teks pencarian satu IKU: nama, target, dan perihal kegiatannya
    $teksCari = fn(string $judul, $kegiatan, string $tambahan = '') => mb_strtolower(
        $judul . ' ' . $tambahan . ' ' . $kegiatan->pluck('perihal')->implode(' ')
    );

    // Serapan per bulan
    $serapan = $serapanBulan ?? ['bulan' => [], 'unit' => [], 'realisasi' => array_fill(0, 12, 0), 'proses' => array_fill(0, 12, 0), 'jumlah' => array_fill(0, 12, 0)];
    $bulanReal = $serapan['realisasi'];
    $bulanProses = $serapan['proses'];
    $bulanTotal = array_map(fn($a, $b) => $a + $b, $bulanReal, $bulanProses);
    $maksBulan = max(1, max($bulanTotal));
    $bulanIni = now()->year === $tahun ? now()->month : ($tahun < now()->year ? 12 : 0);
    $bulanBerjalan = max(1, $bulanIni);
    $totalRealTahun = array_sum($bulanReal);
    $rataBulan = $bulanIni > 0 ? (int) round($totalRealTahun / $bulanBerjalan) : 0;
    $idxPuncak = $totalRealTahun > 0 ? array_search(max($bulanReal), $bulanReal) : null;
    $namaBulanPanjang = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $bulanSingkat = $serapan['bulan'] ?: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $realBulanIni = $bulanIni > 0 ? $bulanReal[$bulanIni - 1] : 0;
    $realBulanLalu = $bulanIni > 1 ? $bulanReal[$bulanIni - 2] : 0;
    $delta = $realBulanLalu > 0 ? round(($realBulanIni - $realBulanLalu) / $realBulanLalu * 100) : null;

    // Data chart anggaran per IKU (diurutkan terbesar)
    $chartIku = $semuaIku->map(fn($i) => [
        'label' => 'IKU ' . $i->nomor,
        'nama' => $i->nama,
        'real' => (int) $ringkasanBaris((string) $i->id)['realisasi'],
        'proses' => (int) $ringkasanBaris((string) $i->id)['proses'],
    ])->merge(collect($luar)->map(fn($m, $k) => [
        'label' => $k === 'non' ? 'Non-IKU' : 'Belum bertag',
        'nama' => $m['judul'],
        'real' => (int) $rLuar[$k]['realisasi'],
        'proses' => (int) $rLuar[$k]['proses'],
    ])->values())
        ->filter(fn($x) => $x['real'] + $x['proses'] > 0)
        ->sortByDesc(fn($x) => $x['real'] + $x['proses'])
        ->values();

    $ikon = [
        'pagu' => 'M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z',
        'real' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'proses' => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'keg' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
    ];
@endphp

@once
    <style>
        /* Tabel IKU: kolom IKU | Kegiatan | Anggaran | Komposisi | panah */
        .iku-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: .75rem; }
        .iku-sel { display: flex; flex-direction: column; }
        .iku-label { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: #94a3b8; margin-bottom: .25rem; }
        @media (min-width: 640px) {
            .iku-grid { grid-template-columns: minmax(0, 1fr) 6rem 9rem; }
            .iku-grid > .iku-sel:nth-of-type(4) { grid-column: 1 / -1; }
        }
        @media (min-width: 768px) {
            .iku-grid { grid-template-columns: minmax(0, 1fr) 6rem 9rem 12rem 1rem; align-items: center; gap: 1.25rem; }
            .iku-grid > .iku-sel:nth-of-type(4) { grid-column: auto; }
            .iku-sel .iku-label { display: none; }
        }
    </style>
@endonce

<div class="space-y-5">
    {{-- ============ KPI utama ============ --}}
    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['ikon' => $ikon['pagu'], 'warna' => 'bg-slate-900 text-white', 'label' => 'Pagu ' . ($batasiUnit ? 'unit Anda' : 'seluruh unit'),
                'nilai' => $paguTotal ? $rpRingkas($paguTotal) : '–', 'judul' => $rp($paguTotal),
                'sub' => $paguTotal ? 'Sisa ' . $rpRingkas($paguTotal - $realUnitTotal) : 'Belum ada data pagu',
                'bar' => $pctPagu, 'barWarna' => 'bg-slate-900'],
            ['ikon' => $ikon['real'], 'warna' => 'bg-emerald-50 text-emerald-600', 'label' => 'Realisasi (SP2D)',
                'nilai' => $rpRingkas($data['total_realisasi']), 'judul' => $rp($data['total_realisasi']),
                'sub' => $pctPagu !== null ? str_replace('.', ',', $pctPagu) . '% dari pagu (SAKTI)' : $pctReal . '% dari total memo',
                'bar' => $pctReal, 'barWarna' => 'bg-emerald-500'],
            ['ikon' => $ikon['proses'], 'warna' => 'bg-amber-50 text-amber-600', 'label' => 'Dalam proses',
                'nilai' => $rpRingkas($data['total_proses']), 'judul' => $rp($data['total_proses']),
                'sub' => 'Outstanding + SAKTI', 'bar' => $totalSemua ? 100 - $pctReal : 0, 'barWarna' => 'bg-amber-400'],
            ['ikon' => $ikon['keg'], 'warna' => 'bg-blue-50 text-blue-600', 'label' => 'Kegiatan ' . $tahun,
                'nilai' => $totalKeg . ' kegiatan', 'judul' => $totalKeg . ' kegiatan',
                'sub' => $ikuAktif . ' dari ' . $semuaIku->count() . ' IKU sudah berjalan', 'bar' => $semuaIku->count() ? round($ikuAktif / $semuaIku->count() * 100) : 0, 'barWarna' => 'bg-blue-600'],
        ] as $k)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg {{ $k['warna'] }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $k['ikon'] }}"/></svg>
                    </span>
                    <p class="min-w-0 truncate text-xs font-medium text-slate-500">{{ $k['label'] }}</p>
                </div>
                <p class="mt-3 truncate text-xl font-semibold tabular-nums tracking-tight text-slate-900 sm:text-2xl" title="{{ $k['judul'] }}">{{ $k['nilai'] }}</p>
                @if ($k['bar'] !== null)
                    <div class="mt-2.5 h-1 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full {{ $k['barWarna'] }}" style="width: {{ min(100, $k['bar']) }}%"></div>
                    </div>
                @endif
                <p class="mt-2 truncate text-[11px] text-slate-500">{{ $k['sub'] }}</p>
            </div>
        @endforeach
    </section>

    @if (!$batasiUnit && $belum['jumlah'])
        <a href="#iku-luar" class="flex items-center gap-2.5 rounded-xl border border-red-100 bg-red-50 px-4 py-2.5 text-sm text-red-700 transition hover:bg-red-100/70">
            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
            <span class="flex-1"><b class="font-semibold">{{ $belum['jumlah'] }} memo</b> belum bertag IKU sehingga belum masuk hitungan per IKU.</span>
            <span class="text-xs font-semibold">Lihat &rarr;</span>
        </a>
    @endif

    {{-- ============ Serapan per bulan (kartu) ============ --}}
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <header class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3 border-b border-slate-100 px-5 py-4">
            <div>
                <h3 class="text-sm font-semibold text-slate-900">Serapan per bulan {{ $tahun }}</h3>
                <p class="mt-0.5 text-xs text-slate-500">Realisasi SP2D per bulan, ditambah yang masih dalam proses.</p>
            </div>
            <dl class="flex flex-wrap gap-x-6 gap-y-2 text-right">
                <div>
                    <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Rata-rata / bulan</dt>
                    <dd class="text-sm font-semibold tabular-nums text-slate-900" title="{{ $rp($rataBulan) }}">{{ $rpRingkas($rataBulan) }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Bulan tertinggi</dt>
                    <dd class="text-sm font-semibold text-slate-900">{{ $idxPuncak !== null ? $namaBulanPanjang[$idxPuncak] : '–' }}</dd>
                </div>
                @if ($bulanIni > 0 && now()->year === $tahun)
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $namaBulanPanjang[$bulanIni - 1] }} vs bulan lalu</dt>
                        <dd class="text-sm font-semibold tabular-nums {{ $delta === null ? 'text-slate-400' : ($delta >= 0 ? 'text-emerald-600' : 'text-red-600') }}">
                            @if ($delta === null) – @else {{ $delta >= 0 ? '▲' : '▼' }} {{ abs($delta) }}% @endif
                        </dd>
                    </div>
                @endif
            </dl>
        </header>
        <div class="grid grid-cols-3 gap-px bg-slate-100 sm:grid-cols-4 lg:grid-cols-6 xl:grid-cols-12">
            @foreach ($bulanSingkat as $idx => $nm)
                @php
                    $nReal = $bulanReal[$idx] ?? 0;
                    $nProses = $bulanProses[$idx] ?? 0;
                    $nTotal = $nReal + $nProses;
                    $akanDatang = $bulanIni > 0 && $idx + 1 > $bulanIni;
                    $sekarang = $idx + 1 === $bulanIni && now()->year === $tahun;
                    $tinggiReal = round($nReal / $maksBulan * 100);
                    $tinggiProses = round($nProses / $maksBulan * 100);
                @endphp
                <div class="relative flex flex-col bg-white px-3 pb-3 pt-2.5 {{ $akanDatang ? 'opacity-50' : '' }} {{ $sekarang ? 'ring-2 ring-inset ring-blue-500' : '' }}"
                    title="{{ $namaBulanPanjang[$idx] }}: realisasi {{ $rp($nReal) }}, proses {{ $rp($nProses) }}, {{ $serapan['jumlah'][$idx] ?? 0 }} memo">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wide {{ $sekarang ? 'text-blue-600' : 'text-slate-500' }}">{{ $nm }}</span>
                        @if (($serapan['jumlah'][$idx] ?? 0) > 0)
                            <span class="text-[10px] tabular-nums text-slate-400">{{ $serapan['jumlah'][$idx] }}</span>
                        @endif
                    </div>
                    <div class="mt-2 flex h-12 items-end gap-0.5" aria-hidden="true">
                        <div class="w-full rounded-sm bg-emerald-500/90" style="height: {{ max($nReal ? 4 : 0, $tinggiReal) }}%"></div>
                        <div class="w-1.5 shrink-0 rounded-sm bg-amber-400" style="height: {{ max($nProses ? 4 : 0, $tinggiProses) }}%"></div>
                    </div>
                    <p class="mt-2 truncate text-[13px] font-semibold tabular-nums {{ $nReal ? 'text-slate-900' : 'text-slate-300' }}">{{ $nReal ? $rpRingkas($nReal) : 'Rp 0' }}</p>
                    <p class="truncate text-[10px] tabular-nums {{ $nProses ? 'text-amber-600' : 'text-transparent' }}">+{{ $rpRingkas($nProses) }} proses</p>
                </div>
            @endforeach
        </div>
        <p class="flex flex-wrap items-center gap-x-4 gap-y-1 px-5 py-2.5 text-[11px] text-slate-500">
            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-emerald-500"></span>Realisasi (SP2D)</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-amber-400"></span>Dalam proses</span>
            <span>Angka kecil di pojok = jumlah memo. Kegiatan lintas bulan dihitung di bulan mulai.</span>
        </p>
    </section>

    {{-- ============ Dua chart ============ --}}
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-3">
            <header class="px-5 pt-4">
                <h3 class="text-sm font-semibold text-slate-900">Tren serapan {{ $tahun }}</h3>
                <p class="mt-0.5 text-xs text-slate-500">Batang: realisasi per bulan{{ count($serapan['unit']) > 1 ? ' per unit' : '' }} (Rp juta). Garis: kumulatif.</p>
            </header>
            <div class="relative h-80 p-4">
                @if ($totalRealTahun > 0)
                    <canvas id="chart-serapan" aria-label="Grafik tren serapan per bulan" role="img"></canvas>
                @else
                    <div class="grid h-full place-items-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-400">Belum ada realisasi SP2D pada {{ $tahun }}.</div>
                @endif
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
            <header class="px-5 pt-4">
                <h3 class="text-sm font-semibold text-slate-900">Anggaran per IKU</h3>
                <p class="mt-0.5 text-xs text-slate-500">Realisasi dan dalam proses, diurutkan dari yang terbesar (Rp juta).</p>
            </header>
            <div class="relative p-4" style="height: {{ max(20, min(40, $chartIku->count() * 2.25 + 4)) }}rem">
                @if ($chartIku->isNotEmpty())
                    <canvas id="chart-iku" aria-label="Grafik anggaran per IKU" role="img"></canvas>
                @else
                    <div class="grid h-full place-items-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-400">Belum ada memo bertag IKU.</div>
                @endif
            </div>
        </div>
    </section>

    {{-- ============ Tabel IKU: kegiatan dan anggaran langsung terlihat ============ --}}
    @if ($sasaran->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-600">
            {{ $batasiUnit ? 'Belum ada IKU untuk unit Anda' : 'Belum ada master IKU' }} pada tahun {{ $tahun }}.
        </div>
    @endif

    <section x-data="{ q: '', cocok(t) { const k = this.q.trim().toLowerCase(); return !k || t.includes(k); }, cocokSalah(ts) { return ts.some((t) => this.cocok(t)); } }" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-semibold text-slate-900">Kinerja per IKU</h3>
                <p class="mt-0.5 text-xs text-slate-500">{{ $sasaran->count() }} sasaran · {{ $semuaIku->count() }} IKU · {{ $kegBerIku }} kegiatan bertag IKU. Klik baris untuk melihat kegiatan dan memonya.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <label class="relative">
                    <span class="sr-only">Cari IKU atau kegiatan</span>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input type="search" x-model="q" placeholder="Cari IKU atau kegiatan…"
                        class="w-64 rounded-xl border border-slate-200 py-2 pl-9 pr-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100">
                </label>
                <button type="button" @click="$dispatch('iku-buka')" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50">Buka semua</button>
                <button type="button" @click="$dispatch('iku-tutup')" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50">Tutup semua</button>
            </div>
        </div>

        @foreach ($sasaran as $s)
            @php
                $rowsS = $s->iku->map(function ($i) use ($ringkasanBaris, $kegPerIku, $teksCari) {
                    $keg = $kegPerIku->get((string) $i->id, collect());
                    return ['i' => $i, 'r' => $ringkasanBaris((string) $i->id), 'keg' => $keg, 'teks' => $teksCari('IKU ' . $i->nomor . ' ' . $i->nama, $keg, (string) $i->target)];
                });
                $angS = $rowsS->sum(fn($x) => $totalAng($x['r']));
                $realS = $rowsS->sum(fn($x) => (int) $x['r']['realisasi']);
                $kegS = $rowsS->sum(fn($x) => $x['keg']->count());
                $porsiS = $grandTotal > 0 ? round($angS / $grandTotal * 100) : 0;
                $teksS = $rowsS->pluck('teks')->map(fn($t) => $t . ' ' . mb_strtolower($s->kode . ' ' . $s->nama))->all();
            @endphp
            <div x-show="cocokSalah(@js($teksS))" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <header class="flex flex-wrap items-center gap-x-5 gap-y-3 border-b border-slate-200 bg-gradient-to-r from-slate-50 to-white px-4 py-3.5 sm:px-5">
                    <div class="flex min-w-0 flex-1 items-start gap-3">
                        <span class="mt-0.5 shrink-0 rounded-md bg-slate-900 px-2 py-0.5 text-xs font-bold text-white">{{ $s->kode }}</span>
                        <h4 class="min-w-0 text-sm font-semibold leading-snug text-slate-900" style="flex-basis: 16rem">{{ $s->nama }}</h4>
                    </div>
                    <dl class="flex shrink-0 items-center gap-5 text-right">
                        <div>
                            <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">IKU</dt>
                            <dd class="text-sm font-semibold tabular-nums text-slate-900">{{ $s->iku->count() }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Kegiatan</dt>
                            <dd class="text-sm font-semibold tabular-nums text-slate-900">{{ $kegS }}</dd>
                        </div>
                        <div class="min-w-[8rem]">
                            <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Anggaran · {{ $porsiS }}%</dt>
                            <dd class="text-sm font-semibold tabular-nums text-slate-900" title="{{ $rp($angS) }} (realisasi {{ $rp($realS) }})">{{ $rpRingkas($angS) }}</dd>
                        </div>
                    </dl>
                </header>

                <div class="hidden border-b border-slate-100 px-5 py-2 text-[10px] font-semibold uppercase tracking-wide text-slate-400 md:grid" style="grid-template-columns: minmax(0, 1fr) 6rem 9rem 12rem 1rem; gap: 1.25rem">
                    <span>Indikator kinerja utama</span><span>Kegiatan</span><span>Anggaran</span><span>Realisasi vs proses</span><span></span>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($rowsS as $x)
                        @include('kinerja._iku-row', [
                            'kode' => $x['i']->nomor,
                            'judul' => $x['i']->nama,
                            'target' => $x['i']->target ?: null,
                            'r' => $x['r'],
                            'kegiatan' => $x['keg'],
                            'teks' => $x['teks'],
                            'peringatan' => false,
                        ])
                    @empty
                        <p class="px-5 py-4 text-xs text-slate-400">Belum ada IKU pada sasaran ini.</p>
                    @endforelse
                </div>
            </div>
        @endforeach

        {{-- Di luar IKU --}}
        @php
            $rowsLuar = collect($luar)->map(function ($m, $k) use ($rLuar, $kegPerIku, $teksCari) {
                $keg = $kegPerIku->get($k, collect());
                return $m + ['kunci' => $k, 'r' => $rLuar[$k], 'keg' => $keg, 'teks' => $teksCari($m['judul'] . ' non-iku belum bertag', $keg)];
            })->filter(fn($x) => $x['kunci'] === 'non' || $x['keg']->isNotEmpty() || $x['r']['jumlah'] > 0);
        @endphp
        @if ($rowsLuar->isNotEmpty())
            <div id="iku-luar" x-show="cocokSalah(@js($rowsLuar->pluck('teks')->values()->all()))" class="overflow-hidden rounded-2xl border border-dashed border-slate-300 bg-white">
                <header class="flex items-center gap-3 border-b border-slate-200 bg-slate-50/70 px-4 py-3 sm:px-5">
                    <span class="rounded-md bg-slate-200 px-2 py-0.5 text-xs font-bold text-slate-700">Di luar IKU</span>
                    <p class="text-xs text-slate-500">Kegiatan dan memo yang tidak terhubung, atau belum ditentukan IKU-nya.</p>
                </header>
                <div class="divide-y divide-slate-100">
                    @foreach ($rowsLuar as $x)
                        @include('kinerja._iku-row', [
                            'kode' => $x['kode'],
                            'judul' => $x['judul'],
                            'target' => null,
                            'r' => $x['r'],
                            'kegiatan' => $x['keg'],
                            'teks' => $x['teks'],
                            'peringatan' => $x['peringatan'],
                        ])
                    @endforeach
                </div>
            </div>
        @endif

        @php
            $semuaTeks = $sasaran->flatMap(fn($s) => $s->iku->map(fn($i) => $teksCari('IKU ' . $i->nomor . ' ' . $i->nama . ' ' . $s->kode . ' ' . $s->nama, $kegPerIku->get((string) $i->id, collect()), (string) $i->target)))
                ->merge($rowsLuar->pluck('teks'))->values()->all();
        @endphp
        <p x-show="q.trim() !== '' && !cocokSalah(@js($semuaTeks))" x-cloak
            class="rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-sm text-slate-500">Tidak ada IKU atau kegiatan yang cocok.</p>
    </section>

    {{-- ============ Anggaran per unit ============ --}}
    @if (!empty($anggaranUnit))
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="px-5 pt-4">
                <h3 class="text-sm font-semibold text-slate-900">Pagu dan realisasi {{ $batasiUnit ? 'unit Anda' : 'per unit' }} (SAKTI)</h3>
                <p class="mt-0.5 text-xs text-slate-500">Persentase = realisasi dibanding pagu.</p>
            </header>
            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($anggaranUnit as $u)
                    @php $p = $u['pagu'] > 0 ? min(100, (int) round($u['realisasi'] / $u['pagu'] * 100)) : 0; @endphp
                    <div class="rounded-xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="truncate text-sm font-semibold text-slate-900" title="{{ $u['unit'] }}">{{ $u['unit'] }}</p>
                            <span class="shrink-0 rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-700">{{ $p }}%</span>
                        </div>
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-blue-600" style="width: {{ $p }}%"></div>
                        </div>
                        <dl class="mt-3 grid grid-cols-3 gap-2 text-xs">
                            <div class="min-w-0">
                                <dt class="text-slate-500">Pagu</dt>
                                <dd class="mt-0.5 truncate font-semibold tabular-nums text-slate-800" title="{{ $rp($u['pagu']) }}">{{ $rpRingkas($u['pagu']) }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-slate-500">Realisasi</dt>
                                <dd class="mt-0.5 truncate font-semibold tabular-nums text-slate-800" title="{{ $rp($u['realisasi']) }}">{{ $rpRingkas($u['realisasi']) }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-slate-500">Sisa</dt>
                                <dd class="mt-0.5 truncate font-semibold tabular-nums text-slate-800" title="{{ $rp($u['pagu'] - $u['realisasi']) }}">{{ $rpRingkas($u['pagu'] - $u['realisasi']) }}</dd>
                            </div>
                        </dl>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============ Rekonsiliasi SAKTI ============ --}}
    @if ($sakti)
        @php $pctTerlacak = $sakti['realisasi'] > 0 ? (int) round($data['total_realisasi'] / $sakti['realisasi'] * 100) : 0; @endphp
        <section class="rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                <h3 class="text-sm font-semibold text-slate-900">Realisasi SAKTI per {{ $sakti['per_tanggal']->translatedFormat('d M Y') }}</h3>
                <p class="text-sm font-semibold tabular-nums text-slate-900">{{ $rp($sakti['realisasi']) }}</p>
            </div>
            @if ($sakti['realisasi'] > 0)
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="{{ $pctTerlacak }} persen terlacak ke aplikasi ini">
                    <div class="h-full rounded-full bg-blue-600" style="width: {{ min(100, $pctTerlacak) }}%"></div>
                </div>
            @endif
            <p class="mt-3 text-sm leading-relaxed text-slate-600">
                Yang terlacak ke kegiatan di aplikasi ini (SP2D):
                <b class="font-semibold text-slate-900">{{ $rp($data['total_realisasi']) }}</b>
                @if ($sakti['realisasi'] > 0)
                    ({{ $pctTerlacak }}%)
                @endif
                . Selisihnya wajar: SAKTI mencatat semua belanja, termasuk yang tidak lewat aplikasi ini.
            </p>
        </section>
    @endif

    <p class="flex items-start gap-2 px-1 text-xs leading-relaxed text-slate-500">
        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
        <span>
            Anggaran IKU = memo yang bertag IKU tersebut. Realisasi = memo berstatus SP2D. Dalam proses = outstanding dan SAKTI (di SAKTI status bisa kembali ke outstanding).
            Memo batal tidak dihitung. Tahun agenda mengikuti tanggal mulai, tahun memo mandiri mengikuti tanggal memo.
        </span>
    </p>
</div>

@if ($totalRealTahun > 0 || $chartIku->isNotEmpty())
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            var warna = ['#2563eb', '#10b981', '#f59e0b', '#6366f1', '#ef4444', '#14b8a6', '#8b5cf6', '#ec4899'];
            var juta = function (v) { return Number(v).toLocaleString('id-ID', { maximumFractionDigits: 0 }); };
            var rpJt = function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt'; };

            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.color = '#64748b';

            var elSerapan = document.getElementById('chart-serapan');
            if (elSerapan) {
                var unit = @json($serapan['unit']);
                var realisasi = @json($bulanReal);
                var bulanIni = {{ (int) $bulanIni }};
                var kumulatif = [], jalan = 0;
                realisasi.forEach(function (n, i) { jalan += n; kumulatif.push(bulanIni && i + 1 > bulanIni ? null : jalan / 1e6); });

                var datasets = unit.map(function (u, i) {
                    return {
                        type: 'bar', label: u.unit, order: 2, yAxisID: 'y',
                        data: u.nilai.map(function (n) { return n / 1e6; }),
                        backgroundColor: unit.length > 1 ? warna[i % warna.length] : '#10b981',
                        borderRadius: 4, maxBarThickness: 32, stack: 'real'
                    };
                });
                datasets.push({
                    type: 'line', label: 'Kumulatif', order: 1, yAxisID: 'y2', data: kumulatif,
                    borderColor: '#0f172a', backgroundColor: 'rgba(15,23,42,.06)', fill: true,
                    borderWidth: 2, tension: .35, pointRadius: 2.5, pointBackgroundColor: '#0f172a', spanGaps: false
                });

                new Chart(elSerapan, {
                    data: { labels: @json($bulanSingkat), datasets: datasets },
                    options: {
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { stacked: true, grid: { display: false }, border: { display: false } },
                            y: { stacked: true, beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { callback: juta } },
                            y2: { position: 'right', beginAtZero: true, grid: { display: false }, border: { display: false }, ticks: { callback: juta } }
                        },
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 14 } },
                            tooltip: { callbacks: { label: function (c) { return c.parsed.y === null ? null : c.dataset.label + '  ' + rpJt(c.parsed.y); } } }
                        }
                    }
                });
            }

            var elIku = document.getElementById('chart-iku');
            if (elIku) {
                var iku = @json($chartIku);
                new Chart(elIku, {
                    type: 'bar',
                    data: {
                        labels: iku.map(function (x) { return x.label; }),
                        datasets: [
                            { label: 'Realisasi', data: iku.map(function (x) { return x.real / 1e6; }), backgroundColor: '#10b981', borderRadius: 4, maxBarThickness: 22 },
                            { label: 'Dalam proses', data: iku.map(function (x) { return x.proses / 1e6; }), backgroundColor: '#fbbf24', borderRadius: 4, maxBarThickness: 22 }
                        ]
                    },
                    options: {
                        indexAxis: 'y',
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { stacked: true, beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { callback: juta } },
                            y: { stacked: true, grid: { display: false }, border: { display: false }, ticks: { font: { weight: '600' } } }
                        },
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 14 } },
                            tooltip: {
                                callbacks: {
                                    title: function (c) { var x = iku[c[0].dataIndex]; return x.label + ' · ' + (x.nama.length > 60 ? x.nama.slice(0, 60) + '…' : x.nama); },
                                    label: function (c) { return c.dataset.label + '  ' + rpJt(c.parsed.x); },
                                    footer: function (c) { var x = iku[c[0].dataIndex]; return 'Total  ' + rpJt((x.real + x.proses) / 1e6); }
                                }
                            }
                        }
                    }
                });
            }
        })();
    </script>
@endif
