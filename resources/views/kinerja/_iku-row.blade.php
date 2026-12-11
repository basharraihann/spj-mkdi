{{--
    Mode fokus satu IKU di tab IKU dan Anggaran (muncul setelah kartu IKU di grid diklik, IKU lain disembunyikan).
    Isi: angka anggaran, chart serapan per bulan IKU ini saja, memo belum SP2D, dan grid kegiatan.
    Tombol tutup / Esc / pil "Semua IKU" kembali ke daftar; pil SK lain pindah IKU.

    Variabel: $kunci (id IKU / 'non' / 'belum'), $kode, $judul, $target (opsional), $sasaranLabel (opsional),
              $r (ringkasan memo), $kegiatan (koleksi surat), $peringatan (opsional).
    Dari induk: $rp, $rpRingkas, $tahun, $grandTotal, $anggaranSurat. State Alpine kartu unit: aktif, tutupIku().
--}}
@php
    $real = (int) ($r['realisasi'] ?? 0);
    $proses = (int) ($r['proses'] ?? 0);
    $jumlahMemo = (int) ($r['jumlah'] ?? 0);
    $total = $real + $proses;
    $porsi = $grandTotal > 0 ? round($total / $grandTotal * 100, 1) : 0;
    $peringatan = ($peringatan ?? false) && ($jumlahMemo > 0 || $kegiatan->isNotEmpty());
    $target = $target ?? null;
    $jumlahKeg = $kegiatan->count();
    $kegSelesai = $kegiatan->filter(function ($s) {
        $p = $s->disposisi->where('ikut', 0);
        return $p->isNotEmpty() && $p->every(fn($d) => $d->selesai_at);
    })->count();

    $baris = collect($r['baris'] ?? []);
    $outRows = $baris->where('status', '!=', 'sp2d')->values();
    $labelOut = ['sakti' => 'SAKTI', 'outstanding' => 'Outstanding'];
    $warnaOut = array_map(fn($w) => $w['badge'], \App\Support\Warna::PETA['status']);

    $sakti = (int) $baris->where('status', 'sakti')->sum('nominal');
    $bagian = [
        ['label' => 'SP2D', 'nilai' => $real, 'dot' => \App\Support\Warna::dot('status', 'sp2d')],
        ['label' => 'SAKTI', 'nilai' => $sakti, 'dot' => \App\Support\Warna::dot('status', 'sakti')],
        ['label' => 'Outstanding', 'nilai' => max(0, $proses - $sakti), 'dot' => \App\Support\Warna::dot('status', 'outstanding')],
    ];

    // Serapan per bulan khusus IKU ini (untuk chart mode fokus)
    $seri = ['sp2d' => array_fill(0, 12, 0), 'sakti' => array_fill(0, 12, 0), 'outstanding' => array_fill(0, 12, 0)];
    foreach ($baris->filter(fn($b) => !empty($b['bulan'])) as $b) {
        $k = in_array($b['status'], ['sp2d', 'sakti'], true) ? $b['status'] : 'outstanding';
        $seri[$k][$b['bulan'] - 1] += (int) $b['nominal'];
    }
    $perBulan = array_map(fn($a, $b, $c) => $a + $b + $c, $seri['sp2d'], $seri['sakti'], $seri['outstanding']);
    $adaChart = array_sum($perBulan) > 0;
    $namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $puncak = $adaChart ? array_search(max($perBulan), $perBulan) : null;
    $bulanAktif = count(array_filter($perBulan));
@endphp

<div x-show="aktif === '{{ $kunci }}'" x-cloak
    class="gerak-tumpuk space-y-4 border-t border-slate-100 px-4 pb-5 pt-4 sm:px-6">
    {{-- Angka anggaran IKU ini --}}
    <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-slate-200 bg-slate-200 text-xs sm:grid-cols-4">
        @foreach ($bagian as $b)
            <div class="bg-white px-3 py-2.5 sm:px-4">
                <dt class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full {{ $b['dot'] }}"></span>{{ $b['label'] }}</dt>
                <dd class="mt-0.5 truncate text-sm font-semibold tabular-nums text-slate-900" title="{{ $rp($b['nilai']) }}">{{ $rp($b['nilai']) }}</dd>
            </div>
        @endforeach
        <div class="bg-white px-3 py-2.5 sm:px-4">
            <dt class="text-slate-500">Total anggaran</dt>
            <dd class="mt-0.5 truncate text-sm font-semibold tabular-nums text-slate-900" title="{{ $rp($total) }}">{{ $rp($total) }}</dd>
        </div>
    </dl>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-5">
        {{-- Chart serapan per bulan IKU ini --}}
        <section class="flex min-w-0 flex-col rounded-xl border border-slate-200 bg-white lg:col-span-3">
            <header class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1 border-b border-slate-100 px-4 py-2.5">
                <h5 class="text-xs font-semibold text-slate-900">Serapan per bulan {{ $tahun }} <span class="font-normal text-slate-400">(Rp juta)</span></h5>
                @if ($adaChart)
                    <p class="text-[11px] text-slate-500">Tertinggi <b class="font-semibold text-slate-700">{{ $namaBulan[$puncak] }}</b> · {{ $bulanAktif }} bulan ada memo</p>
                @endif
            </header>
            <div class="relative h-56 px-3 pt-3">
                @if ($adaChart)
                    <canvas data-iku-chart="{{ $kunci }}" data-seri='@json($seri)' aria-label="Grafik serapan per bulan {{ $kode }}" role="img"></canvas>
                @else
                    <div class="grid h-full place-items-center rounded-lg border border-dashed border-slate-200 text-sm text-slate-400">Belum ada memo buat IKU ini.</div>
                @endif
            </div>
            <p class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1 px-4 pb-3 pt-2 text-[11px] text-slate-600">
                @foreach ($bagian as $b)
                    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ $b['dot'] }}"></span>{{ $b['label'] }}</span>
                @endforeach
            </p>
        </section>

        {{-- Memo belum SP2D --}}
        <section class="flex min-w-0 flex-col rounded-xl border border-slate-200 bg-white lg:col-span-2">
            <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-2.5">
                <h5 class="text-xs font-semibold text-slate-900">Memo belum SP2D <span class="font-normal text-slate-400">({{ $outRows->count() }})</span></h5>
                @if ($outRows->isNotEmpty())
                    <span class="text-xs font-semibold tabular-nums text-amber-700">{{ $rp($outRows->sum('nominal')) }}</span>
                @endif
            </header>
            @if ($outRows->isNotEmpty())
                <ul class="max-h-72 flex-1 divide-y divide-slate-100 overflow-y-auto text-xs">
                    @foreach ($outRows as $b)
                        <li class="flex items-start gap-3 px-4 py-2.5">
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium leading-snug text-slate-800">{{ $b['uraian'] ?: '(tanpa uraian)' }}</span>
                                <span class="mt-0.5 block text-[11px] text-slate-500">{{ $b['sumber'] }}@if ($b['nomor']) · {{ $b['nomor'] }}@endif</span>
                            </span>
                            <span class="shrink-0 text-right">
                                <span class="block font-semibold tabular-nums text-slate-900">{{ $rp($b['nominal']) }}</span>
                                <span class="mt-0.5 inline-block rounded-full px-2 py-0.5 text-[10px] font-medium {{ $warnaOut[$b['status']] ?? 'bg-slate-100 text-slate-600' }}">{{ $labelOut[$b['status']] ?? $b['status'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="flex items-center gap-2 px-4 py-4 text-xs text-slate-500">
                    <svg class="h-4 w-4 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ $jumlahMemo ? 'Mantap, semua memo sudah SP2D.' : 'Belum ada memo buat IKU ini.' }}
                </p>
            @endif
        </section>
    </div>

    {{-- Kegiatan: grid, karena satu IKU bisa punya banyak kegiatan --}}
    <section class="rounded-xl border border-slate-200 bg-white">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-2.5">
            <h5 class="text-xs font-semibold text-slate-900">Kegiatan <span class="font-normal text-slate-400">({{ $jumlahKeg }})</span></h5>
            @if ($jumlahKeg)
                <span class="flex items-center gap-3 text-[11px] text-slate-500">
                    {{ $kegSelesai }} dari {{ $jumlahKeg }} selesai
                    <button type="button" @click="$dispatch('keg-buka')" class="font-medium text-blue-700 hover:underline">Buka semua</button>
                    <button type="button" @click="$dispatch('keg-tutup')" class="font-medium text-slate-600 hover:underline">Tutup</button>
                </span>
            @endif
        </header>
        @if ($jumlahKeg)
            <div class="grid grid-cols-1 items-start gap-3 p-3 2xl:grid-cols-2">
                @foreach ($kegiatan as $s)
                    @include('kinerja._kegiatan-item', ['s' => $s, 'pilih' => false])
                @endforeach
            </div>
        @else
            <p class="px-4 py-4 text-xs text-slate-400">Belum ada kegiatan di tahun {{ $tahun }}.</p>
        @endif
    </section>
</div>
