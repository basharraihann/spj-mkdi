{{--
    Satu baris IKU di tab IKU dan Anggaran. Anggaran IKU langsung terlihat (nominal + batang perbandingan);
    klik baris untuk membuka memo yang belum SP2D dan daftar kegiatannya.

    Variabel: $kode (label badge), $judul, $target (opsional), $r (ringkasan memo), $kegiatan (koleksi surat),
              $teks (teks pencarian), $peringatan (opsional).
    Dari induk: $rp, $rpRingkas, $tahun, $maksAnggaran, $grandTotal, $anggaranSurat.
--}}
@php
    $real = (int) ($r['realisasi'] ?? 0);
    $proses = (int) ($r['proses'] ?? 0);
    $jumlahMemo = (int) ($r['jumlah'] ?? 0);
    $total = $real + $proses;
    $pctReal = $total > 0 ? (int) round($real / $total * 100) : 0;
    $porsi = $grandTotal > 0 ? round($total / $grandTotal * 100, 1) : 0;
    $peringatan = ($peringatan ?? false) && ($jumlahMemo > 0 || $kegiatan->isNotEmpty());
    $target = $target ?? null;
    $jumlahKeg = $kegiatan->count();
    $kegSelesai = $kegiatan->filter(function ($s) {
        $p = $s->disposisi->where('ikut', 0);
        return $p->isNotEmpty() && $p->every(fn($d) => $d->selesai_at);
    })->count();

    $outRows = collect($r['baris'] ?? [])->where('status', '!=', 'sp2d')->values();
    $labelOut = ['sakti' => 'SAKTI', 'outstanding' => 'Outstanding'];
    $warnaOut = array_map(fn($w) => $w['badge'], \App\Support\Warna::PETA['status']);

    // Tiga bagian anggaran, warna sama dengan Memorandum / Monitoring (App\Support\Warna)
    $sakti = (int) collect($r['baris'] ?? [])->where('status', 'sakti')->sum('nominal');
    $bagian = [
        ['label' => 'SP2D', 'nilai' => $real, 'dot' => \App\Support\Warna::dot('status', 'sp2d')],
        ['label' => 'SAKTI', 'nilai' => $sakti, 'dot' => \App\Support\Warna::dot('status', 'sakti')],
        ['label' => 'Outstanding', 'nilai' => max(0, $proses - $sakti), 'dot' => \App\Support\Warna::dot('status', 'outstanding')],
    ];
@endphp

<div x-data="{ buka: false }" @iku-buka.window="buka = true" @iku-tutup.window="buka = false"
    x-show="cocok(@js($teks), @js($total > 0 || $jumlahMemo > 0 || $jumlahKeg > 0))" class="border-t border-slate-100 first:border-t-0">
    <button type="button" @click="buka = !buka" :aria-expanded="buka"
        :class="buka ? 'bg-blue-50/40' : 'hover:bg-slate-50/80'"
        class="iku-grid w-full px-4 py-3.5 text-left transition focus:outline-none focus-visible:ring-4 focus-visible:ring-inset focus-visible:ring-blue-100 sm:px-5">

        {{-- IKU --}}
        <div class="iku-info flex min-w-0 items-start gap-3">
            <span @class([
                'grid h-7 min-w-[1.75rem] shrink-0 place-items-center rounded-md px-1.5 text-[11px] font-bold tabular-nums',
                'bg-red-50 text-red-600 ring-1 ring-inset ring-red-200' => $peringatan,
                'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-200' => !$peringatan,
            ])>{{ $kode }}</span>
            <div class="min-w-0 flex-1">
                <p class="line-clamp-2 text-sm font-medium leading-snug text-slate-900" title="{{ $judul }}">{{ $judul }}</p>
                <p class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-slate-500">
                    @if ($target)
                        <span>Target <b class="font-semibold text-slate-700">{{ $target }}</b></span>
                        <span class="text-slate-300" aria-hidden="true">•</span>
                    @endif
                    <span class="{{ $jumlahKeg ? '' : 'text-slate-400' }}"><b class="font-semibold text-slate-700">{{ $jumlahKeg }}</b> kegiatan</span>
                    <span class="text-slate-300" aria-hidden="true">•</span>
                    <span class="{{ $peringatan ? 'text-red-600' : '' }}"><b class="font-semibold {{ $peringatan ? '' : 'text-slate-700' }}">{{ $jumlahMemo }}</b> memo</span>
                    @if ($outRows->isNotEmpty())
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 font-medium text-amber-700 ring-1 ring-inset ring-amber-200">
                            <span class="h-1.5 w-1.5 rounded-full {{ \App\Support\Warna::dot('status', 'outstanding') }}"></span>{{ $outRows->count() }} belum SP2D
                        </span>
                    @endif
                </p>
            </div>
        </div>

        {{-- Komposisi anggaran IKU ini: SP2D, SAKTI, outstanding (warna dari App\Support\Warna) --}}
        <div class="min-w-0">
            @if ($total)
                <div class="flex h-1.5 w-full gap-0.5" role="img" aria-label="{{ collect($bagian)->map(fn($b) => $b['label'] . ' ' . $rp($b['nilai']))->implode(', ') }}">
                    @foreach ($bagian as $b)
                        @if ($b['nilai'] > 0)<div class="h-full rounded-full {{ $b['dot'] }}" style="flex: {{ $b['nilai'] }} 1 0%"></div>@endif
                    @endforeach
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] tabular-nums leading-none text-slate-500">
                    @foreach ($bagian as $b)
                        @if ($b['nilai'] > 0)
                            <span class="inline-flex min-w-0 items-center gap-1.5" title="{{ $b['label'] }} {{ $rp($b['nilai']) }} ({{ round($b['nilai'] / $total * 100) }}%)">
                                <span class="h-2 w-2 shrink-0 rounded-full {{ $b['dot'] }}"></span>
                                <b class="truncate font-semibold text-slate-700">{{ $rpRingkas($b['nilai']) }}</b>
                            </span>
                        @endif
                    @endforeach
                </div>
            @else
                <div class="h-1.5 w-full rounded-full bg-slate-100"></div>
                <p class="mt-2 text-[11px] leading-none text-slate-400">Belum ada memo</p>
            @endif
        </div>

        {{-- Anggaran --}}
        <div class="text-right">
            <p class="text-[15px] font-semibold leading-tight tabular-nums {{ $total ? 'text-slate-900' : 'text-slate-300' }}" title="{{ $rp($total) }}">{{ $total ? $rpRingkas($total) : 'Rp 0' }}</p>
            <p class="mt-0.5 text-[11px] tabular-nums text-slate-500">{{ $total ? str_replace('.', ',', $porsi) . '% dari total' : '–' }}</p>
        </div>

        <svg class="iku-panah h-4 w-4 shrink-0 text-slate-400 transition-transform" :class="buka ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
    </button>

    {{-- Detail: rincian anggaran, memo belum SP2D, kegiatan --}}
    <div x-show="buka" x-cloak>
        <div class="space-y-4 border-t border-slate-100 bg-slate-50/70 px-4 py-4 sm:px-5">
            <dl class="grid grid-cols-2 divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-white text-xs sm:grid-cols-4 sm:divide-x">
                @foreach ($bagian as $b)
                    <div class="border-b border-slate-100 px-3 py-2.5 sm:border-b-0 sm:px-4">
                        <dt class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full {{ $b['dot'] }}"></span>{{ $b['label'] }}</dt>
                        <dd class="mt-0.5 truncate text-sm font-semibold tabular-nums text-slate-900" title="{{ $rp($b['nilai']) }}">{{ $rp($b['nilai']) }}</dd>
                    </div>
                @endforeach
                <div class="border-b border-slate-100 px-3 py-2.5 sm:border-b-0 sm:px-4">
                    <dt class="text-slate-500">Total anggaran</dt>
                    <dd class="mt-0.5 truncate text-sm font-semibold tabular-nums text-slate-900" title="{{ $rp($total) }}">{{ $rp($total) }}</dd>
                </div>
            </dl>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                {{-- Memo belum SP2D --}}
                <section class="min-w-0 rounded-xl border border-slate-200 bg-white">
                    <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-2.5">
                        <h5 class="text-xs font-semibold text-slate-900">Memo belum SP2D <span class="font-normal text-slate-400">({{ $outRows->count() }})</span></h5>
                        @if ($outRows->isNotEmpty())
                            <span class="text-xs font-semibold tabular-nums text-amber-700">{{ $rp($outRows->sum('nominal')) }}</span>
                        @endif
                    </header>
                    @if ($outRows->isNotEmpty())
                        <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto text-xs">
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
                            {{ $jumlahMemo ? 'Semua memo sudah SP2D.' : 'Belum ada memo untuk IKU ini.' }}
                        </p>
                    @endif
                </section>

                {{-- Kegiatan --}}
                <section class="min-w-0 rounded-xl border border-slate-200 bg-white">
                    <header class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-2.5">
                        <h5 class="text-xs font-semibold text-slate-900">Kegiatan <span class="font-normal text-slate-400">({{ $jumlahKeg }})</span></h5>
                        @if ($jumlahKeg)
                            <span class="text-[11px] text-slate-500">{{ $kegSelesai }} dari {{ $jumlahKeg }} selesai</span>
                        @endif
                    </header>
                    <div class="max-h-[32rem] space-y-2 overflow-y-auto p-3">
                        @forelse ($kegiatan as $s)
                            @include('kinerja._kegiatan-item', ['s' => $s, 'pilih' => false])
                        @empty
                            <p class="px-1 py-1 text-xs text-slate-400">Belum ada kegiatan pada tahun {{ $tahun }}.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>
