@php
    $btnSm = 'inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50';
@endphp

<div class="space-y-4">
    <p class="px-1 text-sm text-slate-500">{{ $daftarSurat->count() }} rapat dengan laporan pada tahun {{ $tahun }}.</p>

    @forelse ($daftarSurat as $s)
        @php
            $tgl = \Illuminate\Support\Carbon::parse($s->tanggal_kegiatan ?? $s->tanggal_terima);
            $laporan = $s->disposisi->whereNotNull('laporan');
        @endphp
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div class="min-w-0 flex-1">
                    <p class="text-xs text-slate-500">
                        {{ $tgl->translatedFormat('d M Y') }}
                        @if ($s->iku)
                            · IKU {{ $s->iku->nomor }} ({{ $s->iku->sasaran->kode ?? '–' }})
                        @elseif ($s->non_iku)
                            · Non-IKU
                        @else
                            · <span class="text-red-600">Belum bertag IKU</span>
                        @endif
                    </p>
                    <h3 class="mt-0.5 text-sm font-semibold leading-snug text-slate-900">{{ $s->perihal }}</h3>
                </div>
                <div class="flex gap-2">
                    {{-- Titik pasang fitur AI: ringkas semua laporan rapat ini --}}
                    <button type="button" data-ringkas-rapat="{{ $s->id }}" class="{{ $btnSm }}">Ringkas dengan AI</button>
                    <a href="{{ route('disposisi.show', $s) }}" class="{{ $btnSm }}">Detail</a>
                </div>
            </header>

            <div class="space-y-3 px-5 py-4">
                <div id="ringkasan-rapat-{{ $s->id }}"
                    class="hidden rounded-xl border border-blue-100 bg-blue-50/50 px-4 py-3 text-sm text-slate-700"></div>

                @foreach ($laporan as $d)
                    <div x-data="{ penuh: false }" class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs font-semibold text-slate-700">{{ $d->kepada->name ?? '–' }}</p>
                            @if ($d->laporan_file_path)
                                <a href="{{ route('disposisi.laporan-berkas', $d) }}" target="_blank"
                                    class="text-xs font-medium text-blue-700 hover:underline">
                                    {{ $d->laporan_file_name ?: 'Berkas laporan' }}
                                </a>
                            @endif
                        </div>
                        <div class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700"
                            :class="penuh ? '' : 'line-clamp-4'">{{ $d->laporan }}</div>
                        <button type="button" @click="penuh = !penuh"
                            class="mt-1 text-xs font-medium text-blue-700 hover:underline"
                            x-text="penuh ? 'Tutup' : 'Selengkapnya'"></button>
                    </div>
                @endforeach
            </div>
        </article>
    @empty
        <div
            class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center text-sm text-slate-600">
            Belum ada rapat dengan laporan pada tahun {{ $tahun }}.
        </div>
    @endforelse
</div>