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
                        <a href="{{ route('kinerja.index', ['tampil' => 'kegiatan', 'tahun' => $tahun]) }}" class="font-medium text-blue-700 hover:underline">Lengkapi tag IKU</a>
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

    {{-- Per sasaran: SK dijajar 4 kolom, tiap SK berisi kartu IKU --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($sasaran as $s)
            <section class="flex flex-col rounded-2xl border border-slate-200 bg-slate-50/60">
                <header class="px-4 pb-3 pt-4">
                    <div class="flex items-center gap-2">
                        <span class="rounded-md bg-blue-600 px-2 py-0.5 text-xs font-bold text-white">{{ $s->kode }}</span>
                        <span class="text-xs text-slate-500">{{ $s->iku->count() }} IKU</span>
                    </div>
                    <h3 class="mt-2 line-clamp-4 text-sm font-semibold leading-snug text-slate-900" title="{{ $s->nama }}">{{ $s->nama }}</h3>
                </header>
                <div class="grid flex-1 grid-cols-1 gap-3 px-3 pb-3">
                    @foreach ($s->iku as $i)
                        @include('kinerja._baris-iku', [
                            'nomor' => $i->nomor,
                            'judul' => $i->nama,
                            'target' => $i->target ?: null,
                            'r' => $ringkasanBaris((string) $i->id),
                        ])
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    @unless ($batasiUnit)
        <section class="rounded-2xl border border-slate-200 bg-slate-50/60">
            <header class="px-4 pb-3 pt-4">
                <h3 class="text-sm font-semibold text-slate-900">Di luar IKU</h3>
                <p class="mt-0.5 text-xs text-slate-500">Memo yang tidak terhubung ke IKU mana pun.</p>
            </header>
            <div class="grid grid-cols-1 gap-3 px-3 pb-3 sm:grid-cols-2 xl:grid-cols-4">
                @include('kinerja._baris-iku', ['judul' => 'Non-IKU', 'sub' => 'Kegiatan di luar IKU', 'r' => $ringkasanBaris('non')])
                @include('kinerja._baris-iku', ['judul' => 'Belum bertag', 'sub' => 'Perlu dilengkapi', 'r' => $belum, 'peringatan' => true])
            </div>
        </section>
    @endunless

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