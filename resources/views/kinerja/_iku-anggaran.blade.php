@php
    $rp = fn($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $per = $data['per'];
    $ringkasanBaris = fn(string $kunci) => $per[$kunci] ?? ['jumlah' => 0, 'realisasi' => 0, 'proses' => 0, 'baris' => collect()];
    $belum = $ringkasanBaris('belum');

    // Serapan per bulan (dari memo, ditumpuk per unit)
    $serapan = $serapanBulan ?? ['bulan' => [], 'unit' => []];
    $adaSerapan = collect($serapan['unit'])->flatMap(fn($u) => $u['nilai'])->sum() > 0;
@endphp

<div class="space-y-4">
    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-white md:divide-x md:divide-y-0 {{ $batasiUnit ? 'md:grid-cols-2' : 'md:grid-cols-3' }}">
        <div class="flex items-center gap-3 px-4 py-3.5">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">Realisasi (SP2D)</p>
                <p class="text-xl font-bold tabular-nums text-slate-900">{{ $rp($data['total_realisasi']) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 px-4 py-3.5">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
            <div>
                <p class="text-xs font-medium text-slate-500">Dalam proses (outstanding + SAKTI)</p>
                <p class="text-xl font-bold tabular-nums text-slate-900">{{ $rp($data['total_proses']) }}</p>
            </div>
        </div>
        @unless ($batasiUnit)
            <div class="flex items-center gap-3 px-4 py-3.5">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $belum['jumlah'] ? 'bg-red-50 text-red-600' : 'bg-slate-100 text-slate-500' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3zM6 6h.008v.008H6V6z"/></svg>
                </span>
                <div>
                    <p class="text-xs font-medium text-slate-500">Memo belum bertag IKU</p>
                    <p class="text-xl font-bold tabular-nums {{ $belum['jumlah'] ? 'text-red-600' : 'text-slate-900' }}">{{ $belum['jumlah'] }} memo</p>
                </div>
            </div>
        @endunless
    </div>

    {{-- Anggaran unit --}}
    @if (!empty($anggaranUnit))
        <section class="rounded-xl border border-slate-200 bg-white">
            <header class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Anggaran {{ $batasiUnit ? 'unit Anda' : 'per unit' }}</h3>
            </header>
            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($anggaranUnit as $u)
                    @php $p = $u['pagu'] > 0 ? min(100, (int) round($u['realisasi'] / $u['pagu'] * 100)) : 0; @endphp
                    <div class="rounded-xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $u['unit'] }}</p>
                            <span class="text-xs font-bold tabular-nums {{ $p >= 80 ? 'text-emerald-600' : ($p >= 40 ? 'text-amber-600' : 'text-slate-500') }}">{{ $p }}%</span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-blue-500" style="width: {{ $p }}%"></div>
                        </div>
                        <dl class="mt-3 space-y-1 text-xs">
                            <div class="flex justify-between"><dt class="text-slate-500">Pagu</dt><dd class="font-semibold tabular-nums text-slate-800">{{ $rp($u['pagu']) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Realisasi</dt><dd class="font-semibold tabular-nums text-emerald-700">{{ $rp($u['realisasi']) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Sisa</dt><dd class="font-semibold tabular-nums text-slate-800">{{ $rp($u['pagu'] - $u['realisasi']) }}</dd></div>
                        </dl>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Serapan per bulan --}}
    @if ($adaSerapan)
        <section class="rounded-xl border border-slate-200 bg-white">
            <header class="border-b border-slate-200 px-4 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Serapan per bulan {{ $tahun }}</h3>
                <p class="mt-0.5 text-xs text-slate-500">Rp juta, ditumpuk per unit. Kegiatan lintas bulan dihitung di bulan mulai.</p>
            </header>
            <div class="relative h-72 p-4"><canvas id="chart-serapan"></canvas></div>
        </section>
    @endif

    @if ($sakti)
        <div class="flex items-start gap-2.5 rounded-xl border border-blue-100 bg-blue-50/60 px-4 py-2.5 text-sm text-slate-700">
            <svg class="mt-0.5 h-4 w-4 shrink-0 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
            <p>
                Realisasi SAKTI per {{ $sakti['per_tanggal']->translatedFormat('d M Y') }}:
                <b>{{ $rp($sakti['realisasi']) }}</b>. Yang terlacak ke kegiatan di aplikasi ini (SP2D):
                <b>{{ $rp($data['total_realisasi']) }}</b>
                @if ($sakti['realisasi'] > 0)
                    ({{ round($data['total_realisasi'] / $sakti['realisasi'] * 100) }}%)
                @endif
                . Selisihnya wajar: SAKTI mencatat semua belanja, termasuk yang tidak lewat aplikasi ini.
            </p>
        </div>
    @endif

    @if ($sasaran->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-600">
            {{ $batasiUnit ? 'Belum ada IKU untuk unit Anda' : 'Belum ada master IKU' }} pada tahun {{ $tahun }}.
        </div>
    @endif

    {{-- Per sasaran: IKU sebagai grid kartu --}}
    @foreach ($sasaran as $s)
        <section class="rounded-xl border border-slate-200 bg-slate-50/50">
            <header class="flex items-center gap-3 px-4 py-3">
                <span class="shrink-0 rounded-md bg-blue-600 px-2 py-0.5 text-xs font-bold tracking-wide text-white">{{ $s->kode }}</span>
                <h3 class="min-w-0 flex-1 text-sm font-semibold leading-snug text-slate-900">{{ $s->nama }}</h3>
                <span class="hidden shrink-0 text-xs text-slate-500 sm:inline">{{ $s->iku->count() }} IKU</span>
            </header>
            <div class="grid grid-cols-1 gap-3 px-4 pb-4 md:grid-cols-2 xl:grid-cols-3">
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

    @unless ($batasiUnit)
        <section class="rounded-xl border border-slate-200 bg-slate-50/50">
            <header class="px-4 py-3">
                <h3 class="text-sm font-semibold text-slate-900">Di luar IKU</h3>
            </header>
            <div class="grid grid-cols-1 gap-3 px-4 pb-4 md:grid-cols-2">
                @include('kinerja._baris-iku', ['judul' => 'Non-IKU', 'sub' => 'Kegiatan di luar IKU', 'r' => $ringkasanBaris('non')])
                @include('kinerja._baris-iku', ['judul' => 'Belum bertag', 'sub' => 'Perlu dilengkapi', 'r' => $belum, 'peringatan' => true])
            </div>
        </section>
    @endunless

    <p class="px-1 text-xs leading-relaxed text-slate-500">
        Realisasi = memo berstatus SP2D. Dalam proses = outstanding dan SAKTI (di SAKTI status bisa kembali ke outstanding).
        Memo batal tidak dihitung. Tahun agenda mengikuti tanggal mulai, tahun memo mandiri mengikuti tanggal memo.
    </p>
</div>

@if ($adaSerapan)
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            var warna = ['#0b6580', '#10b981', '#f59e0b', '#6366f1', '#ef4444', '#14b8a6', '#8b5cf6', '#ec4899'];
            var juta = function (v) { return Number(v).toLocaleString('id-ID', { maximumFractionDigits: 0 }); };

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
                            maxBarThickness: 40
                        };
                    })
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { stacked: true, grid: { display: false } },
                        y: { stacked: true, grid: { color: '#f1f5f9' }, ticks: { callback: juta } }
                    },
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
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