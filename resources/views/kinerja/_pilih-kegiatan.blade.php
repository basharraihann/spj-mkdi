{{--
    Pilih kegiatan untuk diringkas, bentuk folder: Sasaran Kegiatan > IKU > kegiatan.
    Centang folder = pilih semua kegiatan di dalamnya. Dikirim ke kinerja.ringkas.
    Variabel dari halaman: $sasaran, $kegPerIku, $tahun.
--}}
@php
    $ids = fn($koleksi) => $koleksi->pluck('id')->map(fn($v) => (string) $v)->values()->all();
    $folderBawaan = [
        'non' => ['nama' => 'Non-IKU', 'sub' => 'Kegiatan di luar IKU'],
        'belum' => ['nama' => 'Belum bertag IKU', 'sub' => 'Perlu dilengkapi'],
    ];
    $totalKeg = $kegPerIku->flatten(1)->count();
    $svgFolder = 'M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z';
    $svgFolderBuka = 'M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 00-1.883 2.542l.857 6a2.25 2.25 0 002.227 1.932H19.05a2.25 2.25 0 002.227-1.932l.857-6a2.25 2.25 0 00-1.883-2.542m-16.5 0V6A2.25 2.25 0 016 3.75h3.879a1.5 1.5 0 011.06.44l2.122 2.12a1.5 1.5 0 001.06.44H18A2.25 2.25 0 0120.25 9v.776';
    $svgPanah = 'M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z';
@endphp

<form method="POST" action="{{ route('kinerja.ringkas') }}" data-progres class="space-y-3 rounded-2xl border border-slate-200 bg-slate-50/60 p-4"
    x-data="{
        dipilih: [],
        semua(ids) { return ids.length > 0 && ids.every((i) => this.dipilih.includes(i)); },
        sebagian(ids) { return ids.some((i) => this.dipilih.includes(i)) && !this.semua(ids); },
        ubah(ids, cek) {
            if (cek) { ids.forEach((i) => { if (!this.dipilih.includes(i)) this.dipilih.push(i); }); }
            else { this.dipilih = this.dipilih.filter((i) => !ids.includes(i)); }
        },
    }">
    @csrf
    <input type="hidden" name="tahun" value="{{ $tahun }}">

    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
        <p class="font-semibold text-slate-800">Pilih kegiatan {{ $tahun }}
            <span class="font-normal text-slate-500">· {{ $totalKeg }} kegiatan</span></p>
        <span class="text-slate-300">|</span>
        <button type="button" class="font-medium text-slate-600 hover:underline" @click="$dispatch('folder-buka')">Buka semua folder</button>
        <button type="button" class="font-medium text-slate-600 hover:underline" @click="$dispatch('folder-tutup')">Tutup semua folder</button>
        <button type="button" class="font-medium text-slate-600 hover:underline" @click="dipilih = []">Kosongkan pilihan</button>
    </div>

    @if ($sasaran->isEmpty() && $totalKeg === 0)
        <p class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-8 text-center text-sm text-slate-500">Belum ada sasaran, IKU, atau kegiatan pada tahun {{ $tahun }}.</p>
    @endif

    {{-- Level 1: Sasaran Kegiatan --}}
    @foreach ($sasaran as $s)
        @php
            $idSasaran = collect($s->iku)->flatMap(fn($i) => $ids($kegPerIku->get((string) $i->id, collect())))->all();
        @endphp
        <div x-data="{ buka: false }" @folder-buka.window="buka = true" @folder-tutup.window="buka = false"
            class="rounded-xl border border-slate-200 bg-white">
            <div class="flex items-center gap-2.5 px-3 py-2.5">
                <input type="checkbox" @disabled(!$idSasaran) :checked="semua(@js($idSasaran))"
                    x-effect="$el.indeterminate = sebagian(@js($idSasaran))"
                    @change="ubah(@js($idSasaran), $event.target.checked)"
                    aria-label="Pilih semua kegiatan sasaran {{ $s->kode }}"
                    class="h-4 w-4 shrink-0 rounded border-slate-300 text-blue-600 focus:ring-blue-500 disabled:opacity-40">
                <button type="button" @click="buka = !buka" :aria-expanded="buka" class="flex min-w-0 flex-1 items-center gap-2.5 text-left">
                    <svg class="h-5 w-5 shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path x-show="!buka" stroke-linecap="round" stroke-linejoin="round" d="{{ $svgFolder }}"/>
                        <path x-show="buka" x-cloak stroke-linecap="round" stroke-linejoin="round" d="{{ $svgFolderBuka }}"/>
                    </svg>
                    <span class="rounded-md bg-blue-600 px-2 py-0.5 text-xs font-bold text-white">{{ $s->kode }}</span>
                    <span class="min-w-0 flex-1 text-sm font-semibold leading-snug text-slate-900">{{ $s->nama }}</span>
                    <span class="shrink-0 rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-600">{{ count($idSasaran) }} kegiatan</span>
                    <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform" :class="buka ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="{{ $svgPanah }}" clip-rule="evenodd"/></svg>
                </button>
            </div>

            <div x-show="buka" x-cloak class="space-y-2 border-t border-slate-100 px-3 py-3 sm:pl-9">
                {{-- Level 2: IKU --}}
                @forelse ($s->iku as $i)
                    @php
                        $kegIku = $kegPerIku->get((string) $i->id, collect());
                        $idIku = $ids($kegIku);
                    @endphp
                    <div x-data="{ buka: false }" @folder-buka.window="buka = true" @folder-tutup.window="buka = false"
                        class="rounded-lg border border-slate-200 bg-slate-50/60">
                        <div class="flex items-center gap-2.5 px-3 py-2">
                            <input type="checkbox" @disabled(!$idIku) :checked="semua(@js($idIku))"
                                x-effect="$el.indeterminate = sebagian(@js($idIku))"
                                @change="ubah(@js($idIku), $event.target.checked)"
                                aria-label="Pilih semua kegiatan IKU {{ $i->nomor }}"
                                class="h-4 w-4 shrink-0 rounded border-slate-300 text-blue-600 focus:ring-blue-500 disabled:opacity-40">
                            <button type="button" @click="buka = !buka" :aria-expanded="buka" class="flex min-w-0 flex-1 items-center gap-2.5 text-left">
                                <svg class="h-5 w-5 shrink-0 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path x-show="!buka" stroke-linecap="round" stroke-linejoin="round" d="{{ $svgFolder }}"/>
                                    <path x-show="buka" x-cloak stroke-linecap="round" stroke-linejoin="round" d="{{ $svgFolderBuka }}"/>
                                </svg>
                                <span class="shrink-0 rounded-md bg-white px-1.5 py-0.5 text-xs font-semibold text-blue-700 ring-1 ring-slate-200">IKU {{ $i->nomor }}</span>
                                <span class="min-w-0 flex-1 text-[13px] font-medium leading-snug text-slate-800">{{ $i->nama }}</span>
                                <span class="shrink-0 rounded-md bg-white px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-600 ring-1 ring-slate-200">{{ $kegIku->count() }}</span>
                                <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform" :class="buka ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="{{ $svgPanah }}" clip-rule="evenodd"/></svg>
                            </button>
                        </div>

                        {{-- Level 3: kegiatan --}}
                        <div x-show="buka" x-cloak class="space-y-2 border-t border-slate-200 px-3 py-3 sm:pl-9">
                            @forelse ($kegIku as $sr)
                                @include('kinerja._kegiatan-item', ['s' => $sr, 'pilih' => true])
                            @empty
                                <p class="text-xs text-slate-400">Belum ada kegiatan untuk IKU ini.</p>
                            @endforelse
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada IKU pada sasaran ini.</p>
                @endforelse
            </div>
        </div>
    @endforeach

    {{-- Kegiatan di luar IKU / belum bertag --}}
    @foreach ($folderBawaan as $kunci => $meta)
        @php
            $kegBawaan = $kegPerIku->get($kunci, collect());
            $idBawaan = $ids($kegBawaan);
        @endphp
        @if ($kegBawaan->isNotEmpty())
            <div x-data="{ buka: false }" @folder-buka.window="buka = true" @folder-tutup.window="buka = false"
                class="rounded-xl border border-slate-200 bg-white">
                <div class="flex items-center gap-2.5 px-3 py-2.5">
                    <input type="checkbox" :checked="semua(@js($idBawaan))"
                        x-effect="$el.indeterminate = sebagian(@js($idBawaan))"
                        @change="ubah(@js($idBawaan), $event.target.checked)"
                        aria-label="Pilih semua kegiatan {{ $meta['nama'] }}"
                        class="h-4 w-4 shrink-0 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <button type="button" @click="buka = !buka" :aria-expanded="buka" class="flex min-w-0 flex-1 items-center gap-2.5 text-left">
                        <svg class="h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path x-show="!buka" stroke-linecap="round" stroke-linejoin="round" d="{{ $svgFolder }}"/>
                            <path x-show="buka" x-cloak stroke-linecap="round" stroke-linejoin="round" d="{{ $svgFolderBuka }}"/>
                        </svg>
                        <span class="text-sm font-semibold text-slate-900">{{ $meta['nama'] }}</span>
                        <span class="flex-1 text-xs text-slate-500">{{ $meta['sub'] }}</span>
                        <span class="shrink-0 rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-600">{{ $kegBawaan->count() }} kegiatan</span>
                        <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform" :class="buka ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="{{ $svgPanah }}" clip-rule="evenodd"/></svg>
                    </button>
                </div>
                <div x-show="buka" x-cloak class="space-y-2 border-t border-slate-100 px-3 py-3 sm:pl-9">
                    @foreach ($kegBawaan as $sr)
                        @include('kinerja._kegiatan-item', ['s' => $sr, 'pilih' => true])
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach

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
