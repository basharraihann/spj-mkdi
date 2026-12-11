{{--
    Satu IKU di kartu unit (tab IKU dan Anggaran): cincin porsi anggaran terhadap unit di kiri,
    label + nama IKU di tengah, nominal dan keterangan di bawah. Klik = detail IKU (kinerja/_iku-row).

    Variabel: $kunci, $label (mis. "SK 1.1"), $judul, $target, $r (ringkasan memo), $keg (koleksi surat),
              $teks (teks pencarian), $peringatan, $totalUnit.
    Dari induk: $rp, $rpRingkas. State Alpine: pilih(), cocok().
--}}
@php
    $real = (int) ($r['realisasi'] ?? 0);
    $proses = (int) ($r['proses'] ?? 0);
    $jumlahMemo = (int) ($r['jumlah'] ?? 0);
    $total = $real + $proses;
    $porsi = $totalUnit > 0 ? round($total / $totalUnit * 100, 1) : 0;
    $jumlahKeg = $keg->count();
    $belumSp2d = collect($r['baris'] ?? [])->where('status', '!=', 'sp2d')->count();
    $peringatan = ($peringatan ?? false) && ($jumlahMemo > 0 || $jumlahKeg > 0);
    // Cincin: keliling lingkaran r=16 ≈ 100.53
    $keliling = 100.53;
    $isi = round($keliling * min(100, $porsi) / 100, 2);
@endphp

<button type="button" id="kartu-iku-{{ $kunci }}" @click="pilih('{{ $kunci }}')"
    x-show="cocok(@js($teks), @js($total > 0 || $jumlahMemo > 0 || $jumlahKeg > 0))"
    class="gerak-angkat group relative flex min-w-0 items-center gap-4 rounded-xl px-3 py-3.5 text-left hover:bg-slate-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100 sm:px-4">

    {{-- Cincin porsi --}}
    <span class="relative grid h-12 w-12 shrink-0 place-items-center" title="{{ str_replace('.', ',', $porsi) }}% dari anggaran unit">
        <svg class="absolute inset-0 h-full w-full -rotate-90" viewBox="0 0 40 40" aria-hidden="true">
            <circle cx="20" cy="20" r="16" fill="none" stroke="#f1f5f9" stroke-width="3.5"/>
            @if ($isi > 0)
                <circle class="gerak-cincin" cx="20" cy="20" r="16" fill="none" stroke="{{ $peringatan ? '#ef4444' : '#2563eb' }}" stroke-width="3.5" stroke-linecap="round"
                    stroke-dasharray="{{ $isi }} {{ $keliling }}"/>
            @endif
        </svg>
        <span class="relative text-[11px] font-semibold tabular-nums {{ $total ? 'text-slate-900' : 'text-slate-300' }}">{{ $porsi >= 10 || $porsi == 0 ? round($porsi) : str_replace('.', ',', $porsi) }}%</span>
    </span>

    <span class="min-w-0 flex-1">
        <span class="flex items-center gap-2">
            <span @class([
                'text-xs font-semibold tabular-nums',
                'text-red-600' => $peringatan,
                'text-blue-700' => !$peringatan,
            ])>{{ $label }}</span>
            @if ($belumSp2d)
                <span class="inline-flex items-center gap-1 text-xs text-amber-700"><span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>{{ $belumSp2d }} belum SP2D</span>
            @endif
        </span>
        <span class="mt-0.5 line-clamp-2 text-sm font-medium leading-snug text-slate-800 group-hover:text-slate-950" title="{{ $judul }}">{{ $judul }}</span>
        <span class="mt-1.5 flex flex-wrap items-baseline gap-x-2 text-xs text-slate-500">
            <span class="text-sm font-semibold tabular-nums {{ $total ? 'text-slate-900' : 'text-slate-300' }}" title="{{ $rp($total) }}">{{ $total ? $rpRingkas($total) : 'Rp 0' }}</span>
            @if ($target)<span>Target <span class="text-slate-600">{{ $target }}</span></span>@endif
            <span>{{ $jumlahKeg }} kegiatan</span>
            @if ($jumlahMemo)<span>{{ $jumlahMemo }} memo</span>@endif
        </span>
    </span>

    <svg class="h-4 w-4 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-blue-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd"/></svg>
</button>
