@php
    $rp = fn($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    // Versi ringkas agar muat di kartu sempit: 1.250.000 -> Rp 1,25 jt
    $rpRingkas = function ($n) {
        $n = (int) $n;
        foreach ([[1000000000000, 'T'], [1000000000, 'M'], [1000000, 'jt']] as [$batas, $satuan]) {
            if ($n >= $batas) {
                return 'Rp ' . rtrim(rtrim(number_format($n / $batas, 2, ',', '.'), '0'), ',') . ' ' . $satuan;
            }
        }
        return 'Rp ' . number_format($n, 0, ',', '.');
    };

    $per = $data['per'];
    $ringkasanBaris = fn(string $kunci) => $per[$kunci] ?? ['jumlah' => 0, 'realisasi' => 0, 'proses' => 0, 'baris' => collect()];
    $belum = $ringkasanBaris('belum');

    // Proporsi realisasi vs dalam proses
    $totalSemua = (int) $data['total_realisasi'] + (int) $data['total_proses'];
    $pctReal = $totalSemua > 0 ? (int) round($data['total_realisasi'] / $totalSemua * 100) : 0;

    // Serapan per bulan (dari memo, ditumpuk per unit)
    $serapan = $serapanBulan ?? ['bulan' => [], 'unit' => []];
    $adaSerapan = collect($serapan['unit'])->flatMap(fn($u) => $u['nilai'])->sum() > 0;
@endphp

<div class="space-y-5">
    {{-- Ringkasan utama --}}
    @php
        $paguTotal = (int) collect($anggaranUnit ?? [])->sum('pagu');
        $realUnitTotal = (int) collect($anggaranUnit ?? [])->sum('realisasi');
    @endphp
    <section class="grid grid-cols-1 divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200 bg-white md:divide-x md:divide-y-0 {{ $batasiUnit ? 'md:grid-cols-3' : 'md:grid-cols-4' }}">
        <div class="px-5 py-4">
            <p class="text-sm text-slate-500">Pagu {{ $batasiUnit ? 'unit Anda' : 'seluruh unit' }}</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums tracking-tight text-slate-900">{{ $rp($paguTotal) }}</p>
            <p class="mt-1 text-xs text-slate-500">
                @if ($paguTotal > 0)
                    Sisa {{ $rp($paguTotal - $realUnitTotal) }}
                @else
                    Belum ada data pagu
                @endif
            </p>
        </div>
        <div class="px-5 py-4">
            <p class="text-sm text-slate-500">Realisasi (SP2D)</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums tracking-tight text-slate-900">{{ $rp($data['total_realisasi']) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $pctReal }}% dari total memo</p>
        </div>
        <div class="px-5 py-4">
            <p class="text-sm text-slate-500">Dalam proses</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums tracking-tight text-slate-900">{{ $rp($data['total_proses']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Outstanding + SAKTI</p>
        </div>
        @unless ($batasiUnit)
            <div class="px-5 py-4">
                <p class="text-sm text-slate-500">Memo belum bertag IKU</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums tracking-tight {{ $belum['jumlah'] ? 'text-red-600' : 'text-slate-900' }}">{{ $belum['jumlah'] }} memo</p>
                <p class="mt-1 text-xs text-slate-500">
                    @if ($belum['jumlah'])
                        <a href="#di-luar-iku" class="font-medium text-blue-700 hover:underline">Lengkapi tag IKU</a>
                    @else
                        Semua memo sudah bertag
                    @endif
                </p>
            </div>
        @endunless
    </section>

    {{-- Anggaran unit --}}
    @if (!empty($anggaranUnit))
        <section class="rounded-2xl border border-slate-200 bg-white">
            <header class="px-5 pt-4">
                <h3 class="text-sm font-semibold text-slate-900">Anggaran {{ $batasiUnit ? 'unit Anda' : 'per unit' }}</h3>
                <p class="mt-0.5 text-xs text-slate-500">Persentase = realisasi dibanding pagu.</p>
            </header>
            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($anggaranUnit as $u)
                    @php
                        $p = $u['pagu'] > 0 ? min(100, (int) round($u['realisasi'] / $u['pagu'] * 100)) : 0;
                        $chip = 'bg-slate-100 text-slate-700';
                        $bar = 'bg-blue-600';
                    @endphp
                    <div class="rounded-xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="truncate text-sm font-semibold text-slate-900" title="{{ $u['unit'] }}">{{ $u['unit'] }}</p>
                            <span class="shrink-0 rounded-md px-1.5 py-0.5 text-xs font-semibold tabular-nums {{ $chip }}">{{ $p }}%</span>
                        </div>
                        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $bar }}" style="width: {{ $p }}%"></div>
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

    {{-- Serapan per bulan --}}
    @if ($adaSerapan)
        <section class="rounded-2xl border border-slate-200 bg-white">
            <header class="px-5 pt-4">
                <h3 class="text-sm font-semibold text-slate-900">Serapan per bulan {{ $tahun }}</h3>
                <p class="mt-0.5 text-xs text-slate-500">Rp juta, ditumpuk per unit. Kegiatan lintas bulan dihitung di bulan mulai.</p>
            </header>
            <div class="relative h-72 p-4"><canvas id="chart-serapan"></canvas></div>
        </section>
    @endif

    {{-- Rekonsiliasi SAKTI --}}
    @if ($sakti)
        @php $pctTerlacak = $sakti['realisasi'] > 0 ? (int) round($data['total_realisasi'] / $sakti['realisasi'] * 100) : 0; @endphp
        <section class="rounded-2xl border border-slate-200 bg-white px-5 py-4">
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

    @if ($sasaran->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-600">
            {{ $batasiUnit ? 'Belum ada IKU untuk unit Anda' : 'Belum ada master IKU' }} pada tahun {{ $tahun }}.
        </div>
    @endif

    {{-- Per sasaran: tiap SK = kotak folder berukuran sama. Klik kotak -> kartu IKU-nya terbuka selebar baris di bawahnya --}}
    @php
        $svgFolderTutup = 'M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z';
        $svgFolderBuka = 'M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 00-1.883 2.542l.857 6a2.25 2.25 0 002.227 1.932H19.05a2.25 2.25 0 002.227-1.932l.857-6a2.25 2.25 0 00-1.883-2.542m-16.5 0V6A2.25 2.25 0 016 3.75h3.879a1.5 1.5 0 011.06.44l2.122 2.12a1.5 1.5 0 001.06.44H18A2.25 2.25 0 0120.25 9v.776';
    @endphp
    @if ($sasaran->isNotEmpty())
        <div x-data="{ buka: [] }" @sk-buka.window="buka = @js(array_merge($sasaran->pluck('id')->all(), ['non', 'belum']))" @sk-tutup.window="buka = []" class="space-y-3">
            <div class="flex items-center gap-3 px-1 text-xs">
                <span class="font-semibold text-slate-700">{{ $sasaran->count() }} sasaran</span>
                <span class="text-slate-300">|</span>
                <button type="button" class="font-medium text-slate-600 hover:underline" @click="$dispatch('sk-buka')">Buka semua</button>
                <button type="button" class="font-medium text-slate-600 hover:underline" @click="$dispatch('sk-tutup')">Tutup semua</button>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4" style="grid-auto-flow: dense">
                @foreach ($sasaran as $s)
                    @php $jumlahKeg = $s->iku->sum(fn($i) => $kegPerIku->get((string) $i->id, collect())->count()); @endphp

                    {{-- Kotak folder --}}
                    <button type="button" @click="buka.includes({{ $s->id }}) ? buka = buka.filter(i => i !== {{ $s->id }}) : buka.push({{ $s->id }})"
                        :aria-expanded="buka.includes({{ $s->id }})"
                        :class="buka.includes({{ $s->id }}) ? 'border-blue-400 bg-blue-50/60 ring-2 ring-blue-100' : 'border-slate-200 bg-white hover:border-slate-300 hover:shadow-sm'"
                        style="min-height: 10rem" class="flex flex-col rounded-2xl border p-4 text-left transition focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100">
                        <div class="flex items-center gap-2">
                            <svg class="h-7 w-7 shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                <path x-show="!buka.includes({{ $s->id }})" stroke-linecap="round" stroke-linejoin="round" d="{{ $svgFolderTutup }}"/>
                                <path x-show="buka.includes({{ $s->id }})" x-cloak stroke-linecap="round" stroke-linejoin="round" d="{{ $svgFolderBuka }}"/>
                            </svg>
                            <span class="rounded-md bg-blue-600 px-2 py-0.5 text-xs font-bold text-white">{{ $s->kode }}</span>
                            <svg class="ml-auto h-4 w-4 shrink-0 text-slate-400 transition-transform" :class="buka.includes({{ $s->id }}) ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                        </div>
                        <h3 class="mt-3 line-clamp-3 text-sm font-semibold leading-snug text-slate-900" title="{{ $s->nama }}">{{ $s->nama }}</h3>
                        <p class="mt-auto pt-3 text-xs text-slate-500">{{ $s->iku->count() }} IKU · {{ $jumlahKeg }} kegiatan</p>
                    </button>

                    {{-- Isi folder: selebar baris, muncul di bawah baris kotak yang diklik --}}
                    <div x-show="buka.includes({{ $s->id }})" x-cloak style="grid-column: 1 / -1"
                        class="rounded-2xl border border-blue-200 bg-slate-50/70 p-3">
                        <div class="flex items-start gap-2 px-1 pb-3 pt-1">
                            <span class="mt-0.5 rounded-md bg-blue-600 px-2 py-0.5 text-xs font-bold text-white">{{ $s->kode }}</span>
                            <h3 class="min-w-0 flex-1 text-sm font-semibold leading-snug text-slate-900">{{ $s->nama }}</h3>
                            <button type="button" @click="buka = buka.filter(i => i !== {{ $s->id }})" class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50">Tutup</button>
                        </div>
                        <div class="grid grid-cols-1 items-start gap-3">
                            @foreach ($s->iku as $i)
                                @include('kinerja._baris-iku', [
                                    'nomor' => $i->nomor,
                                    'judul' => $i->nama,
                                    'target' => $i->target ?: null,
                                    'r' => $ringkasanBaris((string) $i->id),
                                    'kegiatan' => $kegPerIku->get((string) $i->id, collect()),
                                    'lebar' => true,
                                ])
                            @endforeach
                        </div>
                    </div>
                @endforeach

                {{-- Folder di luar sasaran: Non-IKU dan Belum bertag --}}
                @foreach ([
                    'non' => ['kode' => 'Non-IKU', 'nama' => 'Kegiatan di luar IKU', 'sub' => 'Memo yang tidak terhubung ke IKU mana pun.', 'peringatan' => false],
                    'belum' => ['kode' => 'Belum bertag', 'nama' => 'Perlu dilengkapi tag IKU-nya', 'sub' => 'Kegiatan dan memo yang belum ditentukan IKU-nya.', 'peringatan' => true],
                ] as $kunciLuar => $meta)
                    @php
                        $rLuar = $perLuar[$kunciLuar] ?? ['jumlah' => 0, 'realisasi' => 0, 'proses' => 0, 'baris' => collect()];
                        $kegLuar = $kegPerIku->get($kunciLuar, collect());
                        $tampilLuar = $kunciLuar === 'non' || $kegLuar->isNotEmpty() || $rLuar['jumlah'] > 0;
                        $kid = "'" . $kunciLuar . "'";
                    @endphp
                    @if ($tampilLuar)
                        <button type="button" @if ($kunciLuar === 'belum') id="di-luar-iku" @endif
                            @click="buka.includes({{ $kid }}) ? buka = buka.filter(i => i !== {{ $kid }}) : buka.push({{ $kid }})"
                            :aria-expanded="buka.includes({{ $kid }})"
                            :class="buka.includes({{ $kid }}) ? 'border-blue-400 bg-blue-50/60 ring-2 ring-blue-100' : 'border-slate-200 bg-white hover:border-slate-300 hover:shadow-sm'"
                            style="min-height: 10rem" class="flex flex-col rounded-2xl border p-4 text-left transition focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100">
                            <div class="flex items-center gap-2">
                                <svg class="h-7 w-7 shrink-0 {{ $meta['peringatan'] ? 'text-red-400' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                                    <path x-show="!buka.includes({{ $kid }})" stroke-linecap="round" stroke-linejoin="round" d="{{ $svgFolderTutup }}"/>
                                    <path x-show="buka.includes({{ $kid }})" x-cloak stroke-linecap="round" stroke-linejoin="round" d="{{ $svgFolderBuka }}"/>
                                </svg>
                                <span class="rounded-md px-2 py-0.5 text-xs font-bold {{ $meta['peringatan'] ? 'bg-red-50 text-red-600' : 'bg-slate-600 text-white' }}">{{ $meta['kode'] }}</span>
                                <svg class="ml-auto h-4 w-4 shrink-0 text-slate-400 transition-transform" :class="buka.includes({{ $kid }}) ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                            </div>
                            <h3 class="mt-3 line-clamp-3 text-sm font-semibold leading-snug text-slate-900">{{ $meta['nama'] }}</h3>
                            <p class="mt-auto pt-3 text-xs text-slate-500">{{ $kegLuar->count() }} kegiatan · {{ $rLuar['jumlah'] }} memo</p>
                        </button>

                        <div x-show="buka.includes({{ $kid }})" x-cloak style="grid-column: 1 / -1"
                            class="rounded-2xl border border-blue-200 bg-slate-50/70 p-3">
                            <div class="flex items-start gap-2 px-1 pb-3 pt-1">
                                <span class="mt-0.5 rounded-md px-2 py-0.5 text-xs font-bold {{ $meta['peringatan'] ? 'bg-red-50 text-red-600' : 'bg-slate-600 text-white' }}">{{ $meta['kode'] }}</span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-semibold leading-snug text-slate-900">{{ $meta['nama'] }}</h3>
                                    <p class="text-xs text-slate-500">{{ $meta['sub'] }}</p>
                                </div>
                                <button type="button" @click="buka = buka.filter(i => i !== {{ $kid }})" class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50">Tutup</button>
                            </div>
                            @include('kinerja._baris-iku', [
                                'judul' => $meta['kode'],
                                'sub' => $meta['nama'],
                                'r' => $rLuar,
                                'peringatan' => $meta['peringatan'],
                                'kegiatan' => $kegLuar,
                                'lebar' => true,
                            ])
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    <p class="flex items-start gap-2 px-1 text-xs leading-relaxed text-slate-500">
        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
        <span>
            Realisasi = memo berstatus SP2D. Dalam proses = outstanding dan SAKTI (di SAKTI status bisa kembali ke outstanding).
            Memo batal tidak dihitung. Tahun agenda mengikuti tanggal mulai, tahun memo mandiri mengikuti tanggal memo.
        </span>
    </p>
</div>

@if ($adaSerapan)
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            var warna = ['#2563eb', '#10b981', '#f59e0b', '#6366f1', '#ef4444', '#14b8a6', '#8b5cf6', '#ec4899'];
            var juta = function (v) { return Number(v).toLocaleString('id-ID', { maximumFractionDigits: 0 }); };

            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.color = '#64748b';

            new Chart(document.getElementById('chart-serapan'), {
                type: 'bar',
                data: {
                    labels: @json($serapan['bulan']),
                    datasets: @json($serapan['unit']).map(function (u, i) {
                        return {
                            label: u.unit,
                            data: u.nilai.map(function (n) { return n / 1e6; }),
                            backgroundColor: warna[i % warna.length],
                            borderRadius: 4,
                            maxBarThickness: 36
                        };
                    })
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { stacked: true, grid: { display: false }, border: { display: false } },
                        y: { stacked: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { callback: juta } }
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 16 } },
                        tooltip: {
                            callbacks: {
                                label: function (c) {
                                    return c.dataset.label + '  Rp ' + c.parsed.y.toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
                                }
                            }
                        }
                    }
                }
            });
        })();
    </script>
@endif