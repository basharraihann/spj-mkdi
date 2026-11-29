{{-- Satu baris laporan: judul, ringkasan angka, dan daftar memo (dilipat). Variabel: $judul, $sub, $r, $peringatan --}}
@php
    $rp = fn($n) => 'Rp ' . number_format((int) $n, 0, ',', '.');
    $labelStatus = ['outstanding' => 'Outstanding', 'sakti' => 'SAKTI', 'sp2d' => 'SP2D'];
    $warnaStatus = ['outstanding' => 'bg-slate-100 text-slate-600', 'sakti' => 'bg-amber-100 text-amber-800', 'sp2d' => 'bg-emerald-100 text-emerald-800'];
@endphp
<details class="group px-5 py-3 {{ !empty($peringatan) && $r['jumlah'] ? 'bg-red-50/40' : '' }}">
    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3">
        <div class="min-w-0 flex-1">
            <p class="text-sm font-medium text-slate-900">{{ $judul }}</p>
            <p class="text-xs text-slate-500">{{ $sub }} · {{ $r['jumlah'] }} memo</p>
        </div>
        <div class="flex gap-6 text-right text-sm">
            <div><p class="text-[11px] text-slate-400">Dalam proses</p><p class="font-semibold text-amber-700">{{ $rp($r['proses']) }}</p></div>
            <div><p class="text-[11px] text-slate-400">Realisasi</p><p class="font-semibold text-emerald-700">{{ $rp($r['realisasi']) }}</p></div>
        </div>
    </summary>

    @if ($r['baris']->isNotEmpty())
        <div class="mt-3 overflow-x-auto rounded-lg border border-slate-100">
            <table class="min-w-full text-xs">
                <thead class="bg-slate-50 text-left text-slate-500">
                    <tr><th class="px-3 py-2">Kegiatan</th><th class="px-3 py-2">Nomor memo</th><th class="px-3 py-2">Sumber</th><th class="px-3 py-2">Status</th><th class="px-3 py-2 text-right">Nominal</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($r['baris'] as $b)
                        <tr>
                            <td class="px-3 py-2 text-slate-800">{{ $b['uraian'] }}@if ($b['alasan'])<span class="block text-[11px] text-slate-400">Alasan: {{ $b['alasan'] }}</span>@endif</td>
                            <td class="px-3 py-2 text-slate-600">{{ $b['nomor'] }}</td>
                            <td class="px-3 py-2 text-slate-600">{{ $b['sumber'] }}</td>
                            <td class="px-3 py-2"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $warnaStatus[$b['status']] ?? 'bg-slate-100 text-slate-600' }}">{{ $labelStatus[$b['status']] ?? $b['status'] }}</span></td>
                            <td class="px-3 py-2 text-right tabular-nums text-slate-800">{{ $rp($b['nominal']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="mt-2 text-xs text-slate-400">Belum ada memo.</p>
    @endif
</details>
