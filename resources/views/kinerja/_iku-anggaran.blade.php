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
    $bulanSakti = $serapan['sakti'] ?? array_fill(0, 12, 0);
    $bulanOut = $serapan['outstanding'] ?? $bulanProses;

    // Warna dari satu sumber (App\Support\Warna), sama dengan Memorandum / Monitoring / Realisasi Anggaran
    $W = \App\Support\Warna::class;
    $dotSp2d = $W::dot('status', 'sp2d');
    $dotSakti = $W::dot('status', 'sakti');
    $dotOut = $W::dot('status', 'outstanding');
    $hexStatus = $W::hexMap('status');
    $saktiDari = fn($r) => (int) collect($r['baris'] ?? [])->where('status', 'sakti')->sum('nominal');
    $totalSakti = (int) collect($data['per'])->sum(fn($p) => $saktiDari($p));
    $totalOut = max(0, (int) $data['total_proses'] - $totalSakti);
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


@endphp

@once
    <style>
        /* Baris IKU: info | komposisi | anggaran | panah. Di HP info satu baris penuh, lalu batang + nominal. */
        .iku-grid { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: .625rem 1rem; align-items: center; }
        .iku-grid > .iku-info { grid-column: 1 / -1; }
        .iku-grid > .iku-panah { display: none; }
        .iku-grid.iku-kepala { display: none; }
        @media (min-width: 768px) {
            .iku-grid.iku-kepala { display: grid; }
            .iku-grid { grid-template-columns: minmax(0, 1fr) 12rem 8.5rem 1rem; gap: 1.5rem; }
            .iku-grid > .iku-info { grid-column: auto; }
            .iku-grid > .iku-panah { display: block; }
        }
        @media (min-width: 1280px) { .iku-grid { grid-template-columns: minmax(0, 1fr) 16rem 9rem 1rem; } }
    </style>
@endonce

<div class="space-y-5">
    {{-- ============ Ringkasan: satu kartu, lima angka ============ --}}
    <section class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 shadow-sm lg:grid-cols-5">
        @foreach ([
            ['label' => 'Pagu ' . ($batasiUnit ? 'unit Anda' : 'seluruh unit'), 'titik' => $W::dot('anggaran', 'pagu'),
                'nilai' => $paguTotal ? $rpRingkas($paguTotal) : '–', 'judul' => $rp($paguTotal),
                'sub' => $paguTotal ? 'Sisa ' . $rpRingkas($paguTotal - $realUnitTotal) . ($pctPagu !== null ? ' · terserap ' . str_replace('.', ',', $pctPagu) . '%' : '') : 'Belum ada data pagu',
                'bar' => $pctPagu, 'barWarna' => $W::dot('anggaran', 'realisasi')],
            ['label' => 'SP2D', 'titik' => $dotSp2d,
                'nilai' => $rpRingkas($data['total_realisasi']), 'judul' => $rp($data['total_realisasi']),
                'sub' => $pctReal . '% dari anggaran memo',
                'bar' => $pctReal, 'barWarna' => $dotSp2d],
            ['label' => 'SAKTI', 'titik' => $dotSakti,
                'nilai' => $rpRingkas($totalSakti), 'judul' => $rp($totalSakti),
                'sub' => 'Sudah input SAKTI, menunggu SP2D', 'bar' => $totalSemua ? round($totalSakti / $totalSemua * 100) : 0, 'barWarna' => $dotSakti],
            ['label' => 'Outstanding', 'titik' => $dotOut,
                'nilai' => $rpRingkas($totalOut), 'judul' => $rp($totalOut),
                'sub' => 'Belum input SAKTI', 'bar' => $totalSemua ? round($totalOut / $totalSemua * 100) : 0, 'barWarna' => $dotOut],
            ['label' => 'Kegiatan ' . $tahun, 'titik' => 'bg-slate-700',
                'nilai' => $totalKeg . ' kegiatan', 'judul' => $totalKeg . ' kegiatan',
                'sub' => $ikuAktif . ' dari ' . $semuaIku->count() . ' IKU sudah berjalan', 'bar' => $semuaIku->count() ? round($ikuAktif / $semuaIku->count() * 100) : 0, 'barWarna' => 'bg-slate-700'],
        ] as $k)
            <div class="min-w-0 bg-white px-4 py-4 last:col-span-2 sm:px-5 lg:last:col-span-1">
                <p class="flex items-center gap-2 truncate text-xs font-medium text-slate-500">
                    <span class="h-2 w-2 shrink-0 rounded-full {{ $k['titik'] }}"></span>{{ $k['label'] }}
                </p>
                <p class="mt-2 truncate text-xl font-semibold tabular-nums tracking-tight text-slate-900" title="{{ $k['judul'] }}">{{ $k['nilai'] }}</p>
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

    {{-- ============ Dua grafik: tren serapan (kiri) + anggaran per IKU (kanan) ============ --}}
    @php
        $totalTahun = array_sum($bulanTotal);
        $rataTotal = $bulanIni > 0 ? (int) round($totalTahun / $bulanBerjalan) : 0;
        $idxPuncakTotal = $totalTahun > 0 ? array_search(max($bulanTotal), $bulanTotal) : null;

        // Anggaran per IKU untuk grafik kanan (terbesar dulu, maksimal 8 batang)
        $chartIku = $semuaIku->map(fn($i) => [
            'label' => 'IKU ' . $i->nomor,
            'nama' => $i->nama,
            'real' => (int) $ringkasanBaris((string) $i->id)['realisasi'],
            'proses' => (int) $ringkasanBaris((string) $i->id)['proses'],
            'sakti' => $saktiDari($ringkasanBaris((string) $i->id)),
        ])->merge(collect($luar)->map(fn($m, $k) => [
            'label' => $k === 'non' ? 'Non-IKU' : 'Belum bertag',
            'nama' => $m['judul'],
            'real' => (int) $rLuar[$k]['realisasi'],
            'proses' => (int) $rLuar[$k]['proses'],
            'sakti' => $saktiDari($rLuar[$k]),
        ])->values())
            ->filter(fn($x) => $x['real'] + $x['proses'] > 0)
            ->sortByDesc(fn($x) => $x['real'] + $x['proses'])
            ->values();
        $chartIkuLebih = max(0, $chartIku->count() - 8);
        $chartIku = $chartIku->take(8)->values();

        // Legenda HTML: warna sama persis dengan grafik, kartu ringkasan, dan batang di tabel
        $legenda = fn(array $item) => collect($item)->map(fn($w, $l) => '<span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full ' . $w . '"></span>' . $l . '</span>')->implode('');
    @endphp
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex flex-wrap items-start justify-between gap-x-5 gap-y-2 px-4 pt-4 sm:px-5">
                <div class="min-w-0">
                    <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-900"><span class="h-4 w-1 shrink-0 rounded-full bg-orange-500" aria-hidden="true"></span>Tren serapan per bulan {{ $tahun }}</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Semua memo: SP2D, SAKTI, dan outstanding (Rp juta).</p>
                </div>
                <dl class="flex gap-x-5 text-right">
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Total</dt>
                        <dd class="text-sm font-semibold tabular-nums text-slate-900" title="{{ $rp($totalTahun) }}">{{ $rpRingkas($totalTahun) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Rata-rata/bln</dt>
                        <dd class="text-sm font-semibold tabular-nums text-slate-900" title="{{ $rp($rataTotal) }}">{{ $rpRingkas($rataTotal) }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Tertinggi</dt>
                        <dd class="text-sm font-semibold text-slate-900">{{ $idxPuncakTotal !== null ? $namaBulanPanjang[$idxPuncakTotal] : '–' }}</dd>
                    </div>
                </dl>
            </header>
            <div class="relative h-60 flex-1 px-3 pt-3 sm:px-4">
                @if ($totalTahun > 0)
                    <canvas id="chart-serapan" aria-label="Grafik tren serapan per bulan" role="img"></canvas>
                @else
                    <div class="grid h-full place-items-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-400">Belum ada memo pada {{ $tahun }}.</div>
                @endif
            </div>
            <p class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 px-4 pb-3.5 pt-2 text-[11px] text-slate-600">
                {!! $legenda(['SP2D' => $dotSp2d, 'SAKTI' => $dotSakti, 'Outstanding' => $dotOut]) !!}
                <span class="inline-flex items-center gap-1.5"><span class="h-0.5 w-3.5 rounded-full bg-slate-500"></span>Kumulatif</span>
            </p>
        </div>

        <div class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="px-4 pt-4 sm:px-5">
                <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-900"><span class="h-4 w-1 shrink-0 rounded-full bg-orange-500" aria-hidden="true"></span>Anggaran per IKU</h3>
                <p class="mt-0.5 text-xs text-slate-500">Diurutkan dari yang terbesar (Rp juta){{ $chartIkuLebih ? ', ' . $chartIkuLebih . ' IKU lain ada di tabel' : '' }}.</p>
            </header>
            <div class="relative h-60 flex-1 px-3 pt-3 sm:px-4">
                @if ($chartIku->isNotEmpty())
                    <canvas id="chart-iku" aria-label="Grafik anggaran per IKU" role="img"></canvas>
                @else
                    <div class="grid h-full place-items-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-400">Belum ada memo bertag IKU.</div>
                @endif
            </div>
            <p class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 px-4 pb-3.5 pt-2 text-[11px] text-slate-600">
                {!! $legenda(['SP2D' => $dotSp2d, 'SAKTI' => $dotSakti, 'Outstanding' => $dotOut]) !!}
            </p>
        </div>
    </section>

    {{-- ============ Anggaran per IKU (bagian utama) ============ --}}
    @if ($sasaran->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-600">
            {{ $batasiUnit ? 'Belum ada IKU untuk unit Anda' : 'Belum ada master IKU' }} pada tahun {{ $tahun }}.
        </div>
    @endif

    @php
        $rowsLuar = collect($luar)->map(function ($m, $k) use ($rLuar, $kegPerIku, $teksCari) {
            $keg = $kegPerIku->get($k, collect());
            return $m + ['kunci' => $k, 'r' => $rLuar[$k], 'keg' => $keg, 'teks' => $teksCari($m['judul'] . ' non-iku belum bertag', $keg)];
        })->filter(fn($x) => $x['kunci'] === 'non' || $x['keg']->isNotEmpty() || $x['r']['jumlah'] > 0);
        // Dipakai filter "Hanya IKU berjalan": IKU yang punya memo atau kegiatan
        $berjalan = fn($r, $keg) => $totalAng($r) > 0 || (int) ($r['jumlah'] ?? 0) > 0 || $keg->isNotEmpty();
        $semuaTeks = $sasaran->flatMap(fn($s) => $s->iku->map(fn($i) => [
                $teksCari('IKU ' . $i->nomor . ' ' . $i->nama . ' ' . $s->kode . ' ' . $s->nama, $kegPerIku->get((string) $i->id, collect()), (string) $i->target),
                $berjalan($ringkasanBaris((string) $i->id), $kegPerIku->get((string) $i->id, collect())),
            ]))
            ->merge($rowsLuar->map(fn($x) => [$x['teks'], $berjalan($x['r'], $x['keg'])]))->values()->all();
        $outTotal = $sasaran->flatMap(fn($s) => $s->iku)->sum(fn($i) => collect($ringkasanBaris((string) $i->id)['baris'] ?? [])->where('status', '!=', 'sp2d')->count())
            + $rowsLuar->sum(fn($x) => collect($x['r']['baris'] ?? [])->where('status', '!=', 'sp2d')->count());
    @endphp

    <section x-data="{ q: '', jalan: @js($ikuAktif > 0),
            cocok(t, ada = true) { if (this.jalan && !ada) return false; const k = this.q.trim().toLowerCase(); return !k || t.includes(k); },
            cocokSalah(ts) { return ts.some((x) => this.cocok(x[0], x[1])); } }"
        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <header class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3 px-4 py-4 sm:px-5">
            <div class="min-w-0">
                <h3 class="flex items-center gap-2 text-base font-semibold text-slate-900"><span class="h-4 w-1 shrink-0 rounded-full bg-orange-500" aria-hidden="true"></span>Rincian anggaran per IKU</h3>
                <p class="mt-0.5 text-xs text-slate-500">
                    <b class="font-semibold text-slate-700" title="{{ $rp($grandTotal) }}">{{ $rpRingkas($grandTotal) }}</b> untuk {{ $semuaIku->count() }} IKU
                    · {{ $kegBerIku }} kegiatan bertag IKU
                    @if ($outTotal) · <span class="text-amber-700">{{ $outTotal }} memo belum SP2D</span>@endif
                </p>
            </div>
            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <label class="relative w-full sm:w-64">
                    <span class="sr-only">Cari IKU atau kegiatan</span>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input type="search" x-model="q" placeholder="Cari IKU atau kegiatan…"
                        class="w-full rounded-lg border border-slate-200 py-2 pl-9 pr-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100">
                </label>
                <label class="inline-flex shrink-0 cursor-pointer select-none items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600 transition hover:bg-slate-50">
                    <input type="checkbox" x-model="jalan" class="h-3.5 w-3.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    Hanya IKU berjalan <span class="tabular-nums text-slate-400">({{ $ikuAktif }})</span>
                </label>
                <div class="inline-flex shrink-0 overflow-hidden rounded-lg border border-slate-200 text-xs font-medium text-slate-600">
                    <button type="button" @click="$dispatch('iku-buka')" class="px-3 py-2 transition hover:bg-slate-50 hover:text-slate-900">Buka semua</button>
                    <button type="button" @click="$dispatch('iku-tutup')" class="border-l border-slate-200 px-3 py-2 transition hover:bg-slate-50 hover:text-slate-900">Tutup</button>
                </div>
            </div>
        </header>

        {{-- Judul kolom --}}
        <div class="iku-grid iku-kepala border-y border-slate-200 bg-slate-50 px-5 py-2 text-[10px] font-semibold uppercase tracking-wide text-slate-500 md:grid">
            <span class="iku-info">Indikator kinerja utama</span>
            <span class="flex items-center gap-3 normal-case tracking-normal">
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ $dotSp2d }}"></span>SP2D</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ $dotSakti }}"></span>SAKTI</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ $dotOut }}"></span>Outstanding</span>
            </span>
            <span class="text-right">Anggaran</span>
            <span class="iku-panah"></span>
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
                $teksS = $rowsS->map(fn($x) => [$x['teks'] . ' ' . mb_strtolower($s->kode . ' ' . $s->nama), $berjalan($x['r'], $x['keg'])])->values()->all();
            @endphp
            <div x-show="cocokSalah(@js($teksS))" class="border-t border-slate-200 first-of-type:border-t-0">
                {{-- Sasaran --}}
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 bg-slate-50/70 px-4 py-2.5 sm:px-5">
                    <span class="shrink-0 rounded bg-blue-600 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">{{ $s->kode }}</span>
                    <h4 class="min-w-0 flex-1 basis-48 text-[13px] font-semibold leading-snug text-slate-800">{{ $s->nama }}</h4>
                    <p class="flex w-full shrink-0 items-center gap-2 pl-11 text-xs text-slate-500 sm:w-auto sm:pl-0">
                        <span>{{ $s->iku->count() }} IKU · {{ $kegS }} kegiatan</span>
                        <span class="text-slate-300" aria-hidden="true">|</span>
                        <b class="font-semibold tabular-nums text-slate-900" title="{{ $rp($angS) }} (sudah SP2D {{ $rp($realS) }})">{{ $rpRingkas($angS) }}</b>
                        <span class="rounded bg-white px-1.5 py-0.5 text-[10px] font-semibold tabular-nums text-slate-600 ring-1 ring-inset ring-slate-200">{{ $porsiS }}%</span>
                    </p>
                </div>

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
        @endforeach

        {{-- Di luar IKU --}}
        @if ($rowsLuar->isNotEmpty())
            <div id="iku-luar" x-show="cocokSalah(@js($rowsLuar->map(fn($x) => [$x['teks'], $berjalan($x['r'], $x['keg'])])->values()->all()))" class="scroll-mt-24 border-t border-slate-200">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 bg-slate-50/70 px-4 py-2.5 sm:px-5">
                    <span class="shrink-0 rounded border border-dashed border-slate-400 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-slate-600">Di luar IKU</span>
                    <p class="text-xs text-slate-500">Kegiatan dan memo yang tidak terhubung, atau belum ditentukan IKU-nya.</p>
                </div>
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
        @endif

        <p x-show="!cocokSalah(@js($semuaTeks))" x-cloak
            class="border-t border-slate-200 px-4 py-8 text-center text-sm text-slate-500">
            Tidak ada IKU yang cocok<span x-show="jalan">, coba matikan pilihan <b class="font-semibold">Hanya IKU berjalan</b></span>.
        </p>
    </section>

    {{-- ============ Rekonsiliasi SAKTI ============ --}}
    @if ($sakti)
        @php $pctTerlacak = $sakti['realisasi'] > 0 ? (int) round($data['total_realisasi'] / $sakti['realisasi'] * 100) : 0; @endphp
        <section class="rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-900"><span class="h-4 w-1 shrink-0 rounded-full bg-orange-500" aria-hidden="true"></span>Realisasi SAKTI per {{ $sakti['per_tanggal']->translatedFormat('d M Y') }}</h3>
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
            Anggaran IKU = memo yang bertag IKU tersebut. Realisasi = memo berstatus SP2D.
            Dalam proses = outstanding dan SAKTI (di SAKTI status bisa kembali ke outstanding). Memo batal tidak dihitung.
            Tahun agenda mengikuti tanggal mulai, tahun memo mandiri mengikuti tanggal memo.
        </span>
    </p>
</div>

@if ($totalTahun > 0 || $chartIku->isNotEmpty())
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            // Warna sama dengan titik di kartu ringkasan dan batang di tabel
            var WARNA = @json($hexStatus), GARIS = '#64748b';
            var juta = function (v) { return Number(v).toLocaleString('id-ID', { maximumFractionDigits: 1 }); };
            var rpJt = function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' jt'; };

            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.font.size = 11;
            Chart.defaults.color = '#64748b';
            var tooltip = { backgroundColor: '#0f172a', padding: 10, boxPadding: 4, usePointStyle: true, titleFont: { weight: '600' } };

            var el = document.getElementById('chart-serapan');
            if (el) {
                var real = @json($bulanReal), proses = @json($bulanProses), sakti = @json($bulanSakti), outs = @json($bulanOut);
                var bulanIni = {{ (int) $bulanIni }};
                var kumulatif = [], jalan = 0;
                real.forEach(function (n, i) { jalan += n + proses[i]; kumulatif.push(bulanIni && i + 1 > bulanIni ? null : jalan / 1e6); });

                new Chart(el, {
                    data: {
                        labels: @json($bulanSingkat),
                        datasets: [
                            { type: 'bar', label: 'SP2D', order: 2, yAxisID: 'y', stack: 'a', data: real.map(function (n) { return n / 1e6; }), backgroundColor: WARNA.sp2d, maxBarThickness: 26 },
                            { type: 'bar', label: 'SAKTI', order: 2, yAxisID: 'y', stack: 'a', data: sakti.map(function (n) { return n / 1e6; }), backgroundColor: WARNA.sakti, maxBarThickness: 26 },
                            { type: 'bar', label: 'Outstanding', order: 2, yAxisID: 'y', stack: 'a', data: outs.map(function (n) { return n / 1e6; }), backgroundColor: WARNA.outstanding, borderRadius: { topLeft: 3, topRight: 3 }, maxBarThickness: 26 },
                            { type: 'line', label: 'Kumulatif', order: 1, yAxisID: 'y2', data: kumulatif, borderColor: GARIS, backgroundColor: GARIS,
                                borderWidth: 1.5, borderDash: [4, 3], tension: .3, pointRadius: 0, pointHoverRadius: 3, spanGaps: false }
                        ]
                    },
                    options: {
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { stacked: true, grid: { display: false }, border: { display: false } },
                            y: { stacked: true, beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { callback: juta, maxTicksLimit: 5 } },
                            y2: { position: 'right', beginAtZero: true, grid: { display: false }, border: { display: false }, ticks: { callback: juta, maxTicksLimit: 5 } }
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: Object.assign({}, tooltip, {
                                callbacks: {
                                    label: function (c) { return c.parsed.y === null ? null : ' ' + c.dataset.label + '  ' + rpJt(c.parsed.y); },
                                    footer: function (c) { var i = c[0].dataIndex; return 'Total bulan ini  ' + rpJt((real[i] + proses[i]) / 1e6); }
                                }
                            })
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
                            { label: 'SP2D', data: iku.map(function (x) { return x.real / 1e6; }), backgroundColor: WARNA.sp2d, maxBarThickness: 20 },
                            { label: 'SAKTI', data: iku.map(function (x) { return x.sakti / 1e6; }), backgroundColor: WARNA.sakti, maxBarThickness: 20 },
                            { label: 'Outstanding', data: iku.map(function (x) { return (x.proses - x.sakti) / 1e6; }), backgroundColor: WARNA.outstanding, borderRadius: { topRight: 3, bottomRight: 3 }, maxBarThickness: 20 }
                        ]
                    },
                    options: {
                        indexAxis: 'y',
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { stacked: true, beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { callback: juta, maxTicksLimit: 6 } },
                            y: { stacked: true, grid: { display: false }, border: { display: false }, ticks: { color: '#334155', font: { weight: '600' } } }
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: Object.assign({}, tooltip, {
                                callbacks: {
                                    title: function (c) { var x = iku[c[0].dataIndex]; return x.label + ' · ' + (x.nama.length > 55 ? x.nama.slice(0, 55) + '…' : x.nama); },
                                    label: function (c) { return ' ' + c.dataset.label + '  ' + rpJt(c.parsed.x); },
                                    footer: function (c) { var x = iku[c[0].dataIndex]; return 'Total  ' + rpJt((x.real + x.proses) / 1e6); }
                                }
                            })
                        }
                    }
                });
            }
        })();
    </script>
@endif
