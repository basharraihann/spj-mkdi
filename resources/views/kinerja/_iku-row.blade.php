{{--
    Satu baris IKU di tab IKU dan Anggaran: jumlah kegiatan dan anggaran langsung terlihat tanpa dibuka.
    Klik baris untuk melihat memo yang masih dalam proses dan daftar kegiatannya.

    Variabel: $kode (label badge), $judul, $target (opsional), $r (ringkasan memo), $kegiatan (koleksi surat),
              $maksAnggaran (anggaran IKU terbesar, untuk panjang bar), $grandTotal, $peringatan (opsional).
    Dari induk: $rp, $rpRingkas, $tahun, $anggaranSurat.
--}}
@php
    $real = (int) ($r['realisasi'] ?? 0);
    $proses = (int) ($r['proses'] ?? 0);
    $jumlahMemo = (int) ($r['jumlah'] ?? 0);
    $total = $real + $proses;
    $pctReal = $total > 0 ? (int) round($real / $total * 100) : 0;
    $porsi = $grandTotal > 0 ? round($total / $grandTotal * 100, 1) : 0;
    $lebarReal = $maksAnggaran > 0 ? $real / $maksAnggaran * 100 : 0;
    $lebarProses = $maksAnggaran > 0 ? $proses / $maksAnggaran * 100 : 0;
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
@endphp

<div x-data="{ buka: false }" @iku-buka.window="buka = true" @iku-tutup.window="buka = false"
    x-show="cocok(@js($teks))" class="group">
    <button type="button" @click="buka = !buka" :aria-expanded="buka"
        :class="buka ? 'bg-blue-50/50' : 'hover:bg-slate-50'"
        class="iku-grid w-full px-4 py-3.5 text-left transition focus:outline-none focus-visible:ring-4 focus-visible:ring-inset focus-visible:ring-blue-100 sm:px-5">

        {{-- IKU --}}
        <div class="flex min-w-0 items-start gap-3">
            <span class="grid h-8 min-w-[2rem] shrink-0 place-items-center rounded-lg px-1.5 text-xs font-bold tabular-nums {{ $peringatan ? 'bg-red-50 text-red-600 ring-1 ring-red-100' : 'bg-blue-600 text-white' }}">{{ $kode }}</span>
            <div class="min-w-0 flex-1">
                <p class="line-clamp-2 text-sm font-semibold leading-snug text-slate-900" title="{{ $judul }}">{{ $judul }}</p>
                <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                    @if ($target)
                        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 font-medium text-slate-600">Target {{ $target }}</span>
                    @endif
                    <span class="rounded-md px-1.5 py-0.5 font-medium {{ $peringatan ? 'bg-red-50 text-red-600' : 'bg-slate-100 text-slate-600' }}">{{ $jumlahMemo }} memo</span>
                    @if ($outRows->isNotEmpty())
                        <span class="rounded-md bg-amber-50 px-1.5 py-0.5 font-medium text-amber-700">{{ $outRows->count() }} belum SP2D</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Kegiatan --}}
        <div class="iku-sel">
            <span class="iku-label">Kegiatan</span>
            <p class="text-xl font-semibold leading-none tabular-nums {{ $jumlahKeg ? 'text-slate-900' : 'text-slate-300' }}">{{ $jumlahKeg }}</p>
            <p class="mt-1 text-[11px] text-slate-500">{{ $jumlahKeg ? $kegSelesai . ' selesai' : 'belum ada' }}</p>
        </div>

        {{-- Anggaran --}}
        <div class="iku-sel">
            <span class="iku-label">Anggaran</span>
            <p class="text-base font-semibold leading-none tabular-nums {{ $total ? 'text-slate-900' : 'text-slate-300' }}" title="{{ $rp($total) }}">{{ $rpRingkas($total) }}</p>
            <p class="mt-1 text-[11px] text-slate-500">{{ $total ? str_replace('.', ',', $porsi) . '% dari total' : 'belum ada memo' }}</p>
        </div>

        {{-- Komposisi --}}
        <div class="iku-sel min-w-0">
            <span class="iku-label">Realisasi vs proses</span>
            <div class="flex h-2 w-full overflow-hidden rounded-full bg-slate-100" role="img"
                aria-label="Realisasi {{ $rp($real) }}, dalam proses {{ $rp($proses) }}">
                <div class="h-full bg-emerald-500" style="width: {{ $lebarReal }}%"></div>
                <div class="h-full bg-amber-400" style="width: {{ $lebarProses }}%"></div>
            </div>
            <p class="mt-1.5 flex items-center justify-between gap-2 text-[11px] tabular-nums text-slate-500">
                <span title="{{ $rp($real) }}"><span class="font-semibold text-emerald-700">{{ $pctReal }}%</span> SP2D</span>
                @if ($proses > 0)
                    <span class="truncate text-amber-700" title="{{ $rp($proses) }}">{{ $rpRingkas($proses) }} proses</span>
                @endif
            </p>
        </div>

        <svg class="hidden h-4 w-4 shrink-0 self-center text-slate-400 transition-transform md:block" :class="buka ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
    </button>

    {{-- Detail --}}
    <div x-show="buka" x-cloak class="space-y-3 border-t border-blue-100 bg-slate-50/70 px-4 py-4 sm:px-5">
        <dl class="grid grid-cols-3 gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs">
            <div>
                <dt class="flex items-center gap-1.5 text-slate-500"><x-status-dot kunci="sp2d" ukuran="h-2 w-2" />Realisasi (SP2D)</dt>
                <dd class="mt-0.5 text-sm font-semibold tabular-nums text-slate-900">{{ $rp($real) }}</dd>
            </div>
            <div>
                <dt class="flex items-center gap-1.5 text-slate-500"><x-status-dot kunci="outstanding" ukuran="h-2 w-2" />Dalam proses</dt>
                <dd class="mt-0.5 text-sm font-semibold tabular-nums text-slate-900">{{ $rp($proses) }}</dd>
            </div>
            <div>
                <dt class="text-slate-500">Total anggaran</dt>
                <dd class="mt-0.5 text-sm font-semibold tabular-nums text-slate-900">{{ $rp($total) }}</dd>
            </div>
        </dl>

        @if ($outRows->isNotEmpty())
            <div>
                <p class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Memo belum SP2D</p>
                <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white text-xs">
                    @foreach ($outRows as $b)
                        <li class="flex flex-wrap items-center gap-x-3 gap-y-1 px-3 py-2">
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium text-slate-800">{{ $b['uraian'] ?: '(tanpa uraian)' }}</span>
                                <span class="text-slate-500">{{ $b['sumber'] }}@if ($b['nomor']) · {{ $b['nomor'] }}@endif</span>
                            </span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $warnaOut[$b['status']] ?? 'bg-slate-100 text-slate-600' }}">{{ $labelOut[$b['status']] ?? $b['status'] }}</span>
                            <span class="font-semibold tabular-nums text-slate-900">{{ $rp($b['nominal']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div>
            <p class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Kegiatan ({{ $jumlahKeg }})</p>
            <div class="space-y-2">
                @forelse ($kegiatan as $s)
                    @include('kinerja._kegiatan-item', ['s' => $s, 'pilih' => false])
                @empty
                    <p class="rounded-lg border border-dashed border-slate-200 bg-white px-3 py-3 text-center text-xs text-slate-400">Belum ada kegiatan pada tahun {{ $tahun }}.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
