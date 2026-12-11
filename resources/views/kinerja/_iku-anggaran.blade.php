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


<div class="space-y-5">
    {{-- ============ Ringkasan: pagu, anggaran memo (SP2D/SAKTI/Outstanding dalam satu bar), kegiatan ============ --}}
    @php
        $komposisiMemo = [
            ['label' => 'SP2D', 'nilai' => (int) $data['total_realisasi'], 'dot' => $dotSp2d],
            ['label' => 'SAKTI', 'nilai' => $totalSakti, 'dot' => $dotSakti],
            ['label' => 'Outstanding', 'nilai' => $totalOut, 'dot' => $dotOut],
        ];
        $pctIkuJalan = $semuaIku->count() ? round($ikuAktif / $semuaIku->count() * 100) : 0;
    @endphp
    <section class="gerak-tumpuk grid grid-cols-1 gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 shadow-sm sm:grid-cols-2 lg:grid-cols-[1fr_2fr_1fr]">
        {{-- Pagu --}}
        <div class="min-w-0 bg-white px-4 py-4 sm:px-5">
            <p class="flex items-center gap-2 text-xs font-medium text-slate-500"><span class="h-2 w-2 shrink-0 rounded-full {{ $W::dot('anggaran', 'pagu') }}"></span>Pagu {{ $batasiUnit ? 'unit Anda' : 'seluruh unit' }}</p>
            <p class="mt-2 truncate text-xl font-semibold tabular-nums tracking-tight text-slate-900" title="{{ $rp($paguTotal) }}">{{ $paguTotal ? $rpRingkas($paguTotal) : '–' }}</p>
            @if ($pctPagu !== null)
                <div class="mt-2.5 h-1 overflow-hidden rounded-full bg-slate-100">
                    <div class="gerak-bar h-full rounded-full {{ $W::dot('anggaran', 'realisasi') }}" style="width: {{ min(100, $pctPagu) }}%"></div>
                </div>
            @endif
            <p class="mt-2 truncate text-xs text-slate-500">{{ $paguTotal ? 'Sisa ' . $rpRingkas($paguTotal - $realUnitTotal) . ($pctPagu !== null ? ' · terserap ' . str_replace('.', ',', $pctPagu) . '%' : '') : 'Belum ada data pagu' }}</p>
        </div>

        {{-- Anggaran memo: satu bar tiga warna --}}
        <div class="min-w-0 bg-white px-4 py-4 sm:px-5">
            <p class="text-xs font-medium text-slate-500">Anggaran memo {{ $tahun }}</p>
            <p class="mt-2 truncate text-xl font-semibold tabular-nums tracking-tight text-slate-900" title="{{ $rp($totalSemua) }}">{{ $rpRingkas($totalSemua) }}</p>
            <div class="gerak-bar mt-2.5 flex h-1 gap-px overflow-hidden rounded-full bg-slate-100">
                @foreach ($komposisiMemo as $b)
                    @if ($b['nilai'] > 0)<span class="h-full {{ $b['dot'] }}" style="flex: {{ $b['nilai'] }} 1 0%" title="{{ $b['label'] }} · {{ $rp($b['nilai']) }}"></span>@endif
                @endforeach
            </div>
            <ul class="mt-2.5 grid grid-cols-3 gap-x-4 text-xs text-slate-500">
                @foreach ($komposisiMemo as $b)
                    <li class="min-w-0" title="{{ $rp($b['nilai']) }}">
                        <span class="flex items-center gap-1.5"><span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $b['dot'] }}"></span>{{ $b['label'] }}</span>
                        <b class="mt-0.5 block truncate text-[13px] font-semibold tabular-nums {{ $b['nilai'] ? 'text-slate-900' : 'text-slate-400' }}">{{ $rpRingkas($b['nilai']) }}</b>
                    </li>
                @endforeach
            </ul>
        </div>

        {{-- Kegiatan --}}
        <div class="min-w-0 bg-white px-4 py-4 sm:col-span-2 sm:px-5 lg:col-span-1">
            <p class="flex items-center gap-2 text-xs font-medium text-slate-500"><span class="h-2 w-2 shrink-0 rounded-full bg-slate-700"></span>Kegiatan {{ $tahun }}</p>
            <p class="mt-2 truncate text-xl font-semibold tabular-nums tracking-tight text-slate-900">{{ $totalKeg }} kegiatan</p>
            <div class="mt-2.5 h-1 overflow-hidden rounded-full bg-slate-100">
                <div class="gerak-bar h-full rounded-full bg-slate-700" style="width: {{ $pctIkuJalan }}%"></div>
            </div>
            <p class="mt-2 truncate text-xs text-slate-500">{{ $ikuAktif }} dari {{ $semuaIku->count() }} IKU sudah berjalan</p>
        </div>
    </section>

    @if (!$batasiUnit && $belum['jumlah'])
        <a href="#iku-luar" class="flex items-center gap-2.5 rounded-xl border border-red-100 bg-red-50 px-4 py-2.5 text-sm text-red-700 transition hover:bg-red-100/70">
            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
            <span class="flex-1"><b class="font-semibold">{{ $belum['jumlah'] }} memo</b> belum bertag IKU sehingga belum masuk hitungan per IKU.</span>
            <span class="text-xs font-semibold">Lihat &rarr;</span>
        </a>
    @endif

    {{-- ============ Grafik tren serapan per bulan ============ --}}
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
        $legenda = fn(array $item) => collect($item)->map(fn($w, $l) => '<span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full ' . $w . '"></span>' . $l . '</span>')->implode('');
    @endphp
    <section>
        <div class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex flex-wrap items-start justify-between gap-x-5 gap-y-2 px-4 pt-3.5 sm:px-5">
                <div class="min-w-0">
                    <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-900"><span class="h-4 w-1 shrink-0 rounded-full bg-orange-500" aria-hidden="true"></span>Tren serapan per bulan {{ $tahun }}</h3>
                    <p class="mt-1.5 flex flex-wrap items-center gap-x-5 gap-y-1 text-[11px] text-slate-500">
                        <span class="text-slate-400">Rp juta</span><span class="h-3 w-px bg-slate-200" aria-hidden="true"></span>
                        {!! $legenda(['SP2D' => $dotSp2d, 'SAKTI' => $dotSakti, 'Outstanding' => $dotOut]) !!}
                        <span class="inline-flex items-center gap-1.5"><span class="h-0.5 w-3.5 rounded-full bg-slate-500"></span>Kumulatif</span>
                    </p>
                </div>
                <dl class="flex gap-x-5 text-right">
                    <div>
                        <dt class="text-xs text-slate-500">Total</dt>
                        <dd class="text-sm font-semibold tabular-nums text-slate-900" title="{{ $rp($totalTahun) }}">{{ $rpRingkas($totalTahun) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Tertinggi</dt>
                        <dd class="text-sm font-semibold text-slate-900">{{ $idxPuncakTotal !== null ? $namaBulanPanjang[$idxPuncakTotal] : '–' }}</dd>
                    </div>
                </dl>
            </header>
            <div class="relative h-36 min-h-0 overflow-hidden px-3 pb-3 pt-2 sm:h-40 sm:px-4">
                @if ($totalTahun > 0)
                    <canvas id="chart-serapan" aria-label="Grafik tren serapan per bulan" role="img"></canvas>
                @else
                    <div class="grid h-full place-items-center rounded-xl border border-dashed border-slate-200 text-sm text-slate-400">Belum ada memo pada {{ $tahun }}.</div>
                @endif
            </div>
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

    @php
        // Kelompok per unit kerja (kartu unit), urut sesuai tabel units
        $unitMap = \App\Models\Unit::whereIn('id', $sasaran->pluck('unit_id')->filter()->unique())->get()->keyBy('id');
        $grupUnit = $sasaran->groupBy(fn($s) => $s->unit_id ?? 0)
            ->sortBy(fn($rows, $uid) => $unitMap[$uid]->urutan ?? 9999)
            ->map(function ($rows, $uid) use ($unitMap, $ringkasanBaris, $kegPerIku, $teksCari, $totalAng, $berjalan) {
                $items = $rows->flatMap(fn($s) => $s->iku->map(function ($i) use ($s, $ringkasanBaris, $kegPerIku, $teksCari, $berjalan) {
                    $keg = $kegPerIku->get((string) $i->id, collect());
                    $r = $ringkasanBaris((string) $i->id);
                    $teks = $teksCari('IKU ' . $i->nomor . ' ' . $i->nama . ' ' . $s->kode . ' ' . $s->nama, $keg, (string) $i->target);
                    return [
                        'kunci' => (string) $i->id,
                        'label' => trim(str_ireplace('SK.', 'SK ', $s->kode)) . '.' . $i->nomor,
                        'judul' => $i->nama,
                        'target' => $i->target ?: null,
                        'sasaran' => $s->kode . ' · ' . $s->nama,
                        'r' => $r, 'keg' => $keg, 'teks' => $teks, 'peringatan' => false,
                        'cari' => [$teks, $berjalan($r, $keg)],
                    ];
                }))->values();
                $u = $unitMap[$uid] ?? null;
                return [
                    'uid' => (int) $uid, 'kode' => $u->kode ?? 'Unit', 'nama' => $u->nama ?? 'Tanpa unit',
                    'items' => $items,
                    'total' => (int) $items->sum(fn($x) => $totalAng($x['r'])),
                    'keg' => (int) $items->sum(fn($x) => $x['keg']->count()),
                ];
            })->values();
        if ($rowsLuar->isNotEmpty()) {
            $itemsLuar = $rowsLuar->map(fn($x) => [
                'kunci' => $x['kunci'], 'label' => $x['kode'] === 'Non' ? 'Non-IKU' : 'Belum ber-IKU', 'judul' => $x['judul'], 'target' => null,
                'sasaran' => 'Di luar IKU', 'r' => $x['r'], 'keg' => $x['keg'], 'teks' => $x['teks'], 'peringatan' => $x['peringatan'],
                'cari' => [$x['teks'], $berjalan($x['r'], $x['keg'])],
            ])->values();
            // Kegiatan/memo di luar IKU digabung ke kartu unit: unit akun ini, atau unit pertama yang punya kegiatan
            $uidAkun = (int) (auth()->user()?->unit_id ?? 0);
            $iTujuan = $grupUnit->search(fn($g) => $g['uid'] === $uidAkun);
            if ($iTujuan === false) $iTujuan = $grupUnit->search(fn($g) => $g['total'] > 0 || $g['keg'] > 0);
            if ($iTujuan === false && $grupUnit->isNotEmpty()) $iTujuan = 0;
            if ($iTujuan !== false) {
                $g0 = $grupUnit[$iTujuan];
                $g0['jumlahIku'] = $g0['items']->count();
                $g0['items'] = $g0['items']->concat($itemsLuar)->values();
                $g0['total'] += (int) $itemsLuar->sum(fn($x) => $totalAng($x['r']));
                $g0['keg'] += (int) $itemsLuar->sum(fn($x) => $x['keg']->count());
                $grupUnit[$iTujuan] = $g0;
            } else {
                $grupUnit->push([
                    'kode' => 'Di luar IKU', 'nama' => 'Kegiatan dan memo tanpa IKU', 'luar' => true, 'items' => $itemsLuar,
                    'total' => (int) $itemsLuar->sum(fn($x) => $totalAng($x['r'])), 'keg' => (int) $itemsLuar->sum(fn($x) => $x['keg']->count()),
                ]);
            }
        }
    @endphp

    <section x-data="{ q: '', jalan: @js($ikuAktif > 0),
            cocok(t, ada = true) { if (this.jalan && !ada) return false; const k = this.q.trim().toLowerCase(); return !k || t.includes(k); },
            cocokSalah(ts) { return ts.some((x) => this.cocok(x[0], x[1])); } }"
        class="overflow-clip rounded-2xl border border-slate-200 bg-white shadow-sm">
        <header class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3 border-b border-slate-200 px-4 py-4 sm:px-5">
            <div class="min-w-0">
                <h3 class="flex items-center gap-2 text-base font-semibold text-slate-900"><span class="h-4 w-1 shrink-0 rounded-full bg-orange-500" aria-hidden="true"></span>Rincian anggaran per IKU</h3>
                <p class="mt-0.5 text-xs text-slate-500">
                    <b class="font-semibold text-slate-700" title="{{ $rp($grandTotal) }}">{{ $rpRingkas($grandTotal) }}</b> untuk {{ $semuaIku->count() }} IKU
                    · {{ $kegBerIku }} kegiatan bertag IKU
                    @if ($outTotal) · <span class="text-amber-700">{{ $outTotal }} memo belum SP2D</span>@endif
                    · klik IKU untuk melihat chart dan datanya
                </p>
            </div>
            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                <label class="relative w-full sm:w-64">
                    <span class="sr-only">Cari IKU atau kegiatan</span>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input type="search" x-model="q" placeholder="Cari IKU atau kegiatan…"
                        class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100">
                </label>
                <label class="inline-flex shrink-0 cursor-pointer select-none items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-600 transition hover:bg-slate-50">
                    <input type="checkbox" x-model="jalan" class="h-3.5 w-3.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    Hanya IKU berjalan <span class="tabular-nums text-slate-400">({{ $ikuAktif }})</span>
                </label>
            </div>
        </header>

        <div class="space-y-4 bg-slate-50/60 p-3 sm:p-4">
        {{-- ===== Satu kartu per unit kerja. Klik IKU: IKU lain di kartu ini hilang, detailnya muncul di bawah. ===== --}}
        @foreach ($grupUnit as $g)
            @php
                $porsiU = $grandTotal > 0 ? round($g['total'] / $grandTotal * 100, 1) : 0;
                // Strip komposisi: porsi tiap IKU di unit ini, gradasi nada biru dari yang terbesar
                $nada = ['#1d4ed8', '#2563eb', '#3b82f6', '#60a5fa', '#93c5fd', '#bfdbfe'];
                $komposisi = $g['items']->map(fn($x) => ['label' => $x['label'], 'nilai' => $totalAng($x['r'])])
                    ->filter(fn($x) => $x['nilai'] > 0)->sortByDesc('nilai')->values();
            @endphp
            <article x-data="{ aktif: null,
                    pilih(k) { this.aktif = k; this.$nextTick(() => { this.$root.scrollIntoView({ behavior: 'smooth', block: 'start' }); if (window.ikuGambarChart) window.ikuGambarChart(k); }); },
                    tutupIku() { this.aktif = null; this.$nextTick(() => this.$root.scrollIntoView({ block: 'nearest' })); } }"
                @keydown.escape.window="aktif && tutupIku()"
                x-show="cocokSalah(@js($g['items']->pluck('cari')->all()))"
                @if (!empty($g['luar'])) id="iku-luar" @endif
                class="scroll-mt-20 overflow-clip rounded-xl border border-slate-200 bg-white">

                {{-- Kepala unit: nama di kiri, metrik sejajar di kanan, strip komposisi di bawah --}}
                <div :class="aktif ? 'sticky top-16 z-20 shadow-[0_6px_16px_-12px_rgba(15,23,42,.25)]' : ''" class="bg-white/95 backdrop-blur">
                <header class="px-4 pb-4 pt-5 sm:px-6">
                    <div class="flex flex-wrap items-start justify-between gap-x-8 gap-y-4">
                        <div class="min-w-0 flex-1 basis-64">
                            <p class="text-xs text-slate-500">{{ empty($g['luar']) ? 'Unit kerja · ' . $g['kode'] : 'Di luar IKU' }}</p>
                            <h4 class="mt-0.5 text-lg font-semibold leading-snug text-slate-900">{{ empty($g['luar']) ? $g['nama'] : $g['nama'] }}</h4>
                        </div>
                        <dl :class="aktif && 'max-sm:hidden'" class="grid w-full grid-cols-2 gap-y-3 sm:flex sm:w-auto sm:divide-x sm:divide-slate-100">
                            <div class="sm:pr-5">
                                <dt class="text-xs text-slate-500">Anggaran</dt>
                                <dd class="mt-0.5 whitespace-nowrap text-lg font-semibold tabular-nums tracking-tight text-slate-900" title="{{ $rp($g['total']) }}">{{ $rpRingkas($g['total']) }}</dd>
                            </div>
                            <div class="sm:px-5">
                                <dt class="text-xs text-slate-500">IKU</dt>
                                <dd class="mt-0.5 text-lg font-semibold tabular-nums text-slate-900">{{ $g['jumlahIku'] ?? $g['items']->count() }}</dd>
                            </div>
                            <div class="sm:px-5">
                                <dt class="text-xs text-slate-500">Kegiatan</dt>
                                <dd class="mt-0.5 text-lg font-semibold tabular-nums text-slate-900">{{ $g['keg'] }}</dd>
                            </div>
                            <div class="sm:pl-5">
                                <dt class="text-xs text-slate-500" title="Bagian anggaran unit ini dari total anggaran semua unit di tahun ini">Dari total</dt>
                                <dd class="mt-0.5 text-lg font-semibold tabular-nums text-slate-900">{{ str_replace('.', ',', $porsiU) }}%</dd>
                            </div>
                        </dl>
                    </div>
                    <div :class="aktif && 'max-sm:hidden'" class="gerak-bar mt-4 flex h-1 w-full gap-px overflow-hidden rounded-full bg-slate-100" role="img" aria-label="Komposisi anggaran per IKU">
                        @foreach ($komposisi as $n => $k)
                            <span class="h-full" style="flex: {{ $k['nilai'] }} 1 0%; background: {{ $nada[min($n, count($nada) - 1)] }}" title="{{ $k['label'] }} · {{ $rp($k['nilai']) }}"></span>
                        @endforeach
                    </div>
                </header>

                {{-- Mode fokus: rel pil untuk pindah IKU tanpa menutup --}}
                <nav x-show="aktif" x-cloak class="gerak-tumpuk flex items-center gap-1.5 overflow-x-auto border-t border-slate-100 px-4 py-2.5 sm:px-6" aria-label="Pilih IKU lain">
                    <button type="button" @click="tutupIku()" class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium text-slate-500 transition hover:bg-slate-100 hover:text-slate-900">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 01-.02 1.06L8.83 10l3.94 3.71a.75.75 0 11-1.04 1.08l-4.5-4.25a.75.75 0 010-1.08l4.5-4.25a.75.75 0 011.06.02z" clip-rule="evenodd"/></svg>
                        Semua IKU
                    </button>
                    <span class="h-4 w-px shrink-0 bg-slate-200" aria-hidden="true"></span>
                    @foreach ($g['items'] as $x)
                        <button type="button" @click="pilih('{{ $x['kunci'] }}')" title="{{ $x['judul'] }}"
                            :class="aktif === '{{ $x['kunci'] }}' ? 'warna-polos bg-blue-600 text-white ring-blue-600' : 'bg-white text-slate-600 ring-slate-200 hover:ring-slate-300 hover:text-slate-900'"
                            class="shrink-0 rounded-full px-3 py-1 text-xs font-medium tabular-nums ring-1 ring-inset transition">{{ $x['label'] }}</button>
                    @endforeach
                </nav>
                </div>

                {{-- Kartu judul IKU yang dibuka (tidak dibekukan) --}}
                <div x-show="aktif" x-cloak class="pt-3">
                    @foreach ($g['items'] as $x)
                        @include('kinerja._iku-judul', $x)
                    @endforeach
                </div>

                <div x-show="!aktif" class="gerak-tumpuk grid grid-cols-1 gap-x-2 border-t border-slate-100 p-2 sm:p-3 lg:grid-cols-2">
                    @foreach ($g['items'] as $x)
                        @include('kinerja._iku-kartu', $x + ['totalUnit' => $g['total']])
                    @endforeach
                </div>

                {{-- Detail IKU yang dipilih --}}
                @foreach ($g['items'] as $x)
                    @include('kinerja._iku-row', [
                        'kunci' => $x['kunci'], 'kode' => $x['label'], 'judul' => $x['judul'], 'target' => $x['target'],
                        'sasaranLabel' => $x['sasaran'], 'r' => $x['r'], 'kegiatan' => $x['keg'], 'peringatan' => $x['peringatan'],
                    ])
                @endforeach
            </article>
        @endforeach

        <p x-show="!cocokSalah(@js($semuaTeks))" x-cloak
            class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-8 text-center text-sm text-slate-500">
            Tidak ada IKU yang cocok<span x-show="jalan">, coba matikan pilihan <b class="font-semibold">Hanya IKU berjalan</b></span>.
        </p>
        </div>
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
                    <div class="gerak-bar h-full rounded-full bg-blue-600" style="width: {{ min(100, $pctTerlacak) }}%"></div>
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
                            y: { stacked: true, beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { callback: juta, maxTicksLimit: 3 } },
                            y2: { display: false, beginAtZero: true }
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

            // Mode fokus: chart serapan per bulan satu IKU, dibuat saat kartu IKU-nya diklik
            var BULAN = @json($bulanSingkat);
            window.ikuGambarChart = function (k) {
                var c = document.querySelector('[data-iku-chart="' + k + '"]');
                if (!c || c._chart) return;
                var d = JSON.parse(c.dataset.seri), jt = function (a) { return a.map(function (n) { return n / 1e6; }); };
                c._chart = new Chart(c, {
                    type: 'bar',
                    data: {
                        labels: BULAN,
                        datasets: [
                            { label: 'SP2D', data: jt(d.sp2d), backgroundColor: WARNA.sp2d, maxBarThickness: 28 },
                            { label: 'SAKTI', data: jt(d.sakti), backgroundColor: WARNA.sakti, maxBarThickness: 28 },
                            { label: 'Outstanding', data: jt(d.outstanding), backgroundColor: WARNA.outstanding, borderRadius: { topLeft: 3, topRight: 3 }, maxBarThickness: 28 }
                        ]
                    },
                    options: {
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { stacked: true, grid: { display: false }, border: { display: false } },
                            y: { stacked: true, beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { callback: juta, maxTicksLimit: 5 } }
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: Object.assign({}, tooltip, {
                                filter: function (c) { return c.parsed.y > 0; },
                                callbacks: {
                                    label: function (c) { return ' ' + c.dataset.label + '  ' + rpJt(c.parsed.y); },
                                    footer: function (c) { var i = c[0].dataIndex; return 'Total  ' + rpJt((d.sp2d[i] + d.sakti[i] + d.outstanding[i]) / 1e6); }
                                }
                            })
                        }
                    }
                });
            };
        })();
    </script>
@endif
