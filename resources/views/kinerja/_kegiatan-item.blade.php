{{--
    Satu kegiatan (surat disposisi) yang bisa dibuka/ditutup. Dipakai di folder IKU (tab IKU dan Anggaran)
    dan di pemilih kegiatan (tab Ringkasan Rapat).

    Variabel: $s (DisposisiSurat), $pilih (bool, tampilkan kotak centang; butuh x-data induk dengan `dipilih`).
--}}
@php
    $pilih = $pilih ?? false;
    $tgl = \Illuminate\Support\Carbon::parse($s->tanggal_kegiatan ?? $s->tanggal_terima);
    $penerima = $s->disposisi->where('ikut', 0);
    $selesai = $penerima->whereNotNull('selesai_at');
    // Penerima yang ikut selesai karena rekannya sudah melapor tidak ditampilkan ulang laporannya
    $pelapor = $selesai->filter(fn($d) => empty($d->selesai_oleh_id ?? null));
    $jumlah = $penerima->count();
@endphp

<div x-data="{ buka: false }" @keg-buka.window="buka = true" @keg-tutup.window="buka = false"
    class="rounded-lg border bg-white transition"
    @if ($pilih) :class="dipilih.includes('{{ $s->id }}') ? 'border-blue-400 ring-2 ring-blue-100' : 'border-slate-200'"
    @else class="border-slate-200" @endif>
    <div class="flex items-start gap-2.5 px-3 py-2.5">
        @if ($pilih)
            <input type="checkbox" name="surat_id[]" value="{{ $s->id }}" x-model="dipilih"
                aria-label="Pilih kegiatan {{ $s->perihal }}"
                class="mt-1 h-4 w-4 shrink-0 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
        @endif

        <div class="w-9 shrink-0 text-center">
            <p class="text-base font-bold leading-none tabular-nums text-orange-500">{{ $tgl->format('d') }}</p>
            <p class="mt-0.5 text-[10px] text-slate-500">{{ $tgl->translatedFormat('M Y') }}</p>
        </div>

        <button type="button" @click="buka = !buka" :aria-expanded="buka" class="min-w-0 flex-1 text-left">
            <span class="block text-[13px] font-semibold leading-snug text-slate-900">{{ $s->perihal }}</span>
            <span class="mt-0.5 block text-[11px] leading-snug text-slate-500">
                {{ $s->asal_surat }}@if ($s->waktu_label) · {{ $s->waktu_label }}@endif @if ($s->tempat) · {{ $s->tempat }}@endif
            </span>
        </button>

        <button type="button" @click="buka = !buka" :aria-expanded="buka" aria-label="Buka atau tutup detail kegiatan"
            class="grid h-7 w-7 shrink-0 place-items-center rounded-md border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50">
            <svg class="h-4 w-4 transition-transform" :class="buka ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
        </button>
    </div>

    <div x-show="buka" x-cloak class="space-y-2.5 border-t border-slate-100 bg-slate-50/60 px-3 py-3">
        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $selesai->count() ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">Selesai {{ $selesai->count() }}/{{ $jumlah }}</span>
            <a href="{{ route('disposisi.show', $s) }}" class="inline-flex items-center rounded-md border border-slate-200 bg-white px-2.5 py-0.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50">Detail disposisi</a>
        </div>

        <dl class="grid gap-x-4 gap-y-1.5 text-xs">
            @foreach ([
                'Asal surat' => $s->asal_surat,
                'Nomor surat' => $s->nomor_surat,
                'Waktu' => $tgl->translatedFormat('l, d F Y') . ($s->waktu_label ? ' · ' . $s->waktu_label : ''),
                'Tempat' => $s->tempat,
            ] as $label => $nilai)
                @if ($nilai)
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                        <dd class="text-slate-800">{{ $nilai }}</dd>
                    </div>
                @endif
            @endforeach
            @if ($s->isi_ringkas)
                <div>
                    <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Ringkasan surat</dt>
                    <dd class="whitespace-pre-line text-slate-700">{{ $s->isi_ringkas }}</dd>
                </div>
            @endif
            @if ($s->link_daring || $s->link_berkas)
                <div class="flex flex-wrap gap-3">
                    @if ($s->link_daring)
                        <a href="{{ $s->link_daring }}" target="_blank" rel="noopener noreferrer" class="font-medium text-blue-700 hover:underline">Link rapat daring</a>
                    @endif
                    @if ($s->link_berkas)
                        <a href="{{ $s->link_berkas }}" target="_blank" rel="noopener noreferrer" class="font-medium text-blue-700 hover:underline">Link berkas surat</a>
                    @endif
                </div>
            @endif
        </dl>

        <p class="pt-1 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Hasil tindak lanjut</p>
        @forelse ($pelapor as $d)
            <div class="rounded-md border border-slate-200 bg-white px-3 py-2">
                <p class="text-xs font-semibold text-slate-700">
                    {{ $d->kepada->name ?? '–' }}
                    <span class="font-normal text-slate-400">· selesai {{ $d->selesai_at->translatedFormat('d M Y H:i') }}</span>
                </p>
                @if ($d->laporan)
                    <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-slate-700">{{ $d->laporan }}</p>
                @else
                    <p class="mt-1 text-xs text-slate-400">Diselesaikan tanpa laporan teks.</p>
                @endif
                <div class="mt-1 flex flex-wrap gap-3 text-xs">
                    @if ($d->laporan_link ?? null)
                        <a href="{{ $d->laporan_link }}" target="_blank" rel="noopener noreferrer" class="font-medium text-blue-700 hover:underline">Link Google Drive</a>
                    @endif
                    @if ($d->laporan_file_path)
                        <a href="{{ route('disposisi.laporan-berkas', $d) }}" target="_blank" class="font-medium text-blue-700 hover:underline">{{ $d->laporan_file_name ?: 'Berkas laporan' }}</a>
                    @endif
                </div>
                @if ($d->laporan_file_teks ?? null)
                    <details class="mt-1 text-xs">
                        <summary class="cursor-pointer font-medium text-blue-700">Teks dari PDF (hasil baca otomatis)</summary>
                        <p class="mt-1 max-h-48 overflow-y-auto whitespace-pre-line rounded-md bg-slate-50 p-2 text-slate-700">{{ \Illuminate\Support\Str::limit($d->laporan_file_teks, 4000) }}</p>
                    </details>
                @endif
            </div>
        @empty
            <p class="text-xs text-slate-400">Belum ada disposisi yang diselesaikan.</p>
        @endforelse
    </div>
</div>
