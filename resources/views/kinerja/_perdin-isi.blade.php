{{--
    Isi tab Rekap Perdin Pegawai (KPI, peringkat, grafik, tabel). Dirender di halaman dan, saat filter periode
    diganti, diambil ulang lewat fetch (header X-Perdin-Isi) lalu ditukar tanpa muat ulang halaman.
    Data dari KinerjaController::rekapPerdin().
--}}
@php
    $rk = $rekapPerdin;
    $periode = $rk['periode'];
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
    $bulanPanjang = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $top = $daftar->take(10)->values();
    $rataBiaya = $daftar->count() ? (int) round($rk['totalBiaya'] / $daftar->count()) : 0;
    $adaFilter = $periode['bulan'] || $periode['dariStr'] || $periode['sampaiStr'];

    // Ikon garis (Heroicons outline 24px)
    $ikon = [
        'orang' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
        'koper' => 'M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0',
        'kalender' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
        'uang' => 'M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z',
    ];
    $svg = fn($d, $kelas = 'h-4 w-4') => '<svg class="' . $kelas . '" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="' . $d . '"/></svg>';
@endphp
<div class="space-y-5" data-periode="{{ $periode['label'] }}">
    {{-- KPI --}}
    <section class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 shadow-sm lg:grid-cols-4">
        @foreach ([
            ['ikon' => $ikon['orang'], 'label' => 'Pegawai yang perdin', 'nilai' => $daftar->count() . ' orang',
                'sub' => $daftar->where('status', 'PNS')->count() . ' PNS · ' . $daftar->where('status', '!=', 'PNS')->count() . ' Non PNS'],
            ['ikon' => $ikon['koper'], 'label' => 'Perjalanan dinas', 'nilai' => $rk['jumlahPerjalanan'] . ' perjalanan',
                'sub' => 'dari ' . $rk['jumlahAgenda'] . ' agenda'],
            ['ikon' => $ikon['kalender'], 'label' => 'Total hari dinas', 'nilai' => number_format($rk['totalHari'], 0, ',', '.') . ' hari',
                'sub' => $daftar->count() ? 'rata-rata ' . number_format($rk['totalHari'] / $daftar->count(), 1, ',', '.') . ' hari / pegawai' : '–'],
            ['ikon' => $ikon['uang'], 'label' => 'Total biaya perdin', 'nilai' => $rpRingkas($rk['totalBiaya']),
                'sub' => 'rata-rata ' . $rpRingkas($rataBiaya) . ' / pegawai', 'judul' => $rp($rk['totalBiaya'])],
        ] as $k)
            <div class="min-w-0 bg-white px-4 py-4 sm:px-5">
                <p class="flex items-center gap-2 truncate text-xs font-medium text-slate-500">
                    {!! $svg($k['ikon'], 'h-4 w-4 shrink-0 text-blue-600') !!}{{ $k['label'] }}
                </p>
                <p class="mt-2 truncate text-xl font-semibold tabular-nums tracking-tight text-slate-900" title="{{ $k['judul'] ?? $k['nilai'] }}">{{ $k['nilai'] }}</p>
                <p class="mt-1 truncate text-[11px] text-slate-500">{{ $k['sub'] }}</p>
            </div>
        @endforeach
    </section>

    @if ($daftar->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-14 text-center text-sm text-slate-500">
            Belum ada perjalanan dinas pada periode {{ $periode['label'] }}.
        </div>
    @else
        {{-- Grafik + peringkat --}}
        <section class="grid grid-cols-1 gap-5 lg:grid-cols-5">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-3">
                <header class="px-5 pt-4">
                    <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-900"><span class="h-4 w-1 shrink-0 rounded-full bg-orange-500" aria-hidden="true"></span>Perjalanan dinas per bulan {{ $tahun }}</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Batang: jumlah perjalanan. Garis: biaya (Rp juta).@if ($adaFilter) Hanya periode {{ $periode['label'] }}.@endif</p>
                </header>
                <div class="relative h-72 px-4 pt-4"><canvas id="chart-perdin-bulan" role="img" aria-label="Grafik perjalanan dinas per bulan"></canvas></div>
                <p class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 px-4 pb-3.5 pt-2 text-[11px] text-slate-600"><span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-blue-500"></span>Jumlah perjalanan</span><span class="inline-flex items-center gap-1.5"><span class="h-0.5 w-3.5 rounded-full bg-slate-900"></span>Biaya</span></p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                <header class="px-5 pt-4">
                    <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-900"><span class="h-4 w-1 shrink-0 rounded-full bg-orange-500" aria-hidden="true"></span>10 pegawai dengan biaya terbesar</h3>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $periode['label'] }} · biaya, jumlah perdin, dan hari dinas.</p>
                </header>
                <ol class="divide-y divide-slate-100 px-5 pb-2 pt-1">
                    @foreach ($top as $i => $p)
                        <li class="flex items-center gap-3 py-2.5">
                            <span @class([
                                'grid h-6 w-6 shrink-0 place-items-center rounded-full text-[11px] font-semibold tabular-nums',
                                'bg-blue-600 text-white' => $i < 3,
                                'bg-slate-100 text-slate-500' => $i >= 3,
                            ])>{{ $i + 1 }}</span>
                            <x-avatar :user="$p['user']" :nama="$p['nama']" class="h-8 w-8 text-[10px]" />
                            <div class="min-w-0 flex-1">
                                <div class="flex items-baseline justify-between gap-2">
                                    <p class="truncate text-xs font-medium text-slate-800" title="{{ $p['nama'] }}">{{ $p['nama'] }}</p>
                                    <p class="shrink-0 text-xs font-semibold tabular-nums text-slate-900" title="{{ $rp($p['biaya']) }}">{{ $rpRingkas($p['biaya']) }}</p>
                                </div>
                                <div class="mt-1 flex h-1.5 w-full overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                    <div class="h-full bg-emerald-500" style="width: {{ round($p['realisasi'] / $maksBiaya * 100, 1) }}%"></div>
                                    <div class="h-full bg-amber-500" style="width: {{ round(($p['biaya'] - $p['realisasi']) / $maksBiaya * 100, 1) }}%"></div>
                                </div>
                                <p class="mt-1 flex gap-3 text-[10px] text-slate-500">
                                    <span class="inline-flex items-center gap-1">{!! $svg($ikon['koper'], 'h-3 w-3 text-slate-400') !!}{{ $p['jumlah'] }} perdin</span>
                                    <span class="inline-flex items-center gap-1">{!! $svg($ikon['kalender'], 'h-3 w-3 text-slate-400') !!}{{ $p['hari'] }} hari</span>
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- Tabel pegawai --}}
        <section x-data="{ q: '', status: '',
                cocok(t, s) { const k = this.q.trim().toLowerCase(); return (!k || k.split(/\s+/).every((w) => t.includes(w))) && (!this.status || s === this.status); } }"
            class="overflow-visible rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div>
                    <h3 class="flex items-center gap-2 text-base font-semibold text-slate-900"><span class="h-4 w-1 shrink-0 rounded-full bg-orange-500" aria-hidden="true"></span>Rekap per pegawai</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Klik baris untuk melihat detail perjalanan dinasnya.</p>
                </div>
                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                    <label class="relative w-full sm:w-72">
                        <span class="sr-only">Cari pegawai</span>
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                        <input type="search" x-model="q" placeholder="Cari nama, NIP, jabatan, kegiatan, tujuan…"
                            class="w-full rounded-lg border border-gray-200 py-2.5 pl-9 pr-3 text-sm hover:border-gray-300 focus:border-blue-300 focus:outline-none focus:ring-[3px] focus:ring-blue-500/10">
                    </label>
                    <div class="w-full sm:w-44">
                        <select x-model="status" aria-label="Status kepegawaian" class="js-searchable" data-allow-empty="1" data-placeholder="Semua status">
                            <option value="">Semua status</option>
                            <option value="PNS">PNS</option>
                            <option value="Non PNS">Non PNS</option>
                        </select>
                    </div>
                    <button type="button" @click="$dispatch('pg-tutup')" class="h-[42px] rounded-lg border border-gray-200 bg-white px-3 text-sm font-medium text-slate-600 hover:bg-slate-50">Tutup semua</button>
                </div>
            </header>

            <div class="hidden border-b border-slate-100 bg-slate-50/70 px-5 py-2 text-[10px] font-semibold uppercase tracking-wide text-slate-400 md:grid"
                style="grid-template-columns: minmax(0,1fr) 5.5rem 5rem 13rem 1rem; gap: 1.25rem">
                <span>Pegawai</span><span class="text-right">Perdin</span><span class="text-right">Hari</span><span>Biaya</span><span></span>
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
                        $pns = $pg['status'] === 'PNS';
                    @endphp
                    <div x-data="{ buka: false }" @pg-tutup.window="buka = false" x-show="cocok(@js($teks), @js($pg['status']))">
                        <button type="button" @click="buka = !buka" :aria-expanded="buka"
                            :class="buka ? 'bg-slate-50' : 'hover:bg-slate-50/80'"
                            class="pg-grid w-full px-5 py-3.5 text-left transition focus:outline-none focus-visible:ring-4 focus-visible:ring-inset focus-visible:ring-blue-100">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-avatar :user="$pg['user']" :src="$pg['user']?->profile_photo_url" :nama="$pg['nama']"
                                    class="h-10 w-10 text-xs ring-1 ring-slate-200" />
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900" title="{{ $pg['nama'] }}">{{ $pg['nama'] }}</p>
                                    <p class="mt-0.5 flex min-w-0 items-center gap-1.5 text-[11px] text-slate-500">
                                        <span class="shrink-0 rounded border px-1.5 py-px text-[10px] font-semibold {{ \App\Support\Warna::badge('pegawai', $pns ? 'pns' : 'non_pns') }}">{{ $pg['status'] }}</span>
                                        @if ($pg['jabatan'])<span class="truncate">{{ $pg['jabatan'] }}</span>@endif
                                    </p>
                                </div>
                            </div>
                            <div class="pg-sel md:text-right"><span class="pg-label">Perdin</span><b class="text-base font-semibold tabular-nums text-slate-900">{{ $pg['jumlah'] }}</b><span class="text-[11px] text-slate-500"> kali</span></div>
                            <div class="pg-sel md:text-right"><span class="pg-label">Hari</span><b class="text-base font-semibold tabular-nums text-slate-900">{{ $pg['hari'] }}</b><span class="text-[11px] text-slate-500"> hari</span></div>
                            <div class="pg-sel min-w-0">
                                <span class="pg-label">Biaya</span>
                                <p class="text-sm font-semibold tabular-nums text-slate-900" title="{{ $rp($pg['biaya']) }}">{{ $rpRingkas($pg['biaya']) }}</p>
                                <div class="mt-1 flex h-1.5 w-full overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                    <div class="h-full bg-emerald-500" style="width: {{ $lebarReal }}%"></div>
                                    <div class="h-full bg-amber-500" style="width: {{ max(0, $lebar - $lebarReal) }}%"></div>
                                </div>
                            </div>
                            <svg class="hidden h-4 w-4 text-slate-400 transition-transform md:block" :class="buka ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                        </button>

                        <div x-show="buka" x-cloak class="space-y-3 border-t border-slate-100 bg-slate-50/70 px-5 py-4">
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                @if ($pg['nip'])
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white px-2.5 py-1 ring-1 ring-inset ring-slate-200">NIP <b class="font-semibold text-slate-800">{{ $pg['nip'] }}</b></span>
                                @endif
                                @if ($pg['unit_kerja'])
                                    <span class="inline-flex items-center rounded-lg bg-white px-2.5 py-1 ring-1 ring-inset ring-slate-200">{{ $pg['unit_kerja'] }}</span>
                                @endif
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-white px-2.5 py-1 ring-1 ring-inset ring-slate-200"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Sudah SP2D <b class="font-semibold text-slate-800">{{ $rp($pg['realisasi']) }}</b></span>
                                @if ($pg['biaya'] > $pg['realisasi'])
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-white px-2.5 py-1 ring-1 ring-inset ring-slate-200"><span class="h-2 w-2 rounded-full bg-amber-500"></span>Belum SP2D <b class="font-semibold text-slate-800">{{ $rp($pg['biaya'] - $pg['realisasi']) }}</b></span>
                                @endif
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
                                                    @if ($b['nomor_memo'])
                                                        <span class="mt-0.5 block text-[11px] text-slate-500">{{ $b['nomor_memo'] }}</span>
                                                    @else
                                                        <span class="mt-0.5 block text-[11px] italic text-slate-400">Belum bernomor</span>
                                                    @endif
                                                    @if ($b['gabungan'])
                                                        <span class="mt-0.5 block text-[10px] text-slate-500" title="Agenda ini nyusul ke memo gabungan perdin Jakarta; nomor memo mengikuti agenda induk">Memo gabungan Jakarta</span>
                                                    @endif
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
            <p class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-b-2xl border-t border-slate-100 px-5 py-2.5 text-[11px] text-slate-500">
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Sudah SP2D</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-500"></span>Belum SP2D</span>
                <span>Periode perdin mengikuti tanggal mulai.</span>
            </p>
        </section>
    @endif
</div>

{{-- Data grafik, dibaca window.perdinGrafik() di _perdin.blade.php --}}
<script type="application/json" id="perdin-data">@json(['jumlah' => $rk['perBulan']['jumlah'], 'biaya' => $rk['perBulan']['biaya']])</script>
