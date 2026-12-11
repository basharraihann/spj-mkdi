{{--
    Kartu judul IKU yang sedang dibuka (di bawah rel pil SK).
    Variabel: $kunci, $label, $judul, $target, $sasaran, $r, $keg, $peringatan.
    Dari induk: $rp, $rpRingkas, $grandTotal. State Alpine kartu unit: aktif, tutupIku().
--}}
@php
    $total = (int) ($r['realisasi'] ?? 0) + (int) ($r['proses'] ?? 0);
    $jumlahMemo = (int) ($r['jumlah'] ?? 0);
    $porsi = $grandTotal > 0 ? round($total / $grandTotal * 100, 1) : 0;
    $merah = ($peringatan ?? false) && ($jumlahMemo > 0 || $keg->isNotEmpty());
@endphp
<div x-show="aktif === '{{ $kunci }}'" x-cloak class="gerak-muncul px-3 pb-3 sm:px-5">
    <div @class([
        'relative flex items-center gap-3 overflow-hidden rounded-xl px-3 py-2.5 ring-1 ring-inset',
        'bg-red-50/70 ring-red-100' => $merah,
        'bg-gradient-to-r from-blue-50 via-blue-50/50 to-white ring-blue-100' => !$merah,
    ])>
        <span @class([
            'warna-polos grid h-9 w-9 shrink-0 place-items-center rounded-lg text-[11px] font-bold tabular-nums text-white shadow-sm',
            'bg-red-500' => $merah,
            'bg-blue-600' => !$merah,
        ])>{{ str_replace('SK ', '', $label) }}</span>

        <div class="min-w-0 flex-1">
            <p class="truncate text-[11px] text-slate-500" title="{{ $sasaran }}">{{ $sasaran }}</p>
            <h5 class="line-clamp-2 text-sm font-semibold leading-snug text-slate-900" title="{{ $judul }}">{{ $judul }}</h5>
            <ul class="mt-1.5 flex flex-wrap gap-1 text-[11px]">
                @if ($target)
                    <li class="rounded bg-white px-1.5 py-px text-slate-600 ring-1 ring-inset ring-slate-200">Target <b class="font-semibold text-slate-900">{{ $target }}</b></li>
                @endif
                <li class="rounded bg-white px-1.5 py-px text-slate-600 ring-1 ring-inset ring-slate-200"><b class="font-semibold text-slate-900">{{ $keg->count() }}</b> kegiatan</li>
                <li class="rounded bg-white px-1.5 py-px text-slate-600 ring-1 ring-inset ring-slate-200"><b class="font-semibold text-slate-900">{{ $jumlahMemo }}</b> memo</li>
            </ul>
        </div>

        <div class="hidden shrink-0 text-right sm:block">
            <p class="text-[11px] text-slate-500">Anggaran IKU</p>
            <p class="text-sm font-semibold tabular-nums text-slate-900" title="{{ $rp($total) }}">{{ $rpRingkas($total) }}</p>
            <p class="text-[11px] text-slate-500">{{ str_replace('.', ',', $porsi) }}% dari total</p>
        </div>

        <button type="button" @click="tutupIku()" title="Tutup (Esc)" aria-label="Tutup detail IKU"
            class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-white text-slate-400 ring-1 ring-inset ring-slate-200 transition hover:text-slate-900 hover:ring-slate-300">
            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z"/></svg>
        </button>
    </div>
</div>
