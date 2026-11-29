<x-app-layout title="Master IKU">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-slate-800">Master IKU</h2>
                <p class="mt-0.5 text-sm text-slate-500">Sasaran Kegiatan dan Indikator Kinerja per tahun. Dipakai untuk menandai disposisi.</p>
            </div>
            <form method="GET" action="{{ route('iku.index') }}" class="flex items-center gap-2">
                <label for="tahun" class="text-sm text-slate-600">Tahun</label>
                <select id="tahun" name="tahun" onchange="this.form.submit()"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100">
                    @foreach ($tahunList as $t)
                        <option value="{{ $t }}" @selected($t == $tahun)>{{ $t }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </x-slot>

    @php
        $in = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100';
        $lb = 'mb-1 block text-xs font-medium text-slate-600';
        $btn = 'inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200';
        $btn2 = 'inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50';
    @endphp

    <div class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <ul class="list-disc space-y-0.5 pl-5">
                    @foreach ($errors->unique() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Ringkasan penandaan surat --}}
        <div class="grid grid-cols-3 gap-3 text-center">
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-2xl font-bold text-slate-900">{{ $ringkas['iku'] }}</p>
                <p class="text-xs text-slate-500">Surat bertag IKU</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-2xl font-bold text-slate-900">{{ $ringkas['non'] }}</p>
                <p class="text-xs text-slate-500">Non-IKU</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-2xl font-bold {{ $ringkas['belum'] ? 'text-amber-600' : 'text-slate-900' }}">{{ $ringkas['belum'] }}</p>
                <p class="text-xs text-slate-500">Belum ditentukan</p>
            </div>
        </div>

        {{-- Tahun kosong: tawarkan salin --}}
        @if ($sasaran->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center">
                <p class="text-sm text-slate-600">Belum ada sasaran kegiatan untuk tahun {{ $tahun }}.</p>
                <form method="POST" action="{{ route('iku.salin') }}" class="mt-3">
                    @csrf
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <button class="{{ $btn }}">Salin dari tahun {{ $tahun - 1 }}</button>
                </form>
            </div>
        @endif

        {{-- Daftar sasaran + IKU --}}
        @foreach ($sasaran as $s)
            <section x-data="{ editSk: false, tambah: false }" class="rounded-2xl border border-slate-200 bg-white {{ $s->aktif ? '' : 'opacity-70' }}">
                <header class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">
                            {{ $s->kode }} @unless ($s->aktif) <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500">Nonaktif</span> @endunless
                        </p>
                        <h3 class="mt-0.5 text-sm font-semibold leading-snug text-slate-900">{{ $s->nama }}</h3>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="editSk = !editSk" class="{{ $btn2 }}">Ubah</button>
                        <button type="button" @click="tambah = !tambah" class="{{ $btn2 }}">+ IKU</button>
                    </div>
                </header>

                {{-- Ubah sasaran --}}
                <form x-show="editSk" x-cloak method="POST" action="{{ route('iku.sasaran.update', $s) }}"
                    class="grid gap-3 border-b border-slate-100 bg-slate-50 px-5 py-4 sm:grid-cols-6">
                    @csrf @method('PUT')
                    <div class="sm:col-span-1"><label class="{{ $lb }}">Kode</label><input name="kode" value="{{ $s->kode }}" required maxlength="20" class="{{ $in }}"></div>
                    <div class="sm:col-span-4"><label class="{{ $lb }}">Nama sasaran</label><textarea name="nama" rows="2" required class="{{ $in }}">{{ $s->nama }}</textarea></div>
                    <div class="sm:col-span-1"><label class="{{ $lb }}">Urutan</label><input type="number" name="urutan" value="{{ $s->urutan }}" min="0" class="{{ $in }}"></div>
                    <div class="flex items-center gap-4 sm:col-span-6">
                        <input type="hidden" name="aktif" value="0">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="aktif" value="1" @checked($s->aktif) class="rounded border-slate-300 text-blue-600"> Aktif</label>
                        <button class="{{ $btn }} !py-1.5">Simpan</button>
                    </div>
                </form>
                <form x-show="editSk" x-cloak method="POST" action="{{ route('iku.sasaran.destroy', $s) }}" onsubmit="return confirm('Hapus sasaran {{ $s->kode }}?')"
                    class="border-b border-slate-100 bg-slate-50 px-5 pb-3 text-right">
                    @csrf @method('DELETE')
                    <button class="text-xs text-red-600 hover:underline">Hapus sasaran ini</button>
                </form>

                {{-- Tambah IKU --}}
                <form x-show="tambah" x-cloak method="POST" action="{{ route('iku.store') }}"
                    class="grid gap-3 border-b border-slate-100 bg-blue-50/40 px-5 py-4 sm:grid-cols-6">
                    @csrf
                    <input type="hidden" name="sasaran_id" value="{{ $s->id }}">
                    <div><label class="{{ $lb }}">No. IKU</label><input type="number" name="nomor" min="1" max="99" required class="{{ $in }}"></div>
                    <div class="sm:col-span-4"><label class="{{ $lb }}">Indikator kinerja</label><textarea name="nama" rows="2" required class="{{ $in }}"></textarea></div>
                    <div><label class="{{ $lb }}">Target</label><input name="target" maxlength="50" placeholder="100%, B, 80%" class="{{ $in }}"></div>
                    <div class="sm:col-span-6"><button class="{{ $btn }} !py-1.5">Tambah IKU</button></div>
                </form>

                {{-- IKU di bawah sasaran --}}
                <div class="divide-y divide-slate-100">
                    @forelse ($s->iku as $i)
                        <div x-data="{ edit: false }" class="px-5 py-3 {{ $i->aktif ? '' : 'opacity-60' }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm text-slate-900"><span class="font-semibold">IKU {{ $i->nomor }}</span> · {{ $i->nama }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        Target {{ $i->target ?: '–' }} · dipakai {{ $dipakai[$i->id] ?? 0 }} surat
                                        @unless ($i->aktif) · <span class="text-slate-400">nonaktif</span> @endunless
                                    </p>
                                </div>
                                <button type="button" @click="edit = !edit" class="{{ $btn2 }}">Ubah</button>
                            </div>

                            <form x-show="edit" x-cloak method="POST" action="{{ route('iku.update', $i) }}" class="mt-3 grid gap-3 sm:grid-cols-6">
                                @csrf @method('PUT')
                                <div><label class="{{ $lb }}">No.</label><input type="number" name="nomor" value="{{ $i->nomor }}" min="1" max="99" required class="{{ $in }}"></div>
                                <div class="sm:col-span-4"><label class="{{ $lb }}">Indikator kinerja</label><textarea name="nama" rows="2" required class="{{ $in }}">{{ $i->nama }}</textarea></div>
                                <div><label class="{{ $lb }}">Target</label><input name="target" value="{{ $i->target }}" maxlength="50" class="{{ $in }}"></div>
                                <input type="hidden" name="urutan" value="{{ $i->urutan }}">
                                <div class="flex items-center gap-4 sm:col-span-6">
                                    <input type="hidden" name="aktif" value="0">
                                    <label class="inline-flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="aktif" value="1" @checked($i->aktif) class="rounded border-slate-300 text-blue-600"> Aktif</label>
                                    <button class="{{ $btn }} !py-1.5">Simpan</button>
                                </div>
                            </form>
                            <form x-show="edit" x-cloak method="POST" action="{{ route('iku.destroy', $i) }}" onsubmit="return confirm('Hapus IKU {{ $i->nomor }}?')" class="mt-1 text-right">
                                @csrf @method('DELETE')
                                <button class="text-xs text-red-600 hover:underline">Hapus IKU ini</button>
                            </form>
                        </div>
                    @empty
                        <p class="px-5 py-4 text-sm text-slate-400">Belum ada IKU di sasaran ini.</p>
                    @endforelse
                </div>
            </section>
        @endforeach

        {{-- Tambah sasaran --}}
        <section x-data="{ buka: false }" class="rounded-2xl border border-slate-200 bg-white">
            <button type="button" @click="buka = !buka" class="flex w-full items-center justify-between px-5 py-4 text-left text-sm font-semibold text-slate-800">
                <span>+ Tambah sasaran kegiatan</span>
                <span class="text-slate-400" x-text="buka ? '–' : '+'"></span>
            </button>
            <form x-show="buka" x-cloak method="POST" action="{{ route('iku.sasaran.store') }}" class="grid gap-3 border-t border-slate-100 px-5 py-4 sm:grid-cols-6">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <div><label class="{{ $lb }}">Kode</label><input name="kode" placeholder="SK.5" required maxlength="20" class="{{ $in }}"></div>
                <div class="sm:col-span-4"><label class="{{ $lb }}">Nama sasaran</label><textarea name="nama" rows="2" required class="{{ $in }}"></textarea></div>
                <div><label class="{{ $lb }}">Urutan</label><input type="number" name="urutan" min="0" class="{{ $in }}"></div>
                <div class="sm:col-span-6"><button class="{{ $btn }} !py-1.5">Tambah sasaran</button></div>
            </form>
        </section>
    </div>
</x-app-layout>
