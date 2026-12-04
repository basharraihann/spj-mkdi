@php
    $btnPrimary = 'inline-flex items-center gap-2 rounded-lg bg-blue-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100';
    $btnSm = 'inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-100 disabled:cursor-not-allowed disabled:opacity-60';
    $btnIcon = 'inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 focus:outline-none focus-visible:ring-4 focus-visible:ring-red-100';
    $ikPlus = 'M12 4.5v15m7.5-7.5h-15';
    $ikSparkle = 'M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z';
@endphp

<div class="space-y-5" x-data="{ picker: false }" @buka-picker.window="picker = true">
    {{-- Pesan sistem --}}
    @if (session('galat'))
        <div class="flex items-start gap-2.5 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
            <p>{{ session('galat') }}</p>
        </div>
    @endif

    @if (session('status'))
        <div class="flex items-start gap-2.5 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p>{{ session('status') }}</p>
        </div>
    @endif

    {{-- Judul halaman + aksi utama --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Ringkasan rapat</h2>
            <p class="mt-0.5 text-sm text-slate-500">{{ $ringkasan->count() }} ringkasan pada tahun {{ $tahun }}.</p>
        </div>
        <button type="button" @click="picker = !picker" :aria-expanded="picker" class="{{ $btnPrimary }}">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikPlus }}"/></svg>
            <span x-text="picker ? 'Tutup pilihan kegiatan' : 'Pilih kegiatan untuk diringkas'"></span>
        </button>
    </div>

    {{-- Pemilih kegiatan: folder Sasaran > IKU > kegiatan --}}
    <div x-show="picker" x-cloak>
        @include('kinerja._pilih-kegiatan')
    </div>

    @if ($ringkasan->count() > 1)
        <div class="flex items-center gap-3 px-1 text-xs">
            <button type="button" class="font-medium text-slate-600 hover:underline" @click="$dispatch('rk-buka')">Buka semua ringkasan</button>
            <button type="button" class="font-medium text-slate-600 hover:underline" @click="$dispatch('rk-tutup')">Tutup semua ringkasan</button>
        </div>
    @endif

    @forelse ($ringkasan as $r)
        @php
            $sumber = collect($r->surat_ids)->map(fn($id) => $suratMap->get($id))->filter();
            $ikuUnik = $sumber->pluck('iku')->filter()->unique('id');
        @endphp
        <article x-data="{ buka: false, sumber: false }" @rk-buka.window="buka = true" @rk-tutup.window="buka = false"
            class="overflow-hidden rounded-2xl border border-l-4 border-slate-200 border-l-indigo-500 bg-white">
            <header class="flex flex-wrap items-start justify-between gap-4 px-5 pb-4 pt-5">
                <div class="rk-kiri min-w-0 flex-1 cursor-pointer" role="button" tabindex="0" :aria-expanded="buka"
                    @click="buka = !buka" @keydown.enter.prevent="buka = !buka" @keydown.space.prevent="buka = !buka">
                    <div class="flex items-start gap-2.5">
                        <span class="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-indigo-50 text-indigo-600">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                        </span>
                        <h3 class="min-w-0 flex-1 text-base font-semibold leading-snug text-slate-900">{{ $r->judul }}</h3>
                        <span class="mt-0.5 shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium {{ $r->isi ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $r->isi ? 'Sudah diringkas' : 'Belum diringkas' }}</span>
                        <svg class="mt-1 h-4 w-4 shrink-0 text-slate-400 transition-transform" :class="buka ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                    </div>

                    <p class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1.5">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                            {{ $r->created_at->translatedFormat('d M Y H:i') }}
                        </span>
                        @if ($r->pembuat)
                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                                {{ $r->pembuat->name }}
                            </span>
                        @endif
                        <span>{{ $sumber->count() }} kegiatan</span>
                    </p>

                    @if ($ikuUnik->isNotEmpty() || $sumber->contains(fn($s) => !$s->iku))
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ($ikuUnik as $i)
                                <span class="inline-flex items-center gap-1.5 rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                    <span class="font-semibold text-blue-700">IKU {{ $i->nomor }}</span>
                                    <span class="text-slate-500">{{ $i->sasaran->kode ?? '–' }}</span>
                                </span>
                            @endforeach
                            @if ($sumber->contains(fn($s) => !$s->iku))
                                <span class="inline-flex rounded-md border border-dashed border-slate-300 px-2 py-0.5 text-xs font-medium text-slate-500">Non-IKU / belum bertag</span>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="flex shrink-0 items-center gap-2" @click.stop>
                    <form method="POST" action="{{ route('kinerja.ringkas.ai', $r) }}" data-progres>
                        @csrf
                        <button type="submit" class="{{ $btnSm }}">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikSparkle }}"/></svg>
                            {{ $r->isi ? 'Ringkas ulang dengan AI' : 'Ringkas dengan AI' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('kinerja.ringkas.hapus', $r) }}" id="hapus-ringkasan-{{ $r->id }}">
                        @csrf @method('DELETE')
                        <button type="button" onclick="confirmDelete('hapus-ringkasan-{{ $r->id }}', 'ringkasan ini')" class="{{ $btnIcon }}" title="Hapus ringkasan" aria-label="Hapus ringkasan">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                        </button>
                    </form>
                </div>
            </header>

            <div x-show="buka" x-cloak class="border-t border-slate-100">
            {{-- Hasil ringkasan --}}
            <div class="px-5 pb-5 pt-4">
                @if ($r->isi)
                    <div id="ringkasan-ai-{{ $r->id }}" class="rounded-xl bg-slate-50 px-5 py-4">
                        <p class="mb-2 text-xs font-medium text-slate-500">Ringkasan</p>
                        <div class="max-w-3xl whitespace-pre-line text-sm leading-7 text-slate-700">{{ $r->isi }}</div>
                    </div>
                @else
                    <div id="ringkasan-ai-{{ $r->id }}" class="flex items-start gap-3 rounded-xl border border-dashed border-slate-300 px-5 py-4">
                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikSparkle }}"/></svg>
                        <p class="text-sm text-slate-500">Belum diringkas. Klik <b class="font-medium text-slate-700">Ringkas dengan AI</b> untuk membuat ringkasan dari laporan kegiatan di bawah.</p>
                    </div>
                @endif
            </div>

            {{-- Kegiatan sumber --}}
            <div class="border-t border-slate-100">
                <button type="button" @click="sumber = !sumber" :aria-expanded="sumber"
                    class="flex w-full items-center justify-between gap-3 px-5 py-3 text-left text-sm transition hover:bg-slate-50 focus:outline-none focus-visible:ring-4 focus-visible:ring-inset focus-visible:ring-blue-100">
                    <span class="font-medium text-slate-700">
                        Kegiatan sumber
                        <span class="ml-1 rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-600">{{ $sumber->count() }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-blue-700">
                        <span x-text="sumber ? 'Sembunyikan' : 'Lihat'"></span>
                        <svg class="h-4 w-4 transition-transform" :class="sumber ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/></svg>
                    </span>
                </button>

                <ul x-show="sumber" x-cloak class="divide-y divide-slate-100 border-t border-slate-100 bg-slate-50/60">
                    @foreach ($sumber as $s)
                        @php $tgl = \Illuminate\Support\Carbon::parse($s->tanggal_kegiatan ?? $s->tanggal_terima); @endphp
                        <li class="flex gap-4 px-5 py-4">
                            <div class="w-12 shrink-0 text-center">
                                <p class="text-lg font-semibold leading-none tabular-nums text-slate-800">{{ $tgl->format('d') }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $tgl->translatedFormat('M Y') }}</p>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ $s->perihal }}</p>
                                    @if ($s->iku)
                                        <span class="rounded-md bg-white px-1.5 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-slate-200">IKU {{ $s->iku->nomor }}</span>
                                    @endif
                                </div>

                                @forelse ($s->disposisi->where('ikut', 0)->whereNotNull('selesai_at') as $d)
                                    <div class="mt-3">
                                        <p class="text-xs font-medium text-slate-700">{{ $d->kepada->name ?? '–' }}</p>
                                        <p class="mt-0.5 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $d->laporan ?: '(selesai tanpa laporan teks)' }}</p>
                                    </div>
                                @empty
                                    <p class="mt-2 text-xs text-slate-400">Belum ada disposisi yang diselesaikan.</p>
                                @endforelse
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
            </div>
        </article>
    @empty
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
            <span class="mx-auto grid h-12 w-12 place-items-center rounded-xl bg-slate-100 text-slate-500">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
            </span>
            <h3 class="mt-4 text-sm font-semibold text-slate-900">Belum ada ringkasan pada tahun {{ $tahun }}</h3>
            <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">
                Klik <b class="font-medium text-slate-700">Pilih kegiatan</b>, buka folder sasaran dan IKU, centang kegiatannya, lalu klik <b class="font-medium text-slate-700">Buat ringkasan</b>.
            </p>
            <button type="button" @click="$dispatch('buka-picker')" class="{{ $btnPrimary }} mt-5">Pilih kegiatan</button>
        </div>
    @endforelse
</div>

<style>.rk-kiri{flex:1 1 100%}@media (min-width:640px){.rk-kiri{flex:1 1 0%}}</style>

@include('kinerja._progres-ai')
