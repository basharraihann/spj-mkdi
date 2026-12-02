@php
    $rp = fn($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $real = (int) ($r['realisasi'] ?? 0);
    $proses = (int) ($r['proses'] ?? 0);
    $jumlah = (int) ($r['jumlah'] ?? 0);
    $total = $real + $proses;
    $pct = $total > 0 ? (int) round($real / $total * 100) : 0;
    $peringatan = $peringatan ?? false;
    $nomor = $nomor ?? null;
    $target = $target ?? null;
@endphp

<div class="px-5 py-4 transition hover:bg-slate-50/60">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        {{-- Kiri: nomor, nama, chip --}}
        <div class="flex min-w-0 flex-1 items-start gap-3.5">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl text-sm font-bold
                {{ $peringatan && $jumlah ? 'bg-red-50 text-red-600' : 'bg-blue-50 text-blue-700' }}">
                {{ $nomor ?? '•' }}
            </span>
            <div class="min-w-0">
                <p class="text-sm font-semibold leading-snug text-slate-900">{{ $judul }}</p>
                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                    @if ($target)
                        <span
                            class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                            Target {{ $target }}
                        </span>
                    @endif
                    @if ($sub ?? null)
                        <span class="text-xs text-slate-500">{{ $sub }}</span>
                    @endif
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                        {{ $peringatan && $jumlah ? 'bg-red-50 text-red-600' : 'bg-slate-100 text-slate-600' }}">
                        {{ $jumlah }} memo
                    </span>
                </div>
            </div>
        </div>

        {{-- Kanan: dua angka --}}
        <div class="grid shrink-0 grid-cols-2 gap-2 sm:w-[24rem]">
            <div class="rounded-xl bg-amber-50/70 px-3.5 py-2.5 text-right">
                <p class="text-[11px] font-medium uppercase tracking-wide text-amber-700/80">Dalam proses</p>
                <p class="mt-0.5 text-sm font-bold tabular-nums text-amber-700">{{ $rp($proses) }}</p>
            </div>
            <div class="rounded-xl bg-emerald-50/70 px-3.5 py-2.5 text-right">
                <p class="text-[11px] font-medium uppercase tracking-wide text-emerald-700/80">Realisasi</p>
                <p class="mt-0.5 text-sm font-bold tabular-nums text-emerald-700">{{ $rp($real) }}</p>
            </div>
        </div>
    </div>

    {{-- Progres realisasi dari total (realisasi + dalam proses) --}}
    @if ($total > 0)
        <div class="mt-3 flex items-center gap-3 lg:pl-[3.125rem]">
            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $pct }}%"></div>
            </div>
            <span class="w-24 shrink-0 text-right text-xs tabular-nums text-slate-500">{{ $pct }}% terealisasi</span>
        </div>
    @endif
</div>