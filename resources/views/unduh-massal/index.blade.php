<x-app-layout title="Unduh Massal">
    <x-slot name="header">
        <h2 class="text-2xl font-semibold leading-tight text-slate-900">Unduh Massal Dokumen</h2>
    </x-slot>

    @php
        $input = 'w-full h-9 sm:h-10 rounded-lg border-gray-300 text-sm text-gray-800 focus:border-blue-600 focus:ring-blue-600';
        $label = 'block text-[11px] sm:text-xs font-medium text-gray-600 mb-1';
        $btn = 'inline-flex items-center justify-center gap-1.5 h-9 px-4 rounded-md text-sm font-medium border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 transition';
        $btnPrimary = 'inline-flex items-center justify-center gap-1.5 h-9 px-4 rounded-md text-sm font-medium bg-blue-700 text-white hover:bg-blue-800 transition disabled:opacity-40 disabled:cursor-not-allowed';
        $card = 'bg-white border border-gray-200 rounded-xl';
        // Warna status dari satu sumber (App\Support\Warna)
        $dotStatus = array_map(fn($w) => $w['dot'], \App\Support\Warna::PETA['status']);
        $semuaKeys = $grup->flatMap(fn($g) => $g['docs']->pluck('key'))->values()->all();
    @endphp

    <x-halaman-kartu judul="Unduh Massal Dokumen" keterangan="Pilih memo, lalu unduh semua dokumennya sekaligus"
        ikon="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3">

            @if (session('error'))
                <div class="bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-sm text-red-800">
                    {{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 rounded-xl px-4 py-3 text-sm text-red-800">
                    {{ $errors->first() }}</div>
            @endif

            {{-- Ringkasan --}}
            <div class="{{ $card }} grid grid-cols-3 divide-x divide-gray-100 text-xs text-gray-500 sm:flex sm:flex-wrap sm:gap-x-8 sm:gap-y-2 sm:divide-x-0 sm:px-5 sm:py-3.5 sm:text-sm">
                <div class="px-3 py-2.5 sm:p-0"><b class="block text-base text-gray-900 sm:mr-1 sm:inline">{{ $totalMemo }}</b>memo</div>
                <div class="px-3 py-2.5 sm:p-0"><b class="block text-base text-gray-900 sm:mr-1 sm:inline">{{ $totalDok }}</b>dokumen</div>
                <div class="px-3 py-2.5 sm:p-0"><span class="hidden sm:inline">Batas per unduhan: </span><b class="block text-base text-gray-900 sm:mx-1 sm:inline">{{ $maks }}</b><span class="sm:hidden">maks/unduhan</span><span class="hidden sm:inline">dokumen</span></div>
            </div>

            {{-- Filter --}}
            <form method="GET" class="{{ $card }} p-3 sm:p-5"
                x-data="{ lanjut: {{ request()->hasAny(['jenis', 'tahap', 'pic', 'mak', 'min', 'maks', 'dari', 'sampai', 'unit']) ? 'true' : 'false' }} }">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
                    <div class="col-span-2">
                        <label class="{{ $label }}">Pencarian</label>
                        <input type="text" name="q" value="{{ request('q') }}"
                            placeholder="Nomor memo/SPP, uraian, PIC, pegawai, MAK" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $label }}">Jenis dokumen</label>
                        <select name="dok" class="{{ $input }}">
                            <option value="">Semua</option>
                            @foreach ($opsiJenisDok as $d)
                                <option value="{{ $d }}" @selected(request('dok') === $d)>{{ $d }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $label }}">Status</label>
                        <select name="status" class="{{ $input }}">
                            <option value="">Semua</option>
                            @foreach (['outstanding' => 'Outstanding', 'sakti' => 'SAKTI', 'sp2d' => 'SP2D', 'batal' => 'Batal'] as $k => $v)
                                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div x-show="lanjut" x-cloak class="mt-3 pt-3 border-t border-gray-100 sm:mt-4 sm:pt-4">
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
                        <div>
                            <label class="{{ $label }}">Jenis memo</label>
                            <select name="jenis" class="{{ $input }}">
                                <option value="">Semua</option>
                                @foreach ($opsiJenis as $j)
                                    <option value="{{ $j }}" @selected(request('jenis') === $j)>{{ $j }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="{{ $label }}">Tahap</label>
                            <select name="tahap" class="{{ $input }}">
                                <option value="">Semua</option>
                                @foreach ($opsiTahap as $t)
                                    <option value="{{ $t }}" @selected(request('tahap') === $t)>
                                        {{ ucfirst(str_replace('_', ' ', $t)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if ($lintasUnit)
                            <div>
                                <label class="{{ $label }}">Unit</label>
                                <select name="unit" class="{{ $input }}">
                                    <option value="">Semua</option>
                                    @foreach ($opsiUnit as $u)
                                        <option value="{{ $u }}" @selected(request('unit') === $u)>{{ $u }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div>
                            <label class="{{ $label }}">PIC</label>
                            <select name="pic" class="{{ $input }}">
                                <option value="">Semua</option>
                                @foreach ($opsiPic as $p)
                                    <option value="{{ $p }}" @selected(request('pic') === $p)>{{ $p }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="{{ $label }}">MAK</label>
                            <select name="mak" class="{{ $input }}">
                                <option value="">Semua</option>
                                @foreach ($opsiMak as $m)
                                    <option value="{{ $m }}" @selected(request('mak') === $m)>{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="{{ $label }}">Tanggal dari</label>
                            <input type="date" name="dari" value="{{ request('dari') }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label class="{{ $label }}">Tanggal sampai</label>
                            <input type="date" name="sampai" value="{{ request('sampai') }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label class="{{ $label }}">Nominal minimum</label>
                            <input type="text" inputmode="numeric" name="min" value="{{ request('min') }}"
                                placeholder="0" class="{{ $input }}">
                        </div>
                        <div>
                            <label class="{{ $label }}">Nominal maksimum</label>
                            <input type="text" inputmode="numeric" name="maks" value="{{ request('maks') }}"
                                placeholder="Tanpa batas" class="{{ $input }}">
                        </div>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-2 sm:mt-4">
                    <button class="{{ $btnPrimary }} max-sm:flex-1">Terapkan</button>
                    <a href="{{ route('unduh.index') }}" class="{{ $btn }} max-sm:flex-1">Reset</a>
                    <button type="button" @click="lanjut = !lanjut"
                        class="h-9 px-3 rounded-xl text-sm font-medium text-blue-600 hover:bg-blue-50 transition max-sm:w-full max-sm:rounded-md max-sm:bg-blue-50/60"
                        x-text="lanjut ? 'Sembunyikan filter lanjutan' : 'Filter lanjutan'"></button>
                    {{-- Tanda Terima Berkas (kontrol fisik): memo yang sudah punya nomor SPP/SPM, ikut filter di atas --}}
                    <div class="flex items-center gap-2 max-sm:w-full sm:ml-auto" title="Memo yang sudah punya nomor SPP/SPM (diisi Keuangan saat Input SAKTI), ikut filter di atas">
                        <a href="{{ route('unduh.tanda-terima', request()->except('page')) }}" target="_blank" class="{{ $btn }} max-sm:flex-1 max-sm:!px-3 {{ $jumlahTandaTerima ? '' : 'pointer-events-none opacity-50' }}" @unless ($jumlahTandaTerima) aria-disabled="true" @endunless>
                            <svg class="h-4 w-4 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
                            </svg>
                            Tanda Terima Berkas ({{ $jumlahTandaTerima }})
                        </a>
                        <a data-unduh href="{{ route('unduh.tanda-terima', array_merge(request()->except('page'), ['format' => 'xlsx'])) }}" class="{{ $btn }} !px-3 {{ $jumlahTandaTerima ? '' : 'pointer-events-none opacity-50' }}" title="Unduh Tanda Terima Berkas versi Excel">xlsx</a>
                    </div>
                    <a data-unduh href="{{ route('unduh.excel', request()->query()) }}" class="{{ $btn }} max-sm:w-full">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Ekspor Excel ({{ $totalDok }})
                    </a>
                </div>
            </form>

            {{-- Daftar memo --}}
            <form method="POST" action="{{ route('unduh.zip') }}" data-unduh x-ref="form" x-data="{
                    dipilih: [],
                    maks: {{ $maks }},
                    semua: @js($semuaKeys),
                    toggleMemo(keys, on) {
                        if (on) { keys.forEach(k => { if (!this.dipilih.includes(k) && this.dipilih.length < this.maks) this.dipilih.push(k) }) }
                        else { this.dipilih = this.dipilih.filter(k => !keys.includes(k)) }
                    },
                    penuh(keys) { return keys.length > 0 && keys.every(k => this.dipilih.includes(k)) },
                    unduhSatu(keys, tombol) { this.dipilih = keys.slice(0, this.maks); this.$nextTick(() => { this.$refs.form._pemicu = tombol; this.$refs.form.requestSubmit() }) },
                    semuaTerpilih() { return this.semua.length > 0 && this.dipilih.length === Math.min(this.semua.length, this.maks) },
                    toggleSemua(on) { this.dipilih = on ? this.semua.slice(0, this.maks) : [] }
                }" class="space-y-3">
                @csrf

                {{-- Bar aksi --}}
                <div
                    class="{{ $card }} sticky top-[calc(60px+var(--sat,0px))] lg:top-16 z-20 shadow-sm px-3 py-2 sm:px-4 sm:py-2.5 flex flex-wrap items-center gap-x-4 gap-y-2">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 cursor-pointer">
                        <input type="checkbox" :checked="semuaTerpilih()" @change="toggleSemua($event.target.checked)"
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-600">
                        Pilih semua
                        @if (count($semuaKeys) > $maks)
                            <span class="text-xs font-normal text-gray-400">(maks. {{ $maks }} dari
                                {{ count($semuaKeys) }})</span>
                        @endif
                    </label>
                    <div class="text-xs text-gray-500 max-sm:ml-auto sm:text-sm"><span class="hidden sm:inline">Dipilih </span><b class="text-gray-900" x-text="dipilih.length"></b><span class="sm:hidden">/{{ $maks }} dipilih</span><span class="hidden sm:inline">
                        dari {{ $maks }} dokumen</span></div>
                    <label class="inline-flex items-center gap-2 text-xs text-gray-600 cursor-pointer sm:text-sm">
                        <input type="checkbox" name="sertakan_excel" value="1" checked
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-600">
                        Sertakan rekap Excel
                    </label>
                    <div class="ml-auto flex gap-2">
                        <button type="button" x-show="dipilih.length" x-cloak @click="dipilih = []"
                            class="{{ $btn }} !h-8 !px-3 !text-xs">Kosongkan</button>
                        <button type="submit" :disabled="dipilih.length === 0"
                            class="{{ $btnPrimary }} !h-8 !px-3 !text-xs">Unduh ZIP terpilih</button>
                    </div>
                </div>

                @forelse ($grup as $g)
                    @php
                        $m = $g['memo'];
                        $keys = $g['docs']->pluck('key')->values()->all();
                    @endphp
                    <div class="{{ $card }} overflow-hidden" x-data="{ buka: false }">
                        <div class="p-3 sm:p-5 flex gap-3 sm:gap-3.5 items-start">
                            <input type="checkbox"
                                class="mt-0.5 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-600 shrink-0"
                                :checked="penuh(@js($keys))" @change="toggleMemo(@js($keys), $event.target.checked)">

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <span class="text-[13.5px] font-semibold text-gray-900 break-all sm:text-base">{{ $m['nomor_memo'] }}</span>
                                    @if ($m['nomor_spp_tampil'] ?? null)
                                        <span class="inline-flex items-center rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ $m['jenis_spp_tampil'] }} {{ $m['nomor_spp_tampil'] }}</span>
                                    @endif
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-600">
                                        <span
                                            class="h-2 w-2 rounded-full {{ $dotStatus[$m['status']] ?? 'bg-gray-400' }}"></span>
                                        {{ ucfirst($m['status']) }}
                                    </span>
                                    <span class="text-xs text-gray-500">
                                        {{ $m['jenis_label'] }}@if ($m['label']) · {{ $m['label'] }}@endif
                                    </span>
                                </div>

                                <p class="mt-1 text-[13px] leading-snug text-gray-700 break-words line-clamp-3 sm:mt-1.5 sm:text-sm sm:leading-relaxed sm:line-clamp-none">{{ $m['uraian'] }}</p>

                                <dl
                                    class="mt-2.5 pt-2.5 border-t border-gray-100 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-x-4 gap-y-2 sm:mt-3 sm:pt-3 sm:gap-y-3 [&_dd]:max-sm:text-[13px]">
                                    <div>
                                        <dt class="text-[11px] text-gray-400">Tanggal</dt>
                                        <dd class="text-sm text-gray-900">
                                            {{ $m['tgl_memo']?->translatedFormat('d M Y') ?? '-' }}</dd>
                                    </div>
                                    @if ($lintasUnit)
                                        <div>
                                            <dt class="text-[11px] text-gray-400">Unit</dt>
                                            <dd class="text-sm text-gray-900">{{ $m['unit'] ?? '-' }}</dd>
                                        </div>
                                    @endif
                                    <div>
                                        <dt class="text-[11px] text-gray-400">PIC</dt>
                                        <dd class="text-sm text-gray-900 break-words">{{ $m['pic'] }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px] text-gray-400">MAK</dt>
                                        <dd class="text-sm text-gray-900 break-all">{{ $m['mak'] ?? '-' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px] text-gray-400">Nominal</dt>
                                        <dd class="text-sm font-semibold text-gray-900">Rp
                                            {{ number_format((int) $m['nominal_memo'], 0, ',', '.') }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px] text-gray-400">Nomor {{ $m['jenis_spp_tampil'] ?? 'SPP/SPM' }}</dt>
                                        @if ($m['nomor_spp_tampil'] ?? null)
                                            <dd class="text-sm font-semibold text-gray-900 break-all">{{ $m['nomor_spp_tampil'] }}</dd>
                                        @else
                                            <dd class="text-sm text-gray-400">Belum diisi</dd>
                                        @endif
                                    </div>
                                </dl>

                                <div class="mt-3 grid grid-cols-2 gap-2 sm:mt-4 sm:flex sm:flex-wrap">
                                    <button type="button" @click="unduhSatu(@js($keys), $el)"
                                        class="{{ $btnPrimary }} !h-8 !px-3 !text-xs">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                        </svg>
                                        <span class="whitespace-nowrap"><span class="hidden sm:inline">Unduh memo ini </span><span class="sm:hidden">Unduh </span>({{ count($keys) }})</span>
                                    </button>
                                    <button type="button" @click="buka = !buka" class="{{ $btn }} !h-8 !px-3 !text-xs">
                                        <span x-text="buka ? 'Sembunyikan dokumen' : 'Lihat dokumen'"></span>
                                        <svg class="h-3.5 w-3.5 transition-transform" :class="buka ? 'rotate-180' : ''"
                                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div x-show="buka" x-cloak class="border-t border-gray-200 bg-gray-50 px-3 py-3 sm:px-5 sm:py-4">
                            <h4 class="text-xs font-semibold text-gray-500 mb-2">Dokumen dalam memo ini</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                @foreach ($g['docs'] as $d)
                                    <label
                                        class="flex items-center gap-2.5 bg-white border border-gray-200 rounded-lg px-3 py-2 cursor-pointer hover:border-gray-400 transition">
                                        <input type="checkbox" name="keys[]" value="{{ $d['key'] }}" x-model="dipilih"
                                            :disabled="dipilih.length >= maks && !dipilih.includes('{{ $d['key'] }}')"
                                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-600 shrink-0">
                                        <span class="min-w-0">
                                            <span
                                                class="block text-[13px] font-semibold text-gray-800">{{ $d['jenis_dok'] }}</span>
                                            @if ($d['pegawai'])
                                                <span class="block text-xs text-gray-500 break-words">{{ $d['pegawai'] }}</span>
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="{{ $card }} px-6 py-14 text-center text-sm text-gray-400">
                        Nggak ada dokumen yang cocok sama filternya.
                    </div>
                @endforelse

                @if ($totalMemo > $grup->count())
                    <p class="text-center text-xs text-gray-400">Menampilkan {{ $grup->count() }} memo teratas dari
                        {{ $totalMemo }}. Persempit dengan filter.</p>
                @endif
            </form>
    </x-halaman-kartu>
</x-app-layout>