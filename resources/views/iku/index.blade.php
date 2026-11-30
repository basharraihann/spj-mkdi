<x-app-layout title="Master IKU">
    @php
        // ---------- Data unit & pengelompokan (mengikuti hierarki tabel units) ----------
        $units = $units ?? \App\Models\Unit::orderBy('urutan')->get();
        $unitMap = $units->keyBy('id');

        $grupKey = function ($u) {
            if (!$u)
                return 'x';
            return match ($u->jenis) {
                'deputi' => 'D' . $u->id,
                'sesdep', 'asdep' => 'D' . $u->parent_id,
                'sekretariat', 'biro' => 'S',
                default => 'P',
            };
        };
        $grupNama = function ($key) use ($unitMap) {
            return match (true) {
                $key === 'P' => 'Pimpinan, Staf Ahli, dan Inspektorat',
                $key === 'S' => 'Sekretariat dan Biro',
                $key === 'x' => 'Tanpa unit',
                default => $unitMap[(int) substr($key, 1)]->nama ?? 'Deputi',
            };
        };

        // ---------- Filter unit (bisa satu unit "123" atau satu kelompok "g:D6") ----------
        $filter = request('unit');
        $tampil = $sasaran->filter(function ($s) use ($filter, $unitMap, $grupKey) {
            if (!$filter)
                return true;
            if (str_starts_with($filter, 'g:'))
                return $grupKey($unitMap[$s->unit_id] ?? null) === substr($filter, 2);
            return (string) $s->unit_id === (string) $filter;
        });

        $perUnit = $tampil->groupBy(fn($s) => $s->unit_id ?? 0)
            ->sortBy(fn($rows, $uid) => $unitMap[$uid]->urutan ?? 9999);
        $perGrup = $perUnit->groupBy(fn($rows, $uid) => $grupKey($unitMap[$uid] ?? null), preserveKeys: true);
        $satuUnit = $perUnit->count() === 1;

        $opsiGrup = [];
        foreach ($units as $u) {
            $opsiGrup[$grupKey($u)][] = $u;
        }

        $totIku = $tampil->sum(fn($s) => $s->iku->count());

        // ---------- Gaya ----------
        $in = 'block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-100';
        $lb = 'mb-1 block text-xs font-medium text-slate-600';
        $btn = 'inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-200';
        $btn2 = 'inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-50';
        $kolom = 'sm:grid sm:grid-cols-[3.5rem_minmax(0,1fr)_9rem_5rem_4rem] sm:items-start sm:gap-3';
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-slate-800">Master IKU</h2>
                <p class="mt-0.5 text-sm text-slate-500">Sasaran Kegiatan dan Indikator Kinerja per unit kerja dan tahun. Dipakai untuk menandai disposisi.</p>
            </div>
            <form method="GET" action="{{ route('iku.index') }}" class="flex flex-wrap items-center gap-2">
                <label for="tahun" class="text-sm text-slate-600">Tahun</label>
                <select id="tahun" name="tahun" onchange="this.form.submit()" class="{{ $in }} !w-auto">
                    @foreach ($tahunList as $t)
                        <option value="{{ $t }}" @selected($t == $tahun)>{{ $t }}</option>
                    @endforeach
                </select>
                <label for="unit" class="ml-2 text-sm text-slate-600">Unit</label>
                <select id="unit" name="unit" onchange="this.form.submit()" class="{{ $in }} !w-auto max-w-[16rem]">
                    <option value="">Semua unit</option>
                    @foreach ($opsiGrup as $key => $list)
                        <optgroup label="{{ $grupNama($key) }}">
                            <option value="g:{{ $key }}" @selected($filter === 'g:' . $key)>Seluruh kelompok ini</option>
                            @foreach ($list as $u)
                                <option value="{{ $u->id }}" @selected((string) $filter === (string) $u->id)>{{ $u->kode }} · {{ \Illuminate\Support\Str::limit($u->nama, 50) }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </form>
        </div>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6 lg:px-8" x-data>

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

        {{-- Ringkasan --}}
        <div class="grid grid-cols-2 gap-3 text-center sm:grid-cols-5">
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-2xl font-bold text-slate-900">{{ $perUnit->count() }}</p>
                <p class="text-xs text-slate-500">Unit</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-2xl font-bold text-slate-900">{{ $totIku }}</p>
                <p class="text-xs text-slate-500">IKU</p>
            </div>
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
        @elseif ($tampil->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-600">
                Belum ada sasaran untuk unit yang dipilih di tahun {{ $tahun }}.
                <a href="{{ route('iku.index', ['tahun' => $tahun]) }}" class="font-medium text-blue-700 hover:underline">Tampilkan semua unit</a>
            </div>
        @endif

        @if ($perUnit->count() > 1)
            <div class="flex justify-end gap-2">
                <button type="button" @click="$dispatch('iku-buka')" class="{{ $btn2 }}">Buka semua</button>
                <button type="button" @click="$dispatch('iku-tutup')" class="{{ $btn2 }}">Tutup semua</button>
            </div>
        @endif

        {{-- Per kelompok, per unit --}}
        @foreach ($perGrup as $gKey => $unitsDiGrup)
            <div class="space-y-3">
                <h3 class="px-1 text-xs font-bold uppercase tracking-wider text-slate-500">{{ $grupNama($gKey) }}</h3>

                @foreach ($unitsDiGrup as $uid => $rows)
                    @php
                        $u = $unitMap[$uid] ?? null;
                        $nIku = $rows->sum(fn($s) => $s->iku->count());
                        $nSurat = $rows->sum(fn($s) => $s->iku->sum(fn($i) => $dipakai[$i->id] ?? 0));
                    @endphp
                    <section x-data="{ open: {{ $satuUnit ? 'true' : 'false' }} }"
                        @iku-buka.window="open = true" @iku-tutup.window="open = false"
                        class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                        <button type="button" @click="open = !open" :aria-expanded="open"
                            class="flex w-full items-center justify-between gap-3 px-5 py-3.5 text-left hover:bg-slate-50">
                            <span class="flex min-w-0 items-center gap-3">
                                <span class="shrink-0 rounded-md bg-blue-50 px-2 py-1 text-xs font-bold text-blue-700">{{ $u->kode ?? '—' }}</span>
                                <span class="truncate text-sm font-semibold text-slate-900">{{ $u->nama ?? 'Tanpa unit' }}</span>
                            </span>
                            <span class="flex shrink-0 items-center gap-3 text-xs text-slate-500">
                                <span class="hidden sm:inline">{{ $rows->count() }} sasaran · {{ $nIku }} IKU · {{ $nSurat }} surat</span>
                                <svg class="h-4 w-4 transition" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/></svg>
                            </span>
                        </button>

                        <div x-show="open" x-cloak class="divide-y divide-slate-200 border-t border-slate-200">
                            @foreach ($rows->sortBy('urutan') as $s)
                                <div x-data="{ editSk: false, tambah: false }" class="{{ $s->aktif ? '' : 'opacity-70' }}">
                                    {{-- Sasaran --}}
                                    <div class="flex flex-wrap items-start justify-between gap-3 bg-slate-50/70 px-5 py-3">
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-semibold uppercase tracking-wide text-blue-700">
                                                {{ $s->kode }}
                                                @unless ($s->aktif) <span class="ml-1 rounded bg-slate-200 px-1.5 py-0.5 text-[10px] text-slate-600">Nonaktif</span> @endunless
                                            </p>
                                            <h4 class="mt-0.5 text-sm font-semibold leading-snug text-slate-900">{{ $s->nama }}</h4>
                                        </div>
                                        <div class="flex gap-2">
                                            <button type="button" @click="editSk = !editSk" class="{{ $btn2 }}">Ubah</button>
                                            <button type="button" @click="tambah = !tambah" class="{{ $btn2 }}">+ IKU</button>
                                        </div>
                                    </div>

                                    {{-- Ubah sasaran --}}
                                    <form x-show="editSk" x-cloak method="POST" action="{{ route('iku.sasaran.update', $s) }}"
                                        class="grid gap-3 border-t border-slate-100 bg-slate-50 px-5 py-4 sm:grid-cols-6">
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
                                        class="bg-slate-50 px-5 pb-3 text-right">
                                        @csrf @method('DELETE')
                                        <button class="text-xs text-red-600 hover:underline">Hapus sasaran ini</button>
                                    </form>

                                    {{-- Tambah IKU --}}
                                    <form x-show="tambah" x-cloak method="POST" action="{{ route('iku.store') }}"
                                        class="grid gap-3 border-t border-slate-100 bg-blue-50/40 px-5 py-4 sm:grid-cols-6">
                                        @csrf
                                        <input type="hidden" name="sasaran_id" value="{{ $s->id }}">
                                        <div><label class="{{ $lb }}">No. IKU</label><input type="number" name="nomor" min="1" max="99" required class="{{ $in }}"></div>
                                        <div class="sm:col-span-4"><label class="{{ $lb }}">Indikator kinerja</label><textarea name="nama" rows="2" required class="{{ $in }}"></textarea></div>
                                        <div><label class="{{ $lb }}">Target</label><input name="target" maxlength="50" placeholder="100%, B, 80%" class="{{ $in }}"></div>
                                        <div class="sm:col-span-6"><button class="{{ $btn }} !py-1.5">Tambah IKU</button></div>
                                    </form>

                                    {{-- Tabel IKU --}}
                                    @if ($s->iku->isNotEmpty())
                                        <div class="hidden px-5 pt-2 pb-1 text-[11px] font-semibold uppercase tracking-wide text-slate-400 {{ $kolom }}">
                                            <span>No.</span><span>Indikator kinerja</span><span>Target</span><span class="text-right">Surat</span><span></span>
                                        </div>
                                    @endif
                                    <div class="divide-y divide-slate-100">
                                        @forelse ($s->iku as $i)
                                            <div x-data="{ edit: false }" class="px-5 py-2.5 {{ $i->aktif ? '' : 'opacity-60' }}">
                                                <div class="{{ $kolom }} flex flex-wrap gap-x-3 gap-y-1">
                                                    <span class="text-sm font-semibold text-slate-900">{{ $i->nomor }}</span>
                                                    <span class="min-w-0 flex-1 text-sm text-slate-800">
                                                        {{ $i->nama }}
                                                        @unless ($i->aktif) <span class="ml-1 text-xs text-slate-400">(nonaktif)</span> @endunless
                                                    </span>
                                                    <span class="text-sm text-slate-700"><span class="text-xs text-slate-400 sm:hidden">Target </span>{{ $i->target ?: '–' }}</span>
                                                    <span class="text-sm text-slate-500 sm:text-right"><span class="text-xs text-slate-400 sm:hidden">Surat </span>{{ $dipakai[$i->id] ?? 0 }}</span>
                                                    <span class="sm:text-right"><button type="button" @click="edit = !edit" class="{{ $btn2 }}">Ubah</button></span>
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
                                            <p class="px-5 py-3 text-sm text-slate-400">Belum ada IKU di sasaran ini.</p>
                                        @endforelse
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endforeach

        {{-- Tambah sasaran --}}
        <section x-data="{ buka: false }" class="rounded-2xl border border-slate-200 bg-white">
            <button type="button" @click="buka = !buka" :aria-expanded="buka" class="flex w-full items-center justify-between px-5 py-4 text-left text-sm font-semibold text-slate-800">
                <span>+ Tambah sasaran kegiatan</span>
                <span class="text-slate-400" x-text="buka ? '–' : '+'"></span>
            </button>
            <form x-show="buka" x-cloak method="POST" action="{{ route('iku.sasaran.store') }}" class="grid gap-3 border-t border-slate-100 px-5 py-4 sm:grid-cols-6">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <div class="sm:col-span-6">
                    <label class="{{ $lb }}">Unit kerja</label>
                    <select name="unit_id" required class="{{ $in }}">
                        <option value="">Pilih unit…</option>
                        @foreach ($opsiGrup as $key => $list)
                            <optgroup label="{{ $grupNama($key) }}">
                                @foreach ($list as $u)
                                    <option value="{{ $u->id }}" @selected(old('unit_id', is_numeric($filter) ? $filter : null) == $u->id)>{{ $u->kode }} · {{ $u->nama }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div><label class="{{ $lb }}">Kode</label><input name="kode" placeholder="SK.5" required maxlength="20" class="{{ $in }}"></div>
                <div class="sm:col-span-4"><label class="{{ $lb }}">Nama sasaran</label><textarea name="nama" rows="2" required class="{{ $in }}"></textarea></div>
                <div><label class="{{ $lb }}">Urutan</label><input type="number" name="urutan" min="0" class="{{ $in }}"></div>
                <div class="sm:col-span-6"><button class="{{ $btn }} !py-1.5">Tambah sasaran</button></div>
            </form>
        </section>
    </div>
</x-app-layout>