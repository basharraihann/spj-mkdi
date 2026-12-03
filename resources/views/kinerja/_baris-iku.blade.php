@php
    $rp = fn($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $real = (int) ($r['realisasi'] ?? 0);
    $proses = (int) ($r['proses'] ?? 0);
    $jumlah = (int) ($r['jumlah'] ?? 0);
    $total = $real + $proses;
    $pct = $total > 0 ? (int) round($real / $total * 100) : 0;
    $peringatan = $peringatan ?? false;
    $merah = $peringatan && $jumlah > 0;
    $nomor = $nomor ?? null;
    $target = $target ?? null;
@endphp

<div
    class="flex h-full flex-col rounded-xl border bg-white p-4 transition hover:-translate-y-0.5 hover:shadow-md {{ $merah ? 'border-red-200' : 'border-slate-200' }}">
    <div class="flex items-start gap-3">
        <span
            class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-sm font-bold {{ $merah ? 'bg-red-50 text-red-600' : 'bg-blue-50 text-blue-700' }}">
            {{ $nomor ?? '•' }}
        </span>
        <div class="min-w-0 flex-1">
            <p class="line-clamp-3 text-sm font-semibold leading-snug text-slate-900" title="{{ $judul }}">{{ $judul }}
            </p>
            <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-xs">
                @if ($target)
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-600">Target
                        {{ $target }}</span>
                @endif
                @if ($sub ?? null)
                    <span class="text-slate-500">{{ $sub }}</span>
                @endif
                <span
                    class="rounded-full px-2 py-0.5 font-medium {{ $merah ? 'bg-red-50 text-red-600' : 'bg-slate-100 text-slate-600' }}">{{ $jumlah }}
                    memo</span>
            </div>
        </div>
    </div>

    <div class="mt-auto pt-4">
        <div class="grid grid-cols-2 gap-3">
            <div class="rounded-lg bg-amber-50/70 px-3 py-2">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-amber-700/70">Dalam proses</p>
                <p class="text-sm font-bold tabular-nums text-amber-700">{{ $rp($proses) }}</p>
            </div>
            <div class="rounded-lg bg-emerald-50/70 px-3 py-2">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-emerald-700/70">Realisasi</p>
                <p class="text-sm font-bold tabular-nums text-emerald-700">{{ $rp($real) }}</p>
            </div>
        </div>
        <div class="mt-3 flex items-center gap-2">
            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $pct }}%"></div>
            </div>
            <span class="text-xs tabular-nums text-slate-500">{{ $pct }}%</span>
        </div>
    </div>
</div>