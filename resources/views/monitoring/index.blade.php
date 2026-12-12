<x-app-layout title="Monitoring Memo">
    {{-- Galat validasi untuk aksi tanpa reload (dibaca script, tidak tampil) --}}
    <div id="mon-galat" class="hidden" data-error="{{ $errors->first() }}"></div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Monitoring Memo & Anggaran') }}
        </h2>
    </x-slot>

    @php
        $rp = fn($n) => ($n < 0 ? '-Rp ' : 'Rp ') . number_format(abs((int) $n), 0, ',', '.');

        // Kelas dasar header kolom tabel
        $th = 'px-2 py-2.5 text-[10px] font-semibold uppercase tracking-wide text-gray-500 bg-gray-50 border-b border-gray-200';

        $statusLabel = ['outstanding' => 'Outstanding', 'sakti' => 'SAKTI', 'sp2d' => 'SP2D', 'batal' => 'Batal'];
        // Warna status: satu sumber untuk seluruh aplikasi (App\Support\Warna)
        $statusBadge = fn($s) => \App\Support\Warna::badge('status', $s ?: 'outstanding');
        $statusDot = fn($s) => \App\Support\Warna::dot('status', $s ?: 'outstanding');

        $bisaKelola = auth()->user()?->can('kelola-anggaran');
        // Unit kerja (dan admin) boleh mengirim memo draft ke Keuangan langsung dari halaman ini
        // Refresh tanpa reload: ?baris=ID hanya merender baris memo itu (ringkasan & progres unit tetap lengkap)
    $fokusBaris = request()->filled('baris') ? (string) request('baris') : null;
    $bisaKirimUnit = in_array(auth()->user()?->role, ['user', 'admin', 'super_admin'], true);

        // Tahap alur memo (dari tabel memo_progres). 'sp2d' bukan tahap di tabel,
        // melainkan tampilan untuk memo yang statusnya sudah SP2D.
        $tahapLabel = [
            'draft' => 'Draft, belum dikirim',
            'dikirim' => 'Verifikasi SPK',
            'lolos_spk' => 'Lolos SPK, menunggu input SAKTI',
            'sakti' => 'Sudah di SAKTI, verifikasi PPK',
            'otp_ppk' => 'Lolos PPK, menunggu OTP',
            'ppspm' => 'PPSPM, menunggu pencairan',
            'sp2d' => 'SP2D, uang sudah cair',
            'dikembalikan' => 'Dikembalikan ke unit',
        ];
        $tahapDot = fn($t) => \App\Support\Warna::dot('tahap', $t ?: 'draft');

        $antreanSp2d = $antreanSp2d ?? collect();
        $unitRingkasan = $unitRingkasan ?? collect();
        $rankStatus = ['outstanding' => 0, 'sakti' => 1, 'sp2d' => 2];

        // Riwayat lengkap per memo datang dari controller ($logPerMemo), jangan dibuat ulang di sini.
        $logPerMemo = $logPerMemo ?? collect();

        // Gabungkan semua memo, lalu kelompokkan per unit untuk panel "Show"
        $semuaMemo = collect();
        foreach ($antreanOutstanding as $m) {
            $semuaMemo->push($m + ['_status' => 'outstanding']);
        }
        foreach ($antreanSakti as $m) {
            $semuaMemo->push($m + ['_status' => 'sakti']);
        }
        foreach ($antreanSp2d as $m) {
            $semuaMemo->push($m + ['_status' => 'sp2d']);
        }
        $memoPerUnit = $semuaMemo
            ->groupBy(fn($m) => $m['unit'] ?: '__none')
            ->map(fn($g) => $g->sort(fn($a, $b) => [$rankStatus[$a['_status']], -($a['umur'] ?? 0)] <=> [$rankStatus[$b['_status']], -($b['umur'] ?? 0)])->values());

        // Jenis dokumen (SPP/SPBy) + nomornya, satu query untuk semua memo (kunci = $m['id']).
        $sppPerMemo = \Illuminate\Support\Facades\DB::table('memo_progres')
            ->whereIn('memo_key', $semuaMemo->pluck('id')->filter()->all())
            ->get(['memo_key', 'jenis_dokumen', 'nomor_spp_spby'])
            ->keyBy('memo_key');

        // Posisi berkas fisik terakhir per memo. Tabel terpisah, tidak terkait tahap memo.
        $berkasPerMemo = \Illuminate\Support\Facades\DB::table('memo_berkas_fisik')
            ->whereIn('memo_key', $semuaMemo->pluck('id')->filter()->all())
            ->orderBy('id')->get()->groupBy('memo_key')
            ->map(fn($g) => $g->last()->posisi);

        // Kelas untuk bar filter
        $fl = 'block mb-1 text-[10px] font-semibold uppercase tracking-wide text-gray-500';
        $fi = 'w-full sm:w-auto rounded-md border border-gray-300 bg-white px-2 py-1.5 max-sm:pr-7 max-sm:bg-[position:right_.35rem_center] text-xs text-gray-700 focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none';
    @endphp

    <div class="py-4 px-3 sm:py-6 sm:px-6 lg:px-8 max-w-[96rem] mx-auto space-y-3 sm:space-y-5">

        @if ($errors->any())
            <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- ============ Ringkasan keseluruhan (chart sederhana) ============ --}}
        @if ($unitRingkasan->isNotEmpty())
            @php
                $ringkasStatus = [
                    'outstanding' => ['Outstanding', \App\Support\Warna::hex('status', 'outstanding'), $unitRingkasan->sum('outstanding_jumlah'), $unitRingkasan->sum('outstanding_total')],
                    'sakti' => ['SAKTI', \App\Support\Warna::hex('status', 'sakti'), $unitRingkasan->sum('sakti_jumlah'), $unitRingkasan->sum('sakti_total')],
                    'sp2d' => ['SP2D bulan ini', \App\Support\Warna::hex('status', 'sp2d'), $unitRingkasan->sum('sp2d_jumlah'), $unitRingkasan->sum('sp2d_total')],
                ];
                $grandJumlah = max(1, collect($ringkasStatus)->sum(2));
                $grandTotal = max(1, collect($ringkasStatus)->sum(3));
                $persenDari = fn($n, $d) => round($n / max(1, $d) * 100, 1);
                $unitTeratas = $unitRingkasan->sortByDesc('total')->take(8);
                $maksUnit = max(1, (int) $unitTeratas->max('total'));
            @endphp
            <section aria-label="Ringkasan keseluruhan memo" class="bg-white shadow-sm rounded-2xl border border-gray-100 p-3.5 sm:px-6 sm:py-5">
                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                    <h3 class="text-base font-bold text-gray-800 sm:text-lg">Ringkasan keseluruhan</h3>
                    <p class="text-xs text-gray-500 sm:text-sm"><b class="text-gray-800">{{ $grandJumlah }}</b> memo ·
                        <b class="text-gray-800">{{ $rp($grandTotal) }}</b></p>
                </div>

                <div class="mt-3 grid gap-4 sm:mt-4 sm:gap-5 lg:grid-cols-2">
                    {{-- Komposisi status (nominal) --}}
                    <div>
                        <p class="mb-2 text-[10px] font-semibold uppercase tracking-wide text-gray-400">Komposisi status (nominal)</p>
                        <div class="flex h-3 w-full overflow-hidden rounded-full bg-gray-100 sm:h-4" role="img"
                            aria-label="Komposisi nominal memo berdasarkan status">
                            @foreach ($ringkasStatus as $k => [$lbl, $warna, $jml, $nom])
                                @if ($nom > 0)
                                    <div style="width: {{ $persenDari($nom, $grandTotal) }}%; background: {{ $warna }};"
                                        title="{{ $lbl }}: {{ $rp($nom) }}"></div>
                                @endif
                            @endforeach
                        </div>
                        <div class="mt-2.5 grid grid-cols-3 gap-1.5 sm:mt-3 sm:gap-2">
                            @foreach ($ringkasStatus as $k => [$lbl, $warna, $jml, $nom])
                                <div class="min-w-0 rounded-xl border border-gray-100 bg-gray-50/60 px-2 py-1.5 sm:px-2.5 sm:py-2">
                                    <div class="flex items-center gap-1.5 text-[11px] font-medium text-gray-500">
                                        <span class="h-2 w-2 flex-none rounded-full" style="background: {{ $warna }};"></span>
                                        <span class="truncate">{{ $lbl }}</span>
                                    </div>
                                    <div class="mt-0.5 text-base font-bold leading-tight text-gray-800">{{ $jml }}
                                        <span class="text-[11px] font-medium text-gray-400">memo</span></div>
                                    <div class="text-[10.5px] leading-tight text-gray-500 tabular-nums break-words sm:text-[11px]">{{ $rp($nom) }}<br>{{ $persenDari($nom, $grandTotal) }}%</div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Per unit (8 teratas berdasar nominal) --}}
                    <div>
                        <p class="mb-2 text-[10px] font-semibold uppercase tracking-wide text-gray-400">
                            Nominal per unit{{ $unitRingkasan->count() > 8 ? ' (8 teratas)' : '' }}</p>
                        <div class="space-y-2">
                            @foreach ($unitTeratas as $u)
                                <div>
                                    <div class="flex items-baseline justify-between gap-3 text-xs">
                                        <span class="min-w-0 truncate font-medium text-gray-700">{{ $u['label'] }}</span>
                                        <span class="flex-none tabular-nums text-gray-500">{{ $rp($u['total']) }}</span>
                                    </div>
                                    <div class="mt-1 h-2.5 rounded-full bg-gray-100">
                                        <div class="flex h-2.5 overflow-hidden rounded-full" style="width: {{ max(2, $persenDari($u['total'], $maksUnit)) }}%;">
                                            @foreach (\Illuminate\Support\Arr::only(\App\Support\Warna::hexMap('status'), ['outstanding', 'sakti', 'sp2d']) as $st => $wr)
                                                @if ($u[$st . '_total'] > 0)
                                                    <div style="width: {{ $persenDari($u[$st . '_total'], $u['total']) }}%; background: {{ $wr }};"></div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ Progres per unit ============ --}}
        @if ($unitRingkasan->isNotEmpty())
            <section aria-labelledby="judul-unit" class="bg-white shadow-sm rounded-2xl border border-gray-100">
                <div class="px-3.5 pt-3.5 pb-3 sm:px-6 sm:pt-6 sm:pb-4">
                    <h3 id="judul-unit" class="text-base font-bold text-gray-800 sm:text-lg">Progres per unit</h3>
                    <p class="mt-0.5 text-xs text-gray-500 max-w-3xl sm:text-sm">
                        Klik Show buat lihat daftar memo unit. SP2D cuma bulan ini.
                    </p>

                    {{-- Legenda dua baris. Labelnya sama dengan judul kolom tabel di bawah. --}}
                    <div class="mt-2.5 space-y-1.5 text-[11px] text-gray-500 sm:mt-3 sm:text-xs">
                        {{-- Status memo --}}
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 sm:gap-x-5 sm:gap-y-1.5">
                            <span
                                class="hidden sm:inline sm:w-28 shrink-0 text-[10px] font-semibold uppercase tracking-wide text-gray-400">Status
                                memo</span>
                            <span class="inline-flex items-center gap-1.5"><span
                                    class="h-2 w-2 rounded-full bg-amber-500"></span><b
                                    class="font-semibold text-gray-700">Outstanding</b> belum diinput di SAKTI</span>
                            <span class="inline-flex items-center gap-1.5"><span
                                    class="h-2 w-2 rounded-full bg-blue-500"></span><b
                                    class="font-semibold text-gray-700">SAKTI</b> sudah diinput, uang belum cair</span>
                            <span class="inline-flex items-center gap-1.5"><span
                                    class="h-2 w-2 rounded-full bg-emerald-500"></span><b
                                    class="font-semibold text-gray-700">SP2D</b> uang sudah cair</span>
                        </div>

                        {{-- Perlu tindakan --}}
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 sm:gap-x-5 sm:gap-y-1.5">
                            <span
                                class="hidden sm:inline sm:w-28 shrink-0 text-[10px] font-semibold uppercase tracking-wide text-gray-400">Perlu
                                tindakan</span>
                            <span class="inline-flex items-center gap-1.5"><b class="font-semibold text-red-600">merah</b>
                                pengajuan menunggu keputusan</span>
                            <span class="inline-flex items-center gap-1.5"><b class="font-semibold text-blue-600">biru</b>
                                memo perlu ditindaklanjuti</span>
                        </div>
                    </div>
                </div>

                {{-- Filter & pencarian (menempel di bawah topbar saat di-scroll) --}}
                <div id="filter-beku" class="mon-filter-beku px-3 pb-3 sm:px-6 sm:pb-4">
                    <div id="filter-bar"
                        class="grid grid-cols-3 items-end gap-2 rounded-xl border border-gray-200 bg-gray-50 p-2.5 sm:flex sm:flex-wrap sm:gap-3 sm:p-3">
                        <div class="col-span-3 sm:grow sm:basis-64">
                            <label for="f-cari" class="{{ $fl }}">Cari</label>
                            <input id="f-cari" type="search" autocomplete="off"
                                placeholder="Nomor memo, kegiatan, MAK, PIC, nomor SPP/SPBy, unit" class="w-full {{ $fi }}">
                        </div>
                        <div class="min-w-0">
                            <label for="f-status" class="{{ $fl }}">Status</label>
                            <select id="f-status" class="{{ $fi }}">
                                <option value="">Semua</option>
                                @foreach ($statusLabel as $k => $v)
                                    @continue($k === 'batal')
                                    <option value="{{ $k }}">{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="min-w-0">
                            <label for="f-tahap" class="{{ $fl }}">Progres</label>
                            <select id="f-tahap" class="{{ $fi }}">
                                <option value="">Semua</option>
                                @foreach ($tahapLabel as $k => $v)
                                    <option value="{{ $k }}">{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="min-w-0">
                            <label for="f-dok" class="{{ $fl }}">SPP/SPBy</label>
                            <select id="f-dok" class="{{ $fi }}">
                                <option value="">Semua</option>
                                <option value="SPP">SPP</option>
                                <option value="SPBy">SPBy</option>
                                <option value="kosong">Nomor belum diisi</option>
                            </select>
                        </div>
                        <label class="inline-flex items-center gap-1.5 pb-1.5 text-[11px] text-gray-700 cursor-pointer sm:text-xs">
                            <input id="f-pengajuan" type="checkbox" class="rounded border-gray-300"> Ada pengajuan
                        </label>
                        <label class="inline-flex items-center gap-1.5 pb-1.5 text-[11px] text-gray-700 cursor-pointer sm:text-xs">
                            <input id="f-lama" type="checkbox" class="rounded border-gray-300"> &gt; 30 hari
                        </label>
                        <button type="button" id="f-reset"
                            class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">Reset</button>
                    </div>
                    <p id="f-info" class="mt-2 text-xs text-gray-500" aria-live="polite"></p>
                </div>

                <div class="border-t border-gray-200 rounded-b-2xl overflow-hidden">
                    {{-- Header kolom --}}
                    <div
                        class="pu-grid pu-head px-4 sm:px-6 py-2.5 bg-gray-50 border-b border-gray-100 text-[10px] font-semibold uppercase tracking-wide text-gray-500">
                        <span>Unit</span>
                        <span>Memo</span>
                        <span>Status memo</span>
                        <span>Perlu tindakan</span>
                        <span class="text-right">Nominal Outstanding</span>
                        <span class="text-right">Detail</span>
                    </div>

                    <div class="divide-y divide-gray-100">
                        @foreach ($unitRingkasan as $u)
                            @php
                                $daftar = $memoPerUnit->get($u['unit'], collect());
                                $jmlPengajuan = $daftar->filter(fn($m) => !empty($m['pengajuan']))->count();
                                $jmlTindakan = $daftar->filter(
                                    fn($m) => in_array($m['tahap'] ?? 'draft', ['dikirim', 'lolos_spk', 'sakti', 'otp_ppk', 'ppspm'], true)
                                        && ($m['_status'] ?? '') !== 'sp2d'
                                )->count();
                                $jo = (int) $u['outstanding_jumlah'];
                                $js = (int) $u['sakti_jumlah'];
                                $jp = (int) $u['sp2d_jumlah'];
                            @endphp
                            <div class="js-unit">
                                <div class="pu-grid px-3.5 py-3 sm:px-6 sm:py-3.5 hover:bg-gray-50 transition">
                                    {{-- Unit --}}
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-gray-800 break-words">{{ $u['label'] }}<span class="ml-1.5 text-xs font-normal text-gray-400 md:hidden">· {{ $u['jumlah'] }} memo</span></p>
                                        @if ($u['lama'] > 0)
                                            <p class="mt-0.5 text-[11px] font-medium text-red-600">{{ $u['lama'] }} memo &gt; 30
                                                hari</p>
                                        @endif
                                    </div>

                                    {{-- Total memo --}}
                                    <div class="text-base font-semibold tabular-nums text-gray-900">
                                        {{ $u['jumlah'] }}
                                        <span class="ml-1 text-xs font-normal text-gray-400 md:hidden">memo</span>
                                    </div>

                                    {{-- Status: hanya yang ada isinya --}}
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-700 tabular-nums"
                                        role="img" aria-label="{{ $jo }} outstanding, {{ $js }} SAKTI, {{ $jp }} SP2D">
                                        @if ($jo > 0)
                                            <span class="inline-flex items-center gap-1.5"><span
                                                    class="h-2 w-2 rounded-full bg-amber-500"></span>{{ $jo }}
                                                Outstanding</span>
                                        @endif
                                        @if ($js > 0)
                                            <span class="inline-flex items-center gap-1.5"><span
                                                    class="h-2 w-2 rounded-full bg-blue-500"></span>{{ $js }}
                                                SAKTI</span>
                                        @endif
                                        @if ($jp > 0)
                                            <span class="inline-flex items-center gap-1.5"><span
                                                    class="h-2 w-2 rounded-full bg-emerald-500"></span>{{ $jp }}
                                                SP2D</span>
                                        @endif
                                        @if ($jo + $js + $jp === 0)
                                            <span class="text-gray-300">–</span>
                                        @endif
                                    </div>

                                    {{-- Perlu tindakan --}}
                                    <div class="text-xs font-semibold tabular-nums">
                                        @if ($jmlPengajuan > 0)
                                            <span class="text-red-600">{{ $jmlPengajuan }} pengajuan</span>
                                        @elseif ($jmlTindakan > 0)
                                            <span class="text-blue-600">{{ $jmlTindakan }} perlu tindakan</span>
                                        @else
                                            <span class="font-normal text-gray-300">–</span>
                                        @endif
                                    </div>

                                    {{-- Nominal outstanding --}}
                                    <div
                                        class="md:text-right text-xs font-semibold tabular-nums whitespace-nowrap {{ $u['outstanding_total'] > 0 ? 'text-gray-900' : 'text-gray-300' }}">
                                        {{ $rp($u['outstanding_total']) }}
                                    </div>

                                    {{-- Detail --}}
                                    <div class="md:text-right">
                                        <button type="button" aria-expanded="false" data-key="{{ $u['unit'] ?: '__none' }}"
                                            data-target="unit-detail-{{ $loop->index }}"
                                            class="js-unit-toggle rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-[11px] font-semibold text-gray-700 hover:bg-gray-100 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                            <span class="js-label">Show</span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Detail memo unit (tersembunyi sampai Show diklik) --}}
                                <div id="unit-detail-{{ $loop->index }}"
                                    class="hidden border-t border-gray-200 bg-gray-50 p-2.5 sm:px-6 sm:py-4">
                                    @if ($daftar->isEmpty())
                                        <p class="text-xs text-gray-500">Belum ada memo.</p>
                                    @else
                                        <div class="rounded-xl border border-gray-200 bg-white overflow-hidden">
                                            <table class="tabel-hp w-full table-fixed text-sm">
                                                <colgroup>
                                                    <col style="width:15%"> {{-- Memo (+ jenis) --}}
                                                    <col style="width:10%"> {{-- Status --}}
                                                    <col style="width:17%"> {{-- Kegiatan --}}
                                                    <col style="width:11%"> {{-- MAK --}}
                                                    <col style="width:10%"> {{-- Nominal --}}
                                                    <col style="width:19%"> {{-- Progres (+ SPP/SPBy) --}}
                                                    <col style="width:11%"> {{-- Berkas Fisik --}}
                                                    <col style="width:7%"> {{-- Log --}}
                                                </colgroup>
                                                <thead>
                                                    <tr class="text-left">
                                                        <th class="{{ $th }} pl-4">Memo</th>
                                                        <th class="{{ $th }}">Status</th>
                                                        <th class="{{ $th }}">Kegiatan</th>
                                                        <th class="{{ $th }}">MAK</th>
                                                        <th class="{{ $th }} text-right">Nominal</th>
                                                        <th class="{{ $th }}">Progres</th>
                                                        <th class="{{ $th }}">Berkas Fisik</th>
                                                        <th class="{{ $th }} pr-4 text-right">Log</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-100">
                                                    @foreach ($daftar as $m)
                                                                                @continue($fokusBaris !== null && (string) $m['id'] !== $fokusBaris)
                                                                                @php
                                                                                    $st = $m['_status'];
                                                                                    $tahap = $m['tahap'] ?? 'draft';
                                                                                    $pengajuan = $m['pengajuan'] ?? null;
                                                                                    $logs = $logPerMemo->get($m['nomor_memo'], collect());
                                                                                    $logId = 'log-' . $loop->parent->index . '-' . $loop->index;
                                                                                    $spp = $sppPerMemo->get($m['id']);
                                                                                    $adaSpp = $spp && filled($spp->nomor_spp_spby);

                                                                                    // Memo yang statusnya sudah SP2D ditampilkan sebagai SP2D di kolom Progres,
                                                                                    // walau memo_progres.tahap masih 'ppspm'. Logika tombol tetap pakai $tahap.
                                                                                    $tahapTampil = $st === 'sp2d' ? 'sp2d' : $tahap;

                                                                                    // Untuk filter SPP/SPBy: jenis dokumen, atau 'kosong' bila sudah lewat SAKTI tapi nomor belum ada
                                                                                    $dok = $adaSpp
                                                                                        ? $spp->jenis_dokumen
                                                                                        : (in_array($tahapTampil, ['sakti', 'otp_ppk', 'ppspm', 'sp2d'], true) ? 'kosong' : '-');

                                                                                    // Teks pencarian (huruf kecil)
                                                                                    $cari = \Illuminate\Support\Str::lower(implode(' ', array_filter([
                                                                                        $m['nomor_memo'],
                                                                                        $m['uraian'] ?? '',
                                                                                        $m['mak'] ?? '',
                                                                                        $m['pic'] ?? '',
                                                                                        $m['jenis_label'] ?? '',
                                                                                        $spp->nomor_spp_spby ?? '',
                                                                                        $u['label'],
                                                                                    ])));
                                                                                @endphp
                                                                                <tr class="js-memo-row hover:bg-blue-50/30 transition" data-id="{{ $m['id'] }}" data-cari="{{ $cari }}"
                                                                                    data-status="{{ $st }}" data-tahap="{{ $tahapTampil }}"
                                                                                    data-dok="{{ $dok }}" data-pengajuan="{{ $pengajuan ? 1 : 0 }}"
                                                                                    data-umur="{{ (int) ($m['umur'] ?? 0) }}" data-log="{{ $logId }}">
                                                                                    <td data-hp="judul" class="pl-4 pr-2 py-2.5 align-top">
                                                                                        <p class="text-xs font-semibold text-gray-900 tabular-nums break-words max-md:text-[13px]">
                                                                                            {!! str_replace(['.', '/'], ['.<wbr>', '/<wbr>'], e($m['nomor_memo'])) !!}
                                                                                        </p>
                                                                                        @if (!empty($m['label']))
                                                                                            <span
                                                                                                class="mt-1 inline-flex px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ \App\Support\Warna::badge('pegawai', $m['label'] === 'PNS' ? 'pns' : 'non_pns') }}">{{ $m['label'] }}</span>
                                                                                        @endif
                                                                                        <div class="mt-1 max-md:ml-1 max-md:inline-block">
                                                                                            <span
                                                                                                class="inline-flex whitespace-nowrap px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ ($m['jenis'] ?? null) === 'perdin' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-gray-50 text-gray-700 border-gray-200' }}">{{ $m['jenis_label'] ?? '-' }}</span>
                                                                                        </div>
                                                                                    </td>
                                                                                    <td data-hp="pojok" class="px-2 py-2.5 align-top">
                                                                                        <span
                                                                                            class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md border text-[11px] font-semibold {{ $statusBadge($st) }}">
                                                                                            <span class="h-1.5 w-1.5 rounded-full {{ $statusDot($st) }}"></span>
                                                                                            {{ $statusLabel[$st] }}
                                                                                        </span>
                                                                                    </td>
                                                                                    {{-- Kegiatan: sempit, bisa dibuka selengkapnya --}}
                                                                                    <td class="px-2 py-2.5 align-top">
                                                                                        <p class="js-kegiatan kegiatan-clamp text-xs text-gray-800 break-words"
                                                                                            title="{{ $m['uraian'] ?? '' }}">
                                                                                            {{ $m['uraian'] ?? '-' }}
                                                                                        </p>
                                                                                        <button type="button"
                                                                                            class="js-kegiatan-toggle mt-0.5 hidden text-[11px] font-semibold text-blue-700 hover:text-blue-900 cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 rounded">
                                                                                            Selengkapnya
                                                                                        </button>
                                                                                        @if (!empty($m['pic']))
                                                                                            <p class="mt-0.5 text-[11px] text-gray-500">
                                                                                                {{ $m['pic'] }}
                                                                                            </p>
                                                                                        @endif
                                                                                    </td>

                                                                                    {{-- MAK: boleh turun baris, tidak melebarkan tabel --}}
                                                                                    <td data-label="MAK" class="px-2 py-2.5 align-top">
                                                                                        {{-- Turun baris hanya di titik antar segmen
                                                                                        (7457.AAG.E01.051.0A.521211), bukan di tengah angka --}}
                                                                                        <p class="font-mono text-[11px] text-gray-700 break-words">
                                                                                            {!! str_replace('.', '.<wbr>', e($m['mak'] ?: '-')) !!}
                                                                                        </p>
                                                                                    </td>
                                                                                    <td data-label="Nominal"
                                                                                        class="px-2 py-2.5 align-top text-right text-xs font-semibold text-gray-800 tabular-nums max-md:text-[13px]">
                                                                                        {{ $rp($m['nominal']) }}
                                                                                    </td>

                                                                                    {{-- Progres + aksi --}}
                                                                                    <td data-hp="kotak" class="px-2 py-2.5 align-top">
                                                                                        <p
                                                                                            class="inline-flex items-start gap-1.5 text-[11px] font-medium leading-snug {{ $tahapTampil === 'dikembalikan' ? 'text-red-600' : 'text-gray-600' }}">
                                                                                            <span
                                                                                                class="mt-[5px] h-1.5 w-1.5 shrink-0 rounded-full {{ $tahapDot($tahapTampil) }}"></span>
                                                                                            <span>{{ $tahapLabel[$tahapTampil] ?? $tahapTampil }}</span>
                                                                                        </p>

                                                                                        {{-- SPP / SPBy yang diinput saat Input SAKTI --}}
                                                                                        @if ($adaSpp)
                                                                                            <p class="mt-1.5 flex items-start gap-1.5 text-[11px] leading-snug">
                                                                                                <span
                                                                                                    class="shrink-0 rounded border px-1.5 py-px text-[10px] font-semibold {{ \App\Support\Warna::badge('dokumen', $spp->jenis_dokumen ?? 'SPP') }}">{{ $spp->jenis_dokumen ?? '-' }}</span>
                                                                                                <span
                                                                                                    class="font-mono text-gray-700 break-all">{{ $spp->nomor_spp_spby }}</span>
                                                                                            </p>
                                                                                        @endif

                                                                                        {{-- Pengajuan pengembalian yang menunggu keputusan --}}
                                                                                        @if ($pengajuan)
                                                                                            <div
                                                                                                class="mt-2 rounded-md border border-red-200 bg-red-50 px-2.5 py-1.5 text-[11px] leading-snug text-red-700 break-words">
                                                                                                <span class="font-semibold">Pengajuan pengembalian menunggu
                                                                                                    keputusan:</span>
                                                                                                {{ $pengajuan['alasan'] }}
                                                                                            </div>
                                                                                        @endif

                                                                                        {{-- Unit kerja: kirim memo ke Keuangan langsung dari sini --}}
                                                                                        @if ($bisaKirimUnit && in_array($tahap, ['draft', 'dikembalikan'], true) && $st === 'outstanding' && !$pengajuan)
                                                                                            <div class="mt-1.5">
                                                                                                <x-aksi-button varian="biru" :url="route('memo.kirim', $m['id'])"
                                                                                                    :konfirmasi="'Kirim memo ' . $m['nomor_memo'] . ' ke Keuangan? Kalau sudah dikirim, memonya nggak bisa diedit lagi, ya.'">
                                                                                                    <svg class="-ml-0.5 mr-1 inline-block h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" /></svg>
                                                                                                    Kirim ke Keuangan
                                                                                                </x-aksi-button>
                                                                                            </div>
                                                                                        @endif

                                                                                        @if ($bisaKelola)
                                                                                            {{-- Keputusan pengajuan --}}
                                                                                            @if ($pengajuan)
                                                                                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                                                                                    <x-aksi-button varian="hijau" :url="route('memo.pengajuan.putusan', $pengajuan['id'])" :fields="['setuju' => 1]"
                                                                                                        :konfirmasi="'Setujui pengajuan? Memo akan dikembalikan ke unit kerja' . (in_array($tahap, ['sakti', 'otp_ppk'], true) ? ' dan SAKTI dilepas' : '') . '.'">
                                                                                                        Setujui pengajuan
                                                                                                    </x-aksi-button>
                                                                                                    <x-aksi-button varian="merah" :url="route('memo.pengajuan.putusan', $pengajuan['id'])" :fields="['setuju' => 0]" prompt="catatan"
                                                                                                        :wajib="true" prompt-label="Catatan penolakan (wajib diisi):">
                                                                                                        Tolak pengajuan
                                                                                                    </x-aksi-button>
                                                                                                </div>
                                                                                            @endif

                                                                                            {{-- Aksi tahap (tetap tampil, juga saat ada pengajuan) --}}
                                                                                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                                                                                @if ($tahap === 'dikirim' || $tahap === 'sakti')
                                                                                                    @php $gerbang = $tahap === 'dikirim' ? 'K2' : 'K3'; $namaG = $tahap === 'dikirim' ? 'SPK' : 'PPK'; @endphp
                                                                                                    <x-aksi-button varian="hijau" :url="route('memo.verifikasi', $m['id'])" :fields="['gerbang' => $gerbang, 'lolos' => 1]"
                                                                                                        :konfirmasi="'Verifikasi ' . $namaG . ': lengkap dan sesuai?'">
                                                                                                        Lolos verifikasi {{ $namaG }}
                                                                                                    </x-aksi-button>
                                                                                                    <x-aksi-button varian="merah" :url="route('memo.verifikasi', $m['id'])" :fields="['gerbang' => $gerbang, 'lolos' => 0]"
                                                                                                        prompt="alasan" :wajib="true" :prompt-label="'Alasan tidak lolos verifikasi ' . $namaG . ' (wajib diisi). Memo akan dikembalikan ke unit kerja:'">
                                                                                                        Tidak lolos {{ $namaG }}
                                                                                                    </x-aksi-button>
                                                                                                @endif

@if ($tahap === 'ppspm' && $st === 'sakti')
    <x-aksi-button varian="merah" :url="route('memo.tarik-kembali', $m['id'])"
        prompt="alasan" :wajib="true"
        prompt-label="Alasan memo ditarik kembali ke unit (wajib diisi). SAKTI akan dilepas:">
        Tarik ke unit
    </x-aksi-button>
@endif

                                                                                                {{-- Input SAKTI: pilih SPP/SPBy + nomor --}}
                                                                                                @if ($tahap === 'lolos_spk')
                                                                                                    <x-sakti-nomor-button :url="route('memo.input-sakti', $m['id'])"
                                                                                                        :memo="$m['nomor_memo']" />
                                                                                                @endif

                                                                                                {{-- Koreksi jenis/nomor setelah SAKTI --}}
                                                                                                @if (in_array($tahap, ['sakti', 'otp_ppk', 'ppspm'], true))
                                                                                                    <x-sakti-nomor-button :ubah="true" label="Ubah nomor"
                                                                                                        :url="route('memo.ubah-nomor-sakti', $m['id'])"
                                                                                                        :memo="$m['nomor_memo']" :jenis="$spp->jenis_dokumen ?? 'SPP'"
                                                                                                        :nomor="$spp->nomor_spp_spby ?? ''" />
                                                                                                @endif

                                                                                                @if ($tahap === 'otp_ppk')
                                                                                                    <x-aksi-button varian="biru" :url="route('memo.selesai-otp', $m['id'])"
                                                                                                        konfirmasi="OTP PPK sudah beres? Habis ini memonya nggak bisa dikembalikan lagi, ya.">
                                                                                                        Selesai OTP
                                                                                                    </x-aksi-button>
                                                                                                @endif

                                                                                                @if ($tahap === 'ppspm' && $st === 'sakti')
                                                                                                    <form method="POST" action="{{ route('monitoring.status-massal') }}"
                                                                                                        class="js-aksi-form m-0 flex flex-wrap items-center gap-1.5"
                                                                                                        data-memo="{{ $m['nomor_memo'] }}"
                                                                                                        data-nominal="{{ $rp($m['nominal']) }}">
                                                                                                        @csrf
                                                                                                        <input type="hidden" name="status" value="sp2d">
                                                                                                        <input type="hidden" name="ids[]" value="{{ $m['id'] }}">
                                                                                                        <input type="date" name="tanggal" required
                                                                                                            max="{{ now()->toDateString() }}"
                                                                                                            value="{{ now()->toDateString() }}" title="Tanggal cair"
                                                                                                            aria-label="Tanggal cair"
                                                                                                            class="w-full min-w-0 border border-gray-200 rounded-md px-1.5 py-1 text-[11px] text-gray-600 focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none">
                                                                                                        <button type="submit"
                                                                                                            class="btn-utama inline-flex items-center rounded-md px-2.5 py-1 text-[11px] font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-300">
                                                                                                            Tandai cair (SP2D)
                                                                                                        </button>
                                                                                                    </form>
                                                                                                @endif
                                                                                            </div>
                                                                                        @endif

                                                                                        @if ($st === 'sp2d')
                                                                                            <p class="mt-2 text-[11px] font-semibold text-emerald-700">
                                                                                                Selesai
                                                                                                @if (!empty($m['tgl_sp2d']))
                                                                                                    <span class="font-normal text-gray-500 tabular-nums">&middot;
                                                                                                        {{ $m['tgl_sp2d']->translatedFormat('d M Y') }}</span>
                                                                                                @endif
                                                                                            </p>
                                                                                        @endif
                                                                                    </td>

                                                                                    {{-- Berkas Fisik: posisi disimpan sendiri, tidak terkait tahap memo --}}
                                                                                    <td data-label="Berkas fisik" class="px-2 py-2.5 align-top">
                                                                                        @php $berkas = $berkasPerMemo->get($m['id'], ''); @endphp
                                                                                        <select aria-label="Berkas fisik memo {{ $m['nomor_memo'] }}"
                                                                                            data-url="{{ route('memo.berkas-fisik', $m['id']) }}"
                                                                                            data-awal="{{ $berkas }}" data-memo="{{ $m['nomor_memo'] }}"
                                                                                            @disabled(!$bisaKelola) class="js-berkas w-full min-w-0 max-md:w-auto rounded-md border py-1 pl-1.5 pr-6 text-[11px] font-semibold cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 {{ \App\Support\Warna::badge('berkas', $berkas) }}">
                                                                                            <option value="" disabled @selected($berkas === '')>Belum diatur
                                                                                            </option>
                                                                                            @foreach (['Tim Keuangan', 'PPSPM', 'Unit'] as $o)
                                                                                                <option value="{{ $o }}" @selected($o === $berkas)>{{ $o }}</option>
                                                                                            @endforeach
                                                                                        </select>
                                                                                    </td>
                                                                                    {{-- Log --}}
                                                                                    <td data-label="Riwayat" class="pl-2 pr-4 py-2.5 align-top text-right">
                                                                                        <button type="button" data-key="{{ $m['nomor_memo'] }}"
                                                                                            data-target="{{ $logId }}" aria-expanded="false"
                                                                                            @disabled($logs->isEmpty())
                                                                                            class="js-log-toggle rounded-md border border-gray-200 bg-white px-2 py-1 text-[11px] font-semibold text-gray-600 hover:bg-gray-50 cursor-pointer disabled:opacity-40 disabled:cursor-default focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                                                                            Log <span
                                                                                                class="text-gray-400 tabular-nums">({{ $logs->count() }})</span>
                                                                                        </button>
                                                                                    </td>
                                                                                </tr>

                                                                                {{-- Riwayat memo (tersembunyi sampai Log diklik) --}}
                                                                                <tr id="{{ $logId }}" class="hidden">
                                                                                    <td colspan="8" class="bg-white px-4 py-4 sm:px-6">
                                                                                        <div class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                                                                                            <p
                                                                                                class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                                                                                                Riwayat</p>
                                                                                            <ul class="mt-3 space-y-3">
                                                                                                @foreach ($logs as $log)
                                                                                                    <li class="flex items-start gap-3">
                                                                                                        <span
                                                                                                            class="mt-2 h-2 w-2 shrink-0 rounded-full bg-gray-300"></span>
                                                                                                        <div class="min-w-0">
                                                                                                            <p class="text-sm font-medium text-gray-800">
                                                                                                                {{ $log['judul'] }}
                                                                                                            </p>
                                                                                                            @if (!empty($log['catatan']))
                                                                                                                <p class="mt-0.5 text-xs text-gray-600 break-words">
                                                                                                                    {{ $log['catatan'] }}
                                                                                                                </p>
                                                                                                            @endif
                                                                                                            <p class="mt-0.5 text-xs text-gray-500 tabular-nums">
                                                                                                                {{ $log['waktu']->translatedFormat('d M Y, H:i') }}
                                                                                                                @if (!empty($log['oleh']))
                                                                                                                    &middot; {{ $log['oleh'] }}
                                                                                                                @endif
                                                                                                            </p>
                                                                                                        </div>
                                                                                                    </li>
                                                                                                @endforeach
                                                                                            </ul>
                                                                                        </div>
                                                                                    </td>
                                                                                </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @else
            {{-- Belum ada memo: tampilkan keterangan, jangan biarkan halaman kosong --}}
            <section class="bg-white shadow-sm rounded-2xl border border-gray-100 px-4 py-10 sm:px-6 text-center">
                <h3 class="text-base font-bold text-gray-800">Belum ada memo yang bisa dipantau</h3>
                <p class="mt-1 text-sm text-gray-500">
                    Progres per unit bakal muncul setelah ada memo di menu Memorandum.
                </p>
            </section>
        @endif

    </div>

    {{-- Dialog konfirmasi pencairan (SP2D) --}}
    <dialog id="dlg-sp2d" aria-labelledby="dlg-sp2d-judul"
        class="m-auto w-[min(92vw,26rem)] rounded-2xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
        <div class="px-5 pt-5">
            <h3 id="dlg-sp2d-judul" class="text-base font-bold text-gray-900">Konfirmasi pencairan (SP2D)</h3>
            <dl class="mt-3 space-y-1.5 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Memo</dt>
                    <dd id="dlg-sp2d-memo" class="font-semibold text-gray-900 text-right break-all"></dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Nominal</dt>
                    <dd id="dlg-sp2d-nominal" class="font-semibold text-gray-900 tabular-nums"></dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Tanggal cair</dt>
                    <dd id="dlg-sp2d-tgl" class="font-semibold text-gray-900"></dd>
                </div>
            </dl>
            <p class="mt-3 text-xs text-gray-500">Status memo bakal jadi SP2D. Pastikan uangnya sudah benar-benar cair, ya.</p>
        </div>
        <div class="mt-4 flex justify-end gap-2 border-t border-gray-100 px-5 py-3">
            <button type="button" id="dlg-sp2d-batal"
                class="rounded-lg border border-gray-300 bg-white px-3.5 py-1.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">Batal</button>
            <button type="button" id="dlg-sp2d-ok"
                class="btn-utama rounded-lg px-3.5 py-1.5 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-300">Ya,
                tandai cair</button>
        </div>
    </dialog>

    {{-- Dialog konfirmasi perubahan posisi berkas fisik --}}
    <dialog id="dlg-berkas" aria-labelledby="dlg-berkas-judul"
        class="m-auto w-[min(92vw,26rem)] rounded-2xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-gray-900/50">
        <div class="px-5 pt-5">
            <h3 id="dlg-berkas-judul" class="text-base font-bold text-gray-900">Ubah posisi berkas fisik?</h3>
            <dl class="mt-3 space-y-1.5 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Memo</dt>
                    <dd id="dlg-berkas-memo" class="font-semibold text-gray-900 text-right break-all"></dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Dari</dt>
                    <dd id="dlg-berkas-dari" class="font-semibold text-gray-900"></dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-500">Ke</dt>
                    <dd id="dlg-berkas-ke" class="font-semibold text-gray-900"></dd>
                </div>
            </dl>
            <p class="mt-3 text-xs text-gray-500">Perubahan ini dicatat di Log memo beserta nama dan waktunya.</p>
        </div>
        <div class="mt-4 flex justify-end gap-2 border-t border-gray-100 px-5 py-3">
            <button type="button" id="dlg-berkas-batal"
                class="rounded-lg border border-gray-300 bg-white px-3.5 py-1.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">Batal</button>
            <button type="button" id="dlg-berkas-ok"
                class="btn-utama rounded-lg px-3.5 py-1.5 text-sm font-semibold text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-300">Ya,
                ubah</button>
        </div>
    </dialog>

{{-- Toast notifikasi: tetap tampil setelah reload lewat sessionStorage --}}
<script>
    (function () {
        function tampilToast(pesan, jenis) {
            const ok = jenis !== 'error';
            const el = document.createElement('div');
            el.setAttribute('role', ok ? 'status' : 'alert');
            el.className = 'fixed top-4 right-4 z-[100] max-w-sm rounded-xl border px-4 py-3 text-sm font-semibold shadow-lg transition-opacity duration-300 '
                + (ok ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                      : 'bg-red-50 text-red-700 border-red-200');
            el.textContent = pesan;
            document.body.appendChild(el);
            setTimeout(function () { el.style.opacity = '0'; }, 3500);
            setTimeout(function () { el.remove(); }, 4000);
        }
        window.tampilToast = tampilToast;

        // Tampilkan pesan yang ditinggalkan sebelum reload
        try {
            const raw = sessionStorage.getItem('toast.pending');
            if (raw) {
                sessionStorage.removeItem('toast.pending');
                const t = JSON.parse(raw);
                if (t && t.pesan) tampilToast(t.pesan, t.jenis);
            }
        } catch (e) { }
    })();
</script>

    <script>
        (function () {
            const S = window.sessionStorage;
            const K = { unit: 'mon.unit', log: 'mon.log', filter: 'mon.filter', scroll: 'mon.scroll' };
            const baca = (k, d) => { try { const v = JSON.parse(S.getItem(k)); return v === null ? d : v; } catch (e) { return d; } };
            const simpan = (k, v) => { try { S.setItem(k, JSON.stringify(v)); } catch (e) { } };
            const $ = (id) => document.getElementById(id);

            const unitBuka = new Set(baca(K.unit, []));
            const logBuka = new Set(baca(K.log, []));

            // ---------- Tombol "Selengkapnya" hanya bila teks terpotong (diukur saat panel terbuka)
            function ukurKegiatan(panel) {
                panel.querySelectorAll('.js-kegiatan').forEach(function (p) {
                    const t = p.parentElement.querySelector('.js-kegiatan-toggle');
                    if (!t) return;
                    const terpotong = p.classList.contains('kegiatan-clamp') && p.scrollHeight > p.clientHeight + 1;
                    const sedangBuka = !p.classList.contains('kegiatan-clamp');
                    t.classList.toggle('hidden', !(terpotong || sedangBuka));
                });
            }

            // ---------- Show / Hide unit
            function setUnit(btn, buka, catat) {
                const panel = document.getElementById(btn.dataset.target);
                if (!panel) return;
                panel.classList.toggle('hidden', !buka);
                btn.setAttribute('aria-expanded', buka ? 'true' : 'false');
                const label = btn.querySelector('.js-label');
                if (label) label.textContent = buka ? 'Hide' : 'Show';
                if (buka) ukurKegiatan(panel);
                if (catat) {
                    buka ? unitBuka.add(btn.dataset.key) : unitBuka.delete(btn.dataset.key);
                    simpan(K.unit, Array.from(unitBuka));
                }
            }
            // Semua klik/submit di bawah memakai delegasi (dipasang sekali di document),
            // jadi baris yang diganti setelah aksi tanpa reload tetap berfungsi.
            document.addEventListener('click', function (e) {
                const btn = e.target.closest('.js-unit-toggle');
                if (!btn) return;
                setUnit(btn, document.getElementById(btn.dataset.target).classList.contains('hidden'), true);
            });

            // ---------- Log memo
            function setLog(btn, buka, catat) {
                const row = document.getElementById(btn.dataset.target);
                if (!row) return;
                row.classList.toggle('hidden', !buka);
                btn.setAttribute('aria-expanded', buka ? 'true' : 'false');
                btn.classList.toggle('bg-gray-100', buka);
                if (catat) {
                    buka ? logBuka.add(btn.dataset.key) : logBuka.delete(btn.dataset.key);
                    simpan(K.log, Array.from(logBuka));
                }
            }
            document.addEventListener('click', function (e) {
                const b = e.target.closest('.js-log-toggle');
                if (!b) return;
                setLog(b, document.getElementById(b.dataset.target).classList.contains('hidden'), true);
            });

            // ---------- Kegiatan: Selengkapnya / Tutup
            document.addEventListener('click', function (e) {
                const t = e.target.closest('.js-kegiatan-toggle');
                if (!t) return;
                const p = t.parentElement.querySelector('.js-kegiatan');
                const ringkas = p.classList.toggle('kegiatan-clamp');
                t.textContent = ringkas ? 'Selengkapnya' : 'Tutup';
            });

            // ---------- Berkas Fisik: konfirmasi dulu, baru simpan (dicatat di Log)
            const warnaBerkas = {
                '': ['bg-gray-50', 'text-gray-700', 'border-gray-200'],
                'Tim Keuangan': ['bg-blue-50', 'text-blue-700', 'border-blue-200'],
                'PPSPM': ['bg-emerald-50', 'text-emerald-700', 'border-emerald-200'],
                'Unit': ['bg-gray-50', 'text-gray-700', 'border-gray-200'],
            };
            const semuaWarna = [].concat.apply([], Object.values(warnaBerkas));
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
            const dlgBerkas = $('dlg-berkas');
            let selBerkas = null;

            function warnai(sel) {
                sel.classList.remove.apply(sel.classList, semuaWarna);
                sel.classList.add.apply(sel.classList, warnaBerkas[sel.value] || warnaBerkas['']);
            }
            function batalBerkas() {
                if (selBerkas) { selBerkas.value = selBerkas.dataset.awal; warnai(selBerkas); }
                selBerkas = null;
            }
            function simpanBerkas() {
                const sel = selBerkas;
                if (!sel) return;
                fetch(sel.dataset.url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ posisi: sel.value }),
                }).then(function (r) {
                    if (!r.ok) throw new Error();
                            sel.dataset.awal = sel.value;
        warnai(sel);
        if (dlgBerkas && dlgBerkas.open) dlgBerkas.close();
        selBerkas = null;
        window.tampilToast('Berkas fisik memo ' + (sel.dataset.memo || '') + ' dipindah ke ' + sel.value + '.', 'ok');
        segarkan(sel.closest('.js-memo-row')).then(function (h) { // entri baru langsung muncul di Log, tanpa reload
            if (h.baris) catatTerakhir(h.baris, 'Berkas fisik dipindah ke ' + sel.value);
        });
    }).catch(function () {
        if (dlgBerkas && dlgBerkas.open) dlgBerkas.close();
        batalBerkas();
        window.tampilToast('Waduh, posisi berkas fisiknya gagal disimpan. Coba lagi, ya.', 'error');
    });
            }

            document.addEventListener('change', function (e) {
                const sel = e.target.closest('.js-berkas');
                if (!sel) return;
                {
                    selBerkas = sel;
                    const dari = sel.dataset.awal || 'Belum diatur';
                    if (!dlgBerkas || typeof dlgBerkas.showModal !== 'function') {
                        if (window.confirm('Ubah posisi berkas ' + sel.dataset.memo + ' dari ' + dari + ' ke ' + sel.value + '?')) simpanBerkas();
                        else batalBerkas();
                        return;
                    }
                    $('dlg-berkas-memo').textContent = sel.dataset.memo || '-';
                    $('dlg-berkas-dari').textContent = dari;
                    $('dlg-berkas-ke').textContent = sel.value;
                    $('dlg-berkas-ok').disabled = false;
                    dlgBerkas.showModal();
                }
            });

            if (dlgBerkas) {
                $('dlg-berkas-ok').addEventListener('click', function () {
                    this.disabled = true; // cegah klik ganda
                    simpanBerkas();
                });
                $('dlg-berkas-batal').addEventListener('click', function () { dlgBerkas.close(); batalBerkas(); });
                dlgBerkas.addEventListener('cancel', batalBerkas); // tombol Esc
            }

            // ---------- Filter
            const F = {
                cari: $('f-cari'), status: $('f-status'), tahap: $('f-tahap'),
                dok: $('f-dok'), pengajuan: $('f-pengajuan'), lama: $('f-lama'),
            };
            const adaFilter = !!F.cari;

            function nilaiFilter() {
                return {
                    cari: F.cari.value, status: F.status.value, tahap: F.tahap.value, dok: F.dok.value,
                    pengajuan: F.pengajuan.checked, lama: F.lama.checked,
                };
            }

            function terapkan() {
                const v = nilaiFilter();
                const q = v.cari.trim().toLowerCase();
                const aktif = !!(q || v.status || v.tahap || v.dok || v.pengajuan || v.lama);
                let total = 0, cocok = 0;

                document.querySelectorAll('.js-unit').forEach(function (unit) {
                    let n = 0;
                    unit.querySelectorAll('.js-memo-row').forEach(function (tr) {
                        const d = tr.dataset;
                        const ok = (!q || d.cari.indexOf(q) !== -1)
                            && (!v.status || d.status === v.status)
                            && (!v.tahap || d.tahap === v.tahap)
                            && (!v.dok || d.dok === v.dok)
                            && (!v.pengajuan || d.pengajuan === '1')
                            && (!v.lama || Number(d.umur) > 30);
                        const tetap = !ok && aktif && tetapTampil.has(d.id);
                        tr.classList.toggle('mon-luar-filter', tetap);
                        tr.hidden = !ok && !tetap;
                        const log = document.getElementById(d.log);
                        if (log) log.hidden = tr.hidden;
                        total++;
                        if (ok) { n++; cocok++; }
                        else if (tetap) n++;
                    });
                    unit.hidden = aktif && n === 0;
                    // Saat memfilter, buka unit yang punya hasil supaya langsung terlihat
                    if (aktif && n > 0) {
                        const btn = unit.querySelector('.js-unit-toggle');
                        if (btn) setUnit(btn, true, false);
                    }
                });

                $('f-info').textContent = !aktif
                    ? total + ' memo'
                    : (cocok === 0 ? 'Nggak ada memo yang cocok sama filternya.' : 'Menampilkan ' + cocok + ' dari ' + total + ' memo.');
                simpan(K.filter, v);
            }

            if (adaFilter) {
                const awal = baca(K.filter, null);
                if (awal) {
                    F.cari.value = awal.cari || ''; F.status.value = awal.status || ''; F.tahap.value = awal.tahap || '';
                    F.dok.value = awal.dok || ''; F.pengajuan.checked = !!awal.pengajuan; F.lama.checked = !!awal.lama;
                }
                // Dibuka dari notifikasi "Memo baru masuk" (?cari=nomor): langsung cari memo itu, filter lain dikosongkan
                const cariUrl = new URLSearchParams(location.search).get('cari');
                if (cariUrl) {
                    F.cari.value = cariUrl; F.status.value = ''; F.tahap.value = ''; F.dok.value = '';
                    F.pengajuan.checked = false; F.lama.checked = false;
                    const u = new URL(location.href); u.searchParams.delete('cari');
                    history.replaceState(history.state, '', u.pathname + u.search + u.hash);
                    setTimeout(function () {
                        terapkan();
                        const tr = document.querySelector('.js-memo-row:not([hidden])');
                        if (tr) lompatKe(tr.dataset.id); // buka unitnya, gulir ke baris, lalu sorot
                    }, 0);
                }
                let timer;
                F.cari.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { tetapTampil.clear(); terapkan(); }, 150); });
                [F.status, F.tahap, F.dok, F.pengajuan, F.lama].forEach(function (el) { el.addEventListener('change', function () { tetapTampil.clear(); terapkan(); }); });
                $('f-reset').addEventListener('click', function () {
                    F.cari.value = ''; F.pengajuan.checked = false; F.lama.checked = false;
                    // Dropdown memakai tampilan kustom (kotak cari) yang baru ikut berubah setelah event change
                    [F.status, F.tahap, F.dok].forEach(function (el) {
                        el.value = '';
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                    tetapTampil.clear();
                    terapkan();
                });
            }

            // ---------- Panel filter menempel di bawah topbar
            // Tinggi topbar diukur ulang tiap kali berubah (ResizeObserver). Hasil 0 (topbar belum
            // tergambar saat skrip jalan) diabaikan, supaya panel tidak berhenti di belakang topbar.
            const beku = $('filter-beku');
            const topbar = document.querySelector('.spj-topbar');
            const root = document.documentElement;
            function ukurBeku() {
                const t = topbar ? Math.round(topbar.getBoundingClientRect().height) : 0;
                root.style.setProperty('--mon-atas', (t >= 40 ? t : 64) + 'px');
                if (beku) root.style.setProperty('--mon-filter-h', beku.offsetHeight + 'px');
            }
            function cekMenempel() {
                if (!beku) return;
                const atas = parseFloat(getComputedStyle(root).getPropertyValue('--mon-atas')) || 64;
                const top = beku.getBoundingClientRect().top;
                // Ambang dua sisi supaya tidak berkedip saat tinggi panel berubah
                if (!beku.classList.contains('menempel') && top <= atas + 0.5) beku.classList.add('menempel');
                else if (beku.classList.contains('menempel') && top > atas + 2) beku.classList.remove('menempel');
            }
            if (beku) {
                ukurBeku();
                if (window.ResizeObserver) {
                    const ro = new ResizeObserver(function () { ukurBeku(); cekMenempel(); });
                    if (topbar) ro.observe(topbar);
                    ro.observe(beku);
                }
                window.addEventListener('load', ukurBeku);
                window.addEventListener('resize', ukurBeku);
                window.addEventListener('scroll', cekMenempel, { passive: true });
                cekMenempel();
            }

            // ---------- Simpan posisi scroll supaya halaman tidak lompat ke atas setelah aksi
            function simpanKonteks() { simpan(K.scroll, { y: window.scrollY, t: Date.now() }); }
            window.addEventListener('pagehide', simpanKonteks);

            // ---------- Dialog konfirmasi SP2D
            const dlg = $('dlg-sp2d');
            let formTertunda = null;
            const tglPanjang = (iso) => new Date(iso + 'T00:00:00')
                .toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

            function kirim() {
                if (!formTertunda) return;
                const f = formTertunda;
                formTertunda = null;
                if (dlg && dlg.open) dlg.close();
                kirimAjax(f.action, new FormData(f), f.closest('.js-memo-row'));
            }

            document.addEventListener('submit', function (e) {
                const f = e.target.closest('.js-aksi-form');
                if (!f) return;
                {
                    e.preventDefault();
                    const tgl = f.querySelector('[name="tanggal"]');
                    if (tgl && !tgl.value) { tgl.focus(); return; }
                    formTertunda = f;
                    if (!dlg || typeof dlg.showModal !== 'function') {
                        if (window.confirm('Tandai memo ' + (f.dataset.memo || '') + ' sudah cair (SP2D)?')) kirim();
                        return;
                    }
                    $('dlg-sp2d-memo').textContent = f.dataset.memo || '-';
                    $('dlg-sp2d-nominal').textContent = f.dataset.nominal || '-';
                    $('dlg-sp2d-tgl').textContent = tgl && tgl.value ? tglPanjang(tgl.value) : '-';
                    $('dlg-sp2d-ok').disabled = false;
                    dlg.showModal();
                }
            });

            if (dlg) {
                $('dlg-sp2d-ok').addEventListener('click', function () {
                    this.disabled = true; // cegah klik ganda
                    kirim();
                });
                $('dlg-sp2d-batal').addEventListener('click', function () { formTertunda = null; dlg.close(); });
                dlg.addEventListener('cancel', function () { formTertunda = null; });
            }

            // ---------- Aksi tanpa reload
            // Aksi dikirim di belakang layar, lalu halaman ini diambil ulang diam-diam dan
            // hanya bagian yang berubah (baris memo, log, ringkasan, progres unit) yang diganti.
            // Unit yang terbuka, filter, dan posisi scroll tetap; baris yang berubah disorot sebentar.
            const sibuk = new Set();

            function pesanDari(doc) {
                const fl = doc.getElementById('flash-data');
                if (fl && fl.dataset.success) return { pesan: fl.dataset.success, jenis: 'ok' };
                if (fl && fl.dataset.error) return { pesan: fl.dataset.error, jenis: 'error' };
                const gl = doc.getElementById('mon-galat');
                if (gl && gl.dataset.error) return { pesan: gl.dataset.error, jenis: 'error' };
                const al = doc.querySelector('main [role="alert"]');
                if (al && al.textContent.trim()) return { pesan: al.textContent.trim(), jenis: 'error' };
                return null;
            }

            // ---------- Jejak memo yang barusan diubah (bertahan sampai tab ditutup)
            const K_JEJAK = 'monitoring:jejak';
            const tetapTampil = new Set();
            let jejak = baca(K_JEJAK, []);
            if (!Array.isArray(jejak)) jejak = [];

            function jamSekarang(t) {
                return new Date(t).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            }

            function tandaiBaris() {
                document.querySelectorAll('tr.js-memo-row').forEach(function (tr) {
                    const i = jejak.findIndex(function (j) { return j.id === tr.dataset.id; });
                    tr.classList.toggle('mon-terakhir', i !== -1);
                    let tag = tr.querySelector('.mon-tag');
                    if (i === -1) { if (tag) tag.remove(); return; }
                    if (!tag) {
                        tag = document.createElement('span');
                        tag.className = 'mon-tag';
                        const sel = tr.querySelector('td');
                        if (sel) sel.appendChild(tag);
                    }
                    tag.textContent = (i === 0 ? 'Barusan diubah · ' : 'Diubah · ') + jamSekarang(jejak[i].t);
                    tag.classList.toggle('mon-tag-utama', i === 0);
                });
                gambarPanel();
            }

            function catatTerakhir(tr, aksi) {
                const nomor = (tr.querySelector('td p') || tr).textContent.replace(/\s+/g, '').trim();
                const uraian = ((tr.querySelector('.js-kegiatan') || {}).textContent || '').replace(/\s+/g, ' ').trim();
                jejak = jejak.filter(function (j) { return j.id !== tr.dataset.id; });
                jejak.unshift({ id: tr.dataset.id, nomor: nomor, uraian: uraian.slice(0, 70), aksi: aksi || '', t: Date.now() });
                jejak = jejak.slice(0, 8);
                simpan(K_JEJAK, jejak);
                tetapTampil.add(tr.dataset.id);
                if (adaFilter) terapkan();
                tandaiBaris();
                sorot(tr);
                const k = tr.getBoundingClientRect();
                const batas = beku ? beku.getBoundingClientRect().bottom : 70;
                if (k.top < batas + 8 || k.bottom > window.innerHeight - 20) tr.scrollIntoView({ block: 'center', behavior: 'smooth' });
            }

            function lompatKe(id) {
                const tr = document.querySelector('tr.js-memo-row[data-id="' + CSS.escape(id) + '"]');
                if (!tr) { window.tampilToast('Memonya nggak ada di daftar tahun ini.', 'error'); return; }
                if (tr.hidden) { tetapTampil.add(id); if (adaFilter) terapkan(); }
                const unit = tr.closest('.js-unit');
                const btn = unit && unit.querySelector('.js-unit-toggle');
                if (btn && document.getElementById(btn.dataset.target).classList.contains('hidden')) setUnit(btn, true, true);
                requestAnimationFrame(function () {
                    tr.scrollIntoView({ block: 'center', behavior: 'smooth' });
                    sorot(tr);
                });
                panelBuka(false);
            }

            const panel = document.createElement('div');
            panel.className = 'mon-jejak';
            panel.innerHTML = '<button type="button" class="mon-jejak-tombol" aria-expanded="false">'
                + '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
                + '<span>Barusan diubah</span><b class="mon-jejak-jml">0</b></button>'
                + '<div class="mon-jejak-isi" hidden><div class="mon-jejak-kepala"><span>Memo yang barusan kamu ubah</span>'
                + '<button type="button" class="mon-jejak-hapus">Bersihkan</button></div><ul></ul></div>';
            document.body.appendChild(panel);
            const tombolPanel = panel.querySelector('.mon-jejak-tombol');
            const isiPanel = panel.querySelector('.mon-jejak-isi');

            function panelBuka(buka) {
                isiPanel.hidden = !buka;
                tombolPanel.setAttribute('aria-expanded', buka ? 'true' : 'false');
            }

            function gambarPanel() {
                panel.classList.toggle('ada', jejak.length > 0);
                panel.querySelector('.mon-jejak-jml').textContent = jejak.length;
                const ul = panel.querySelector('ul');
                ul.innerHTML = '';
                jejak.forEach(function (j, i) {
                    const li = document.createElement('li');
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.innerHTML = '<span class="mon-jejak-no"></span><span class="mon-jejak-jam"></span><span class="mon-jejak-ur"></span><span class="mon-jejak-aksi"></span>';
                    b.querySelector('.mon-jejak-no').textContent = j.nomor;
                    b.querySelector('.mon-jejak-jam').textContent = (i === 0 ? 'Terbaru · ' : '') + jamSekarang(j.t);
                    b.querySelector('.mon-jejak-ur').textContent = j.uraian;
                    b.querySelector('.mon-jejak-aksi').textContent = j.aksi;
                    b.addEventListener('click', function () { lompatKe(j.id); });
                    li.appendChild(b);
                    ul.appendChild(li);
                });
            }

            tombolPanel.addEventListener('click', function () { panelBuka(isiPanel.hidden); });
            panel.querySelector('.mon-jejak-hapus').addEventListener('click', function () {
                jejak = []; simpan(K_JEJAK, jejak); tetapTampil.clear(); if (adaFilter) terapkan(); tandaiBaris(); panelBuka(false);
            });
            document.addEventListener('click', function (e) { if (!panel.contains(e.target)) panelBuka(false); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') panelBuka(false); });

            function sorot(tr) {
                if (!tr) return;
                tr.classList.add('mon-baru');
                setTimeout(function () { tr.classList.remove('mon-baru'); }, 2200);
            }

            function gantiBaris(baru, lama) {
                const logLama = document.getElementById(lama.dataset.log);
                const logBaru = baru.ownerDocument.getElementById(baru.dataset.log);
                const logTerbuka = logLama && !logLama.classList.contains('hidden');
                const tersembunyi = lama.hidden;
                const node = document.importNode(baru, true);
                node.hidden = tersembunyi;
                lama.replaceWith(node);
                if (logLama && logBaru) {
                    const nl = document.importNode(logBaru, true);
                    nl.id = node.dataset.log;
                    nl.hidden = tersembunyi;
                    logLama.replaceWith(nl);
                    if (logTerbuka) { const b = node.querySelector('.js-log-toggle'); if (b) setLog(b, true, false); }
                }
                const detail = node.closest('[id^="unit-detail-"]');
                if (detail && !detail.classList.contains('hidden')) ukurKegiatan(detail);
                tandaiBaris();
                return node;
            }

            async function segarkan(barisAktif) {
                const url = new URL(location.href);
                if (barisAktif && barisAktif.dataset.id) url.searchParams.set('baris', barisAktif.dataset.id);
                const r = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                if (!r.ok) throw new Error('muat');
                const doc = new DOMParser().parseFromString(await r.text(), 'text/html');
                const pesan = pesanDari(doc);

                // Ringkasan atas
                const ringBaru = doc.querySelector('section[aria-label="Ringkasan keseluruhan memo"]');
                const ringLama = document.querySelector('section[aria-label="Ringkasan keseluruhan memo"]');
                if (ringBaru && ringLama && ringBaru.innerHTML !== ringLama.innerHTML) ringLama.innerHTML = ringBaru.innerHTML;

                // Kepala tiap unit (angka progres), status buka/tutup dipertahankan
                const kepalaBaru = doc.querySelectorAll('.js-unit > .pu-grid');
                document.querySelectorAll('.js-unit > .pu-grid').forEach(function (lama, i) {
                    const baru = kepalaBaru[i];
                    if (!baru || baru.innerHTML === lama.innerHTML) return;
                    lama.innerHTML = baru.innerHTML;
                    const btn = lama.querySelector('.js-unit-toggle');
                    if (btn) setUnit(btn, !document.getElementById(btn.dataset.target).classList.contains('hidden'), false);
                });

                // Baris memo yang berubah
                let aktifBaru = null;
                doc.querySelectorAll('tr.js-memo-row').forEach(function (baru) {
                    const lama = document.querySelector('tr.js-memo-row[data-id="' + CSS.escape(baru.dataset.id) + '"]');
                    if (!lama) return;
                    const logLama = document.getElementById(lama.dataset.log);
                    const logBaru = doc.getElementById(baru.dataset.log);
                    const sama = baru.outerHTML.replace(/\s+hidden(="")?/, '') === lama.outerHTML.replace(/\s+hidden(="")?/, '')
                        && (!logBaru || !logLama || logBaru.innerHTML === logLama.innerHTML);
                    const node = sama ? lama : gantiBaris(baru, lama);
                    if (barisAktif && baru.dataset.id === barisAktif.dataset.id) aktifBaru = node;
                    else if (!sama) sorot(node);
                });
                if (adaFilter) terapkan();
                return { baris: aktifBaru, pesan: pesan };
            }

            async function kirimAjax(url, data, baris) {
                const kunci = url;
                if (sibuk.has(kunci)) return;
                sibuk.add(kunci);
                if (baris) baris.classList.add('mon-proses');
                try {
                    // redirect: 'manual' -> pesan flash tetap di sesi dan ikut terbaca saat baris diambil ulang
                    const r = await fetch(url, {
                        method: 'POST', body: data, credentials: 'same-origin', redirect: 'manual',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                    });
                    const dialihkan = r.type === 'opaqueredirect';
                    let p = null;
                    if (!dialihkan) {
                        p = pesanDari(new DOMParser().parseFromString(await r.text(), 'text/html'));
                    }
                    const hasil = await segarkan(baris);
                    p = p || hasil.pesan || ((dialihkan || r.ok) ? { pesan: 'Sip, sudah diperbarui.', jenis: 'ok' } : { pesan: 'Waduh, aksinya gagal. Coba lagi, ya.', jenis: 'error' });
                    window.tampilToast(p.pesan, p.jenis);
                    if (hasil.baris) catatTerakhir(hasil.baris, p.jenis === 'ok' ? p.pesan : null);
                } catch (e) {
                    window.tampilToast('Koneksinya lagi bermasalah. Coba lagi, ya.', 'error');
                } finally {
                    sibuk.delete(kunci);
                    if (baris && baris.isConnected) baris.classList.remove('mon-proses');
                    document.querySelectorAll('.js-aksi').forEach(function (b) { b.disabled = false; });
                }
            }

            // Tombol komponen aksi-button di halaman ini dikirim lewat fetch (lihat komponen aksi-button)
            window.aksiAjax = function (url, fields, btn) {
                const fd = new FormData();
                fd.append('_token', csrf || '');
                Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
                return kirimAjax(url, fd, btn.closest('.js-memo-row'));
            };

            // Form di dialog (Input SAKTI / Ubah nomor) di dalam baris memo
            document.addEventListener('submit', function (e) {
                const f = e.target;
                if (!(f instanceof HTMLFormElement) || f.classList.contains('js-aksi-form')) return;
                const baris = f.closest('.js-memo-row');
                if (!baris || (f.method || '').toLowerCase() !== 'post') return;
                e.preventDefault();
                const d = f.closest('dialog');
                if (d && d.open) d.close();
                kirimAjax(f.action, new FormData(f), baris);
            });

            // ---------- Pulihkan keadaan setelah halaman dimuat ulang
            document.querySelectorAll('.js-unit-toggle').forEach(function (b) { if (unitBuka.has(b.dataset.key)) setUnit(b, true, false); });
            document.querySelectorAll('.js-log-toggle').forEach(function (b) { if (logBuka.has(b.dataset.key)) setLog(b, true, false); });
            if (adaFilter) terapkan();
            tandaiBaris();

            const sc = baca(K.scroll, null);
            if (sc && Date.now() - sc.t < 15000) {
                requestAnimationFrame(function () { window.scrollTo(0, sc.y); });
            }
            try { S.removeItem(K.scroll); } catch (e) { }
        })();
    </script>

    <style>
        /* Baris yang baru berubah (aksi tanpa reload) disorot sebentar */
        @keyframes mon-sorot { 0% { background-color: rgb(219 234 254); } 100% { background-color: transparent; } }
        tr.mon-baru > td { animation: mon-sorot 2.2s ease-out; }
        tr.mon-proses { opacity: .55; pointer-events: none; transition: opacity .2s; }

        /* Panel filter beku */
        .mon-filter-beku { position: sticky; top: var(--mon-atas, 64px); z-index: 20; background: #fff; padding-top: 6px; transition: box-shadow .25s ease; }
        .mon-filter-beku.menempel { padding-top: 8px; padding-bottom: 8px; box-shadow: 0 10px 18px -14px rgb(15 23 42 / .35); border-bottom: 1px solid rgb(241 245 249); }
        /* Saat menempel: ringkas, label kolom disembunyikan (placeholder & nilai dropdown tetap terlihat) */
        .mon-filter-beku.menempel #filter-bar { padding: 6px 8px; row-gap: 6px; align-items: center; }
        .mon-filter-beku.menempel #filter-bar label[for] { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
        .mon-filter-beku.menempel #filter-bar > label { padding-bottom: 0; align-self: center; }
        .mon-filter-beku.menempel #f-info { margin-top: 4px; }
        @media (min-width: 640px) {
            .mon-filter-beku.menempel #filter-bar { flex-wrap: nowrap; }
            .mon-filter-beku.menempel #filter-bar > div { flex: 1 1 9rem !important; min-width: 0; max-width: 16rem !important; }
            .mon-filter-beku.menempel #filter-bar > div:first-child { flex: 2 1 12rem !important; max-width: 22rem !important; }
            .mon-filter-beku.menempel #filter-bar > label { white-space: nowrap; }
        }
        tr.js-memo-row { scroll-margin-top: calc(var(--mon-atas, 64px) + var(--mon-filter-h, 120px) + 12px); }
        tr.mon-proses > td:first-child { background-image: linear-gradient(90deg, rgb(191 219 254) 0, rgb(191 219 254) 3px, transparent 3px); }
        tr.mon-proses > td:first-child::after { content: 'Lagi diproses…'; display: block; margin-top: 4px; font-size: 10px; font-weight: 600; color: rgb(37 99 235); }

        /* Memo yang barusan diubah: garis biru di kiri + label waktu */
        tr.mon-terakhir > td { background-color: rgb(239 246 255 / .55); }
        tr.mon-terakhir > td:first-child { box-shadow: inset 3px 0 0 rgb(147 197 253); }
        tr.mon-terakhir:has(.mon-tag-utama) > td:first-child { box-shadow: inset 4px 0 0 rgb(37 99 235); }
        .mon-tag { display: inline-flex; margin-top: 4px; border-radius: 999px; background: rgb(219 234 254); color: rgb(29 78 216); padding: 1px 8px; font-size: 10px; font-weight: 600; white-space: nowrap; }
        .mon-tag-utama { background: rgb(37 99 235); color: #fff; }
        tr.mon-luar-filter > td { opacity: .8; }
        tr.mon-luar-filter .mon-tag::after { content: ' · di luar filter'; font-weight: 500; }

        /* Panel "Barusan diubah" */
        .mon-jejak { position: fixed; right: 16px; bottom: calc(16px + env(safe-area-inset-bottom)); z-index: 30; display: none; flex-direction: column; align-items: flex-end; gap: 8px; }
        .mon-jejak.ada { display: flex; }
        .mon-jejak-tombol { order: 2; display: inline-flex; align-items: center; gap: 8px; border-radius: 999px; background: rgb(37 99 235); color: #fff; padding: 9px 14px; font-size: 12px; font-weight: 600; box-shadow: 0 10px 25px -10px rgb(37 99 235 / .7); cursor: pointer; transition: transform .2s; }
        .mon-jejak-tombol:hover { transform: translateY(-1px); }
        .mon-jejak-tombol svg { width: 16px; height: 16px; }
        .mon-jejak-jml { min-width: 20px; border-radius: 999px; background: #fff; color: rgb(37 99 235); padding: 0 6px; font-size: 11px; text-align: center; }
        .mon-jejak-isi { order: 1; width: min(340px, calc(100vw - 32px)); max-height: 60vh; overflow: auto; border-radius: 16px; border: 1px solid rgb(226 232 240); background: #fff; box-shadow: 0 20px 40px -18px rgb(15 23 42 / .35); animation: gerak-muncul .25s var(--gerak-kurva, ease-out); }
        .mon-jejak-kepala { position: sticky; top: 0; display: flex; justify-content: space-between; align-items: center; gap: 8px; background: #fff; border-bottom: 1px solid rgb(241 245 249); padding: 10px 14px; font-size: 12px; font-weight: 600; color: rgb(30 41 59); }
        .mon-jejak-hapus { font-size: 11px; font-weight: 500; color: rgb(100 116 139); cursor: pointer; }
        .mon-jejak-hapus:hover { color: rgb(220 38 38); }
        .mon-jejak ul { padding: 4px; }
        .mon-jejak li button { display: grid; grid-template-columns: 1fr auto; gap: 1px 8px; width: 100%; text-align: left; border-radius: 10px; padding: 8px 10px; cursor: pointer; }
        .mon-jejak li button:hover { background: rgb(239 246 255); }
        .mon-jejak-no { font-size: 12px; font-weight: 600; color: rgb(15 23 42); font-variant-numeric: tabular-nums; }
        .mon-jejak-jam { font-size: 11px; color: rgb(37 99 235); font-weight: 600; }
        .mon-jejak-ur, .mon-jejak-aksi { grid-column: 1 / -1; font-size: 11px; color: rgb(100 116 139); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .mon-jejak-aksi { color: rgb(71 85 105); }
        .mon-jejak-aksi:empty, .mon-jejak-ur:empty { display: none; }

        /* Kegiatan: tampil 2 baris, sisanya lewat "Selengkapnya" */
        .kegiatan-clamp {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* Tombol utama: gradasi biru yang sama dengan "Kirim ke Keuangan" di halaman memo */
        .btn-utama {
            background-image: var(--ui-grad);
            background-color: var(--ui-biru);
            border: 1px solid transparent;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .1), 0 4px 12px -4px var(--ui-biru-bayang);
            transition: background .15s, box-shadow .15s, transform .05s;
            cursor: pointer;
        }

        .btn-utama:hover {
            background-image: var(--ui-grad-hover);
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .1), 0 6px 14px -4px rgba(37, 99, 235, .45);
        }

        .btn-utama:active {
            transform: translateY(1px);
        }

        .btn-utama:disabled {
            opacity: .6;
            cursor: default;
        }

        /* ===== Progres per unit: baris unit dengan 6 kolom (di layar kecil menumpuk) ===== */
        .pu-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: .5rem;
        }

        @media (min-width: 768px) {
            .pu-grid {
                grid-template-columns: minmax(0, 2fr) 4rem minmax(0, 2.5fr) minmax(0, 1.6fr) minmax(0, 1.5fr) 5rem;
                gap: 1rem;
                align-items: center;
            }
        }

        .pu-head {
            display: none;
        }

        @media (max-width: 767.98px) {
            .pu-grid:not(.pu-head) {
                grid-template-columns: minmax(0, 1fr) auto;
                gap: .375rem .75rem;
                align-items: center;
            }

            .pu-grid:not(.pu-head)> :nth-child(2) { display: none; }
            .pu-grid:not(.pu-head)> :nth-child(3) { grid-column: 1 / -1; }
            .pu-grid:not(.pu-head)> :nth-child(5) { text-align: right; }
            .pu-grid:not(.pu-head)> :nth-child(6) { grid-column: 2; grid-row: 1; }
        }

        @media (min-width: 768px) {
            .pu-head {
                display: grid;
            }
        }
    </style>
</x-app-layout>