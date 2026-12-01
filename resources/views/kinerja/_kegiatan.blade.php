@php
    $btnSm = 'inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50';
    $ikuList = $sasaran->flatMap(fn($s) => $s->iku);
@endphp

<div class="space-y-4">
    <form method="GET" action="{{ route('kinerja.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="hidden" name="tampil" value="kegiatan">
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <select name="iku" onchange="this.form.submit()"
            class="max-w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100">
            <option value="">Semua IKU</option>
            @foreach ($ikuList as $i)
                <option value="{{ $i->id }}" @selected(request('iku') == $i->id)>IKU {{ $i->nomor }} ·
                    {{ \Illuminate\Support\Str::limit($i->nama, 70) }}</option>
            @endforeach
        </select>
        <span class="text-sm text-slate-500">{{ $daftarSurat->count() }} kegiatan</span>

        @if (request('iku'))
            {{-- Titik pasang fitur AI: ringkas hasil semua kegiatan pada IKU terpilih --}}
            <button type="button" data-ringkas-iku="{{ request('iku') }}" class="{{ $btnSm }} ml-auto">Ringkas hasil IKU
                ini</button>
        @endif
    </form>

    @if (request('iku'))
        <div id="ringkasan-iku-{{ request('iku') }}"
            class="hidden rounded-xl border border-blue-100 bg-blue-50/50 px-4 py-3 text-sm text-slate-700"></div>
    @endif

    @forelse ($daftarSurat as $s)
        @php
            $tgl = \Illuminate\Support\Carbon::parse($s->tanggal_kegiatan ?? $s->tanggal_terima);
            $jumlah = $s->disposisi->count();
            $adaLaporan = $s->disposisi->whereNotNull('laporan')->count();
        @endphp
        <div class="flex flex-wrap items-center gap-4 rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
            <div class="w-16 shrink-0 text-center">
                <p class="text-xs font-semibold text-orange-500">{{ $tgl->translatedFormat('D') }}</p>
                <p class="text-2xl font-bold leading-none text-orange-500">{{ $tgl->format('d') }}</p>
                <p class="text-xs text-slate-500">{{ $tgl->translatedFormat('M Y') }}</p>
            </div>

            <div class="min-w-0 flex-1">
                <h3 class="text-sm font-semibold leading-snug text-slate-900">{{ $s->perihal }}</h3>
                <p class="mt-0.5 text-xs text-slate-500">
                    {{ $s->asal_surat }}@if ($s->waktu_label) · {{ $s->waktu_label }}@endif @if ($s->tempat) ·
                    {{ $s->tempat }}@endif
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    @if ($s->iku)
                        <span class="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">
                            IKU {{ $s->iku->nomor }} · {{ $s->iku->sasaran->kode ?? '–' }}
                        </span>
                        <span class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($s->iku->nama, 80) }}</span>
                    @elseif ($s->non_iku)
                        <span
                            class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Non-IKU</span>
                    @else
                        <span class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-600">Belum
                            bertag IKU</span>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span
                    class="rounded-full px-2.5 py-1 text-xs font-medium {{ $adaLaporan ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                    Laporan {{ $adaLaporan }}/{{ $jumlah }}
                </span>
                <a href="{{ route('disposisi.show', $s) }}" class="{{ $btnSm }}">Detail</a>
            </div>
        </div>
    @empty
        <div
            class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center text-sm text-slate-600">
            Belum ada kegiatan pada tahun {{ $tahun }}.
        </div>
    @endforelse
</div>