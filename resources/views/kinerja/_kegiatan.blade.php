@php
    $btnSm = 'inline-flex items-center justify-center rounded-md border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50';
    $ikuList = $sasaran->flatMap(fn($s) => $s->iku);
    $semuaId = $daftarSurat->pluck('id')->map(fn($v) => (string) $v)->values();
@endphp

<div class="space-y-4">
    {{-- Filter IKU (form GET terpisah) --}}
    <form method="GET" action="{{ route('kinerja.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="hidden" name="tampil" value="kegiatan">
        <input type="hidden" name="tahun" value="{{ $tahun }}">
        <select name="iku" onchange="this.form.submit()"
            class="max-w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100">
            <option value="">Semua IKU</option>
            @foreach ($ikuList as $i)
                <option value="{{ $i->id }}" @selected(request('iku') == $i->id)>IKU {{ $i->nomor }} ·
                    {{ \Illuminate\Support\Str::limit($i->nama, 70) }}
                </option>
            @endforeach
        </select>
        <span class="text-sm text-slate-500">{{ $daftarSurat->count() }} kegiatan</span>
    </form>

    {{-- Form pilih kegiatan untuk diringkas --}}
    <form method="POST" action="{{ route('kinerja.ringkas') }}" x-data="{ dipilih: [] }" class="space-y-3">
        @csrf
        <input type="hidden" name="tahun" value="{{ $tahun }}">

        @if ($daftarSurat->isNotEmpty())
            <div class="flex items-center gap-3 px-1 text-xs text-slate-500">
                <button type="button" class="font-medium text-blue-700 hover:underline"
                    @click="dipilih = {{ $semuaId->toJson() }}">Pilih semua</button>
                <button type="button" class="font-medium text-slate-600 hover:underline"
                    @click="dipilih = []">Kosongkan</button>
                <span class="text-slate-300">|</span>
                <button type="button" class="font-medium text-slate-600 hover:underline"
                    @click="$dispatch('keg-buka')">Buka semua</button>
                <button type="button" class="font-medium text-slate-600 hover:underline"
                    @click="$dispatch('keg-tutup')">Tutup semua</button>
                <span class="hidden sm:inline">· Centang kegiatannya, nanti kami bikinkan ringkasan.</span>
            </div>
        @endif

        @forelse ($daftarSurat as $s)
            @php
                $tgl = \Illuminate\Support\Carbon::parse($s->tanggal_kegiatan ?? $s->tanggal_terima);
                // Hasil penyelesaian disposisi: yang sudah diselesaikan penerima (bukan feedback).
                $penerima = $s->disposisi->where('ikut', 0);
                $selesai = $penerima->whereNotNull('selesai_at');
                // Penerima yang ikut selesai karena rekannya sudah melapor tidak ditampilkan ulang laporannya
                $pelapor = $selesai->filter(fn($d) => empty($d->selesai_oleh_id ?? null));
                $jumlah = $penerima->count();
            @endphp
            <div x-data="{ buka: false }" @keg-buka.window="buka = true" @keg-tutup.window="buka = false"
                class="rounded-xl border bg-white transition"
                :class="dipilih.includes('{{ $s->id }}') ? 'border-blue-400 ring-2 ring-blue-100' : 'border-slate-200'">
                <div class="flex flex-wrap items-center gap-4 px-5 py-4">
                    <input type="checkbox" name="surat_id[]" value="{{ $s->id }}" x-model="dipilih"
                        class="h-5 w-5 shrink-0 rounded border-slate-300 text-blue-600 focus:ring-blue-500">

                    <div class="w-14 shrink-0 text-center">
                        <p class="text-xs font-semibold text-orange-500">{{ $tgl->translatedFormat('D') }}</p>
                        <p class="text-2xl font-bold leading-none text-orange-500">{{ $tgl->format('d') }}</p>
                        <p class="text-xs text-slate-500">{{ $tgl->translatedFormat('M Y') }}</p>
                    </div>

                    <div class="min-w-0 flex-1 cursor-pointer" @click="buka = !buka">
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
                                <span
                                    class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($s->iku->nama, 80) }}</span>
                            @elseif ($s->non_iku)
                                <span
                                    class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">Non-IKU</span>
                            @else
                                <span
                                    class="inline-flex rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-600">Belum
                                    bertag IKU</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="buka = !buka"
                            class="rounded-full px-2.5 py-1 text-xs font-medium {{ $selesai->count() ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-amber-50 text-amber-700' }}">
                            Selesai {{ $selesai->count() }}/{{ $jumlah }}
                        </button>
                        <x-tombol-aksi jenis="lihat" :href="route('disposisi.show', $s)">Detail</x-tombol-aksi>
                        <button type="button" @click="buka = !buka" :aria-expanded="buka" aria-label="Buka atau tutup detail kegiatan"
                            class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-50">
                            <svg class="h-4 w-4 transition-transform" :class="buka ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Detail kegiatan + hasil rapat per penerima --}}
                <div x-show="buka" x-cloak class="space-y-3 border-t border-slate-100 bg-slate-50/60 px-5 py-4">
                    <dl class="grid gap-x-6 gap-y-2 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm sm:grid-cols-2">
                        @foreach ([
                            'Asal surat' => $s->asal_surat,
                            'Nomor surat' => $s->nomor_surat,
                            'Waktu' => $tgl->translatedFormat('l, d F Y') . ($s->waktu_label ? ' · ' . $s->waktu_label : ''),
                            'Tempat' => $s->tempat,
                        ] as $label => $nilai)
                            @if ($nilai)
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ $label }}</dt>
                                    <dd class="text-slate-800">{{ $nilai }}</dd>
                                </div>
                            @endif
                        @endforeach
                        @if ($s->iku)
                            <div class="sm:col-span-2">
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">IKU</dt>
                                <dd class="text-slate-800">IKU {{ $s->iku->nomor }} · {{ $s->iku->nama }}</dd>
                            </div>
                        @endif
                        @if ($s->isi_ringkas)
                            <div class="sm:col-span-2">
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Ringkasan surat</dt>
                                <dd class="whitespace-pre-line text-slate-700">{{ $s->isi_ringkas }}</dd>
                            </div>
                        @endif
                        @if ($s->link_daring || $s->link_berkas)
                            <div class="flex flex-wrap gap-3 sm:col-span-2">
                                @if ($s->link_daring)
                                    <a href="{{ $s->link_daring }}" target="_blank" rel="noopener noreferrer" class="text-xs font-medium text-blue-700 hover:underline">Link rapat daring</a>
                                @endif
                                @if ($s->link_berkas)
                                    <a href="{{ $s->link_berkas }}" target="_blank" rel="noopener noreferrer" class="text-xs font-medium text-blue-700 hover:underline">Link berkas surat</a>
                                @endif
                            </div>
                        @endif
                    </dl>

                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Hasil tindak lanjut</p>
                    @forelse ($pelapor as $d)
                        <div class="rounded-lg border border-slate-200 bg-white px-4 py-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-slate-700">
                                    {{ $d->kepada->name ?? '–' }}
                                    <span class="font-normal text-slate-400">· selesai
                                        {{ $d->selesai_at->translatedFormat('d M Y H:i') }}</span>
                                </p>
                                @if ($d->laporan_link ?? null)
                                    <a href="{{ $d->laporan_link }}" target="_blank" rel="noopener noreferrer"
                                        class="text-xs font-medium text-blue-700 hover:underline">Link Google Drive</a>
                                @endif
                                @if ($d->laporan_file_path)
                                    <a href="{{ route('disposisi.laporan-berkas', $d) }}" target="_blank"
                                        class="text-xs font-medium text-blue-700 hover:underline">
                                        {{ $d->laporan_file_name ?: 'Berkas laporan' }}
                                    </a>
                                @endif
                            </div>
                            @if ($d->laporan)
                                <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $d->laporan }}</p>
                            @else
                                <p class="mt-1 text-sm text-slate-400">Diselesaikan tanpa laporan teks.</p>
                            @endif
                            @if ($d->laporan_file_teks ?? null)
                                <details class="mt-1.5 text-xs">
                                    <summary class="cursor-pointer font-medium text-blue-700">Teks dari PDF (hasil baca otomatis)</summary>
                                    <p class="mt-1 max-h-48 overflow-y-auto whitespace-pre-line rounded-md bg-slate-50 p-2 text-slate-700">{{ \Illuminate\Support\Str::limit($d->laporan_file_teks, 4000) }}</p>
                                </details>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada disposisi yang diselesaikan.</p>
                    @endforelse
                </div>
            </div>
        @empty
            <div
                class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center text-sm text-slate-600">
                Belum ada kegiatan di tahun {{ $tahun }} nih.
            </div>
        @endforelse

        {{-- Bar aksi: muncul kalau ada yang dicentang --}}
        <div x-show="dipilih.length" x-cloak
            class="sticky bottom-4 z-10 flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-lg">
            <p class="text-sm font-semibold text-slate-800"><span x-text="dipilih.length"></span> kegiatan dipilih</p>
            <input type="text" name="judul" maxlength="150" placeholder="Judul ringkasan (opsional)"
                class="min-w-[14rem] flex-1 rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100">
            <button type="submit"
                class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                Buat ringkasan
            </button>
        </div>
    </form>
</div>