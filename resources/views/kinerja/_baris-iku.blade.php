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

    $real = (int) ($r['realisasi'] ?? 0);
    $proses = (int) ($r['proses'] ?? 0);
    $jumlah = (int) ($r['jumlah'] ?? 0);
    $total = $real + $proses;
    $pct = $total > 0 ? (int) round($real / $total * 100) : 0;
    $peringatan = $peringatan ?? false;
    $merah = $peringatan && $jumlah > 0;
    $nomor = $nomor ?? null;
    $target = $target ?? null;
    $lebar = $lebar ?? false;

    $lingkar = round(2 * M_PI * 22, 2);
    $busur = round($lingkar * $pct / 100, 2);
@endphp

@once
    <style>
        /* Kartu IKU versi lebar (di dalam folder sasaran): judul di kiri, angka di kanan, kegiatan di bawah selebar kartu */
        @media (min-width: 768px) {
            .baris-lebar .bl-atas { display: flex; align-items: center; gap: 2rem; }
            .baris-lebar .bl-judul { flex: 1 1 0%; min-width: 0; }
            .baris-lebar .bl-stat { flex: none; width: 24rem; margin-top: 0; padding-top: 0; }
            .baris-lebar .bl-stat > div { border-top: 0; padding-top: 0; }
        }
    </style>
@endonce

<div
    class="{{ $lebar ? 'baris-lebar ' : '' }}flex h-full flex-col rounded-xl border bg-white p-4 shadow-sm transition-colors {{ $merah ? 'border-red-200 hover:border-red-300' : 'border-slate-200 hover:border-slate-300' }}">
    <div class="bl-atas">
    <div class="bl-judul flex items-start gap-3">
        <span
            class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-sm font-bold {{ $merah ? 'bg-red-50 text-red-600' : 'bg-blue-600 text-white' }}">
            @if ($nomor)
                {{ $nomor }}
            @elseif ($peringatan)
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
            @else
                <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            @endif
        </span>
        <div class="min-w-0 flex-1">
            <p class="line-clamp-3 text-sm font-semibold leading-snug text-slate-900" title="{{ $judul }}">{{ $judul }}
            </p>
            <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                @if ($target)
                    <span class="rounded-md bg-slate-100 px-2 py-0.5 font-medium text-slate-600">Target {{ $target }}</span>
                @endif
                @if ($sub ?? null)
                    <span class="text-slate-500">{{ $sub }}</span>
                @endif
                <span
                    class="rounded-md px-2 py-0.5 font-medium {{ $merah ? 'bg-red-50 text-red-600' : 'bg-slate-100 text-slate-600' }}">{{ $jumlah }}
                    memo</span>
            </div>
        </div>
    </div>

    <div class="bl-stat mt-auto pt-4">
        <div class="flex items-center gap-4 border-t border-slate-100 pt-4">
            <div class="relative h-14 w-14 shrink-0" role="img"
                aria-label="Realisasi {{ $pct }} persen dari total memo">
                <svg viewBox="0 0 56 56" class="h-full w-full -rotate-90" aria-hidden="true">
                    <circle cx="28" cy="28" r="22" fill="none" stroke="currentColor" stroke-width="6"
                        class="text-slate-100" />
                    @if ($pct > 0)
                        <circle cx="28" cy="28" r="22" fill="none" stroke="currentColor" stroke-width="6"
                            stroke-linecap="round" stroke-dasharray="{{ $busur }} {{ $lingkar }}"
                            class="{{ $merah ? 'text-red-500' : 'text-emerald-500' }}" />
                    @endif
                </svg>
                <span
                    class="absolute inset-0 grid place-items-center text-xs font-semibold tabular-nums {{ $total > 0 ? 'text-slate-800' : 'text-slate-400' }}">{{ $pct }}%</span>
            </div>

            <dl class="min-w-0 flex-1 space-y-2">
                <div>
                    <dt class="flex items-center gap-1.5 text-xs text-slate-500">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>Realisasi
                    </dt>
                    <dd class="truncate text-sm font-semibold tabular-nums {{ $real > 0 ? 'text-slate-900' : 'text-slate-400' }}"
                        title="{{ $rp($real) }}">{{ $rpRingkas($real) }}</dd>
                </div>
                <div>
                    <dt class="flex items-center gap-1.5 text-xs text-slate-500">
                        <span class="h-2 w-2 rounded-full bg-amber-400"></span>Dalam proses
                    </dt>
                    <dd class="truncate text-sm font-semibold tabular-nums {{ $proses > 0 ? 'text-slate-900' : 'text-slate-400' }}"
                        title="{{ $rp($proses) }}">{{ $rpRingkas($proses) }}</dd>
                </div>
            </dl>
        </div>
    </div>

    </div>

    @php
        // Memo yang belum SP2D (outstanding / SAKTI): ditampilkan supaya kelihatan apa yang masih tertunda
        $outRows = collect($r['baris'] ?? [])->where('status', '!=', 'sp2d')->values();
        $labelOut = ['sakti' => 'SAKTI', 'outstanding' => 'Outstanding'];
        $warnaOut = ['sakti' => 'bg-blue-50 text-blue-700', 'outstanding' => 'bg-amber-50 text-amber-700'];
    @endphp
    @if ($outRows->isNotEmpty())
        <div x-data="{ out: false }" class="mt-3 border-t border-slate-100 pt-3">
            <button type="button" @click="out = !out" :aria-expanded="out"
                class="flex w-full items-center gap-2 rounded-lg bg-amber-50/70 px-3 py-2 text-left transition hover:bg-amber-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-amber-100">
                <svg class="h-4 w-4 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/></svg>
                <span class="flex-1 text-sm font-medium text-amber-800">Masih outstanding / dalam proses</span>
                <span class="rounded-md bg-white px-1.5 py-0.5 text-xs font-semibold tabular-nums text-amber-700">{{ $outRows->count() }} memo</span>
                <span class="text-sm font-semibold tabular-nums text-amber-800">{{ $rp($outRows->sum('nominal')) }}</span>
                <svg class="h-4 w-4 shrink-0 text-amber-500 transition-transform" :class="out ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
            </button>
            <ul x-show="out" x-cloak class="mt-2 divide-y divide-slate-100 rounded-lg border border-slate-200 bg-white text-xs">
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

    @if (isset($kegiatan))
        @include('kinerja._folder-kegiatan', ['kegiatan' => $kegiatan])
    @endif
</div>