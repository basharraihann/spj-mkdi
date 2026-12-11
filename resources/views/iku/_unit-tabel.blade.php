{{--
    Isi satu unit di Master IKU: tabel Sasaran/IKU dan tabel Kegiatan & Anggaran ala dokumen PK.
    Tombol "Ubah tabel" mengubah sel jadi kolom isian, jadi sasaran, IKU, target, kegiatan, dan anggaran
    bisa diubah langsung di tabelnya. Tiap baris punya tombol Simpan sendiri.

    Form disimpan DI ATAS tabel dan input di dalam tabel menunjuk ke form lewat atribut form="...".
    (Urutan ini penting: input hidden aktif=0 harus lebih dulu dari checkbox aktif=1.)

    Variabel dari iku/index: $uid, $rows, $kegiatan, $dipakai, $tahun, $filter, $q, $field, $lb, $btnPrimary, $btnSm
    State Alpine dari pembungkus unit: open, ubah, tambahIku, tambahSk, tambahKeg
--}}
@php
    $kegUnit = ($kegiatan ?? collect())->get($uid, collect());
    $dokSasaran = $rows->sortBy('urutan');
    $kembali = ['_unit' => $filter, '_q' => $q];
    $sel = 'block w-full rounded-md border border-slate-300 bg-white px-2 py-1.5 text-[13px] leading-snug text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100';
    $btnSimpan = 'inline-flex h-7 items-center justify-center rounded-md border border-blue-700 bg-blue-700 px-2.5 text-xs font-medium text-white transition hover:bg-blue-800';
    $btnHapus = 'inline-flex h-7 items-center justify-center rounded-md border border-slate-300 bg-white px-2.5 text-xs font-medium text-red-600 transition hover:border-red-300 hover:bg-red-50';
    $cek = 'inline-flex items-center gap-1.5 text-xs text-slate-600';
    $hiddenKembali = function () use ($kembali) {
        $h = '';
        foreach ($kembali as $k => $v) {
            if (filled($v)) {
                $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
            }
        }
        return $h;
    };
@endphp

<div x-show="open" x-cloak class="border-t border-slate-100 bg-slate-50/40 px-3 pb-4 pt-3 sm:px-5">

    {{-- Form tersembunyi (lihat catatan di atas) --}}
    @foreach ($dokSasaran as $s)
        <form id="sk-{{ $s->id }}" method="POST" action="{{ route('iku.sasaran.update', $s) }}" class="hidden">
            @csrf @method('PUT')
            <input type="hidden" name="urutan" value="{{ $s->urutan }}">
            <input type="hidden" name="aktif" value="0">
            {!! $hiddenKembali() !!}
        </form>
        <form id="iku-baru-{{ $s->id }}" method="POST" action="{{ route('iku.store') }}" class="hidden">
            @csrf
            <input type="hidden" name="sasaran_id" value="{{ $s->id }}">
            {!! $hiddenKembali() !!}
        </form>
        <form id="hapus-sasaran-{{ $s->id }}" method="POST" action="{{ route('iku.sasaran.destroy', $s) }}" class="hidden">
            @csrf @method('DELETE')
            {!! $hiddenKembali() !!}
        </form>
        @foreach ($s->iku as $i)
            <form id="iku-{{ $i->id }}" method="POST" action="{{ route('iku.update', $i) }}" class="hidden">
                @csrf @method('PUT')
                <input type="hidden" name="urutan" value="{{ $i->urutan }}">
                <input type="hidden" name="aktif" value="0">
                {!! $hiddenKembali() !!}
            </form>
            <form id="hapus-iku-{{ $i->id }}" method="POST" action="{{ route('iku.destroy', $i) }}" class="hidden">
                @csrf @method('DELETE')
                {!! $hiddenKembali() !!}
            </form>
        @endforeach
    @endforeach
    @foreach ($kegUnit as $k)
        <form id="keg-{{ $k->id }}" method="POST" action="{{ route('iku.kegiatan.update', $k) }}" class="hidden">
            @csrf @method('PUT')
            <input type="hidden" name="aktif" value="0">
            {!! $hiddenKembali() !!}
        </form>
        <form id="hapus-keg-{{ $k->id }}" method="POST" action="{{ route('iku.kegiatan.destroy', $k) }}" class="hidden">
            @csrf @method('DELETE')
            {!! $hiddenKembali() !!}
        </form>
    @endforeach

    {{-- Bar atas: penjelasan + tombol mode ubah --}}
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-slate-500" x-show="!ubah">Tampilan sama seperti tabel di dokumen Perjanjian Kinerja.</p>
        <p class="text-xs font-medium text-amber-700" x-show="ubah" x-cloak>Mode ubah aktif. Ubah isian langsung di tabel, lalu klik Simpan di baris itu.</p>
        <x-tombol-aksi jenis="ubah" x-on:click="ubah = !ubah; tambahIku = null; tambahSk = false; tambahKeg = false"
            x-bind:class="ubah ? '!border-amber-300 !bg-amber-50 !text-amber-800' : ''"><span x-text="ubah ? 'Selesai mengubah' : 'Ubah tabel'">Ubah tabel</span></x-tombol-aksi>
    </div>

    {{-- ===================== Sasaran & IKU ===================== --}}
    <div class="iku-doc-wrap">
        <table class="iku-doc">
            <thead>
                <tr>
                    <th colspan="2">Sasaran Program</th>
                    <th colspan="2">Indikator Kinerja</th>
                    <th class="iku-doc-target">Target Tahunan</th>
                    <th x-show="ubah" x-cloak class="!w-36">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($dokSasaran as $s)
                    @php
                        $dokIku = $s->iku->sortBy(fn($i) => [$i->urutan ?? 0, $i->nomor]);
                        $span = max(1, $dokIku->count());
                    @endphp

                    @forelse ($dokIku as $i)
                        @php $jml = $dipakai[$i->id] ?? 0; @endphp
                        <tr class="{{ ($s->aktif && $i->aktif) ? '' : 'iku-doc-off' }}">
                            @if ($loop->first)
                                @include('iku._sel-sasaran')
                            @endif
                            <td class="iku-doc-no" :class="ubah && '!w-16'">
                                <span x-show="!ubah">{{ $i->nomor }}</span>
                                <input x-show="ubah" x-cloak form="iku-{{ $i->id }}" type="number" name="nomor" value="{{ $i->nomor }}" min="1" max="99" required aria-label="Nomor IKU" class="{{ $sel }} min-w-[3rem] !px-1 text-center">
                            </td>
                            <td>
                                <span x-show="!ubah">{{ $i->nama }}</span>
                                <textarea x-show="ubah" x-cloak form="iku-{{ $i->id }}" name="nama" rows="3" required aria-label="Indikator kinerja" class="{{ $sel }}">{{ $i->nama }}</textarea>
                            </td>
                            <td class="iku-doc-target">
                                <span x-show="!ubah">{{ $i->target ?: '–' }}</span>
                                <input x-show="ubah" x-cloak form="iku-{{ $i->id }}" name="target" value="{{ $i->target }}" maxlength="50" placeholder="100%" aria-label="Target" class="{{ $sel }} text-center">
                            </td>
                            <td x-show="ubah" x-cloak>
                                <div class="flex flex-col items-start gap-1.5">
                                    <label class="{{ $cek }}"><input form="iku-{{ $i->id }}" type="checkbox" name="aktif" value="1" @checked($i->aktif) class="rounded border-slate-300 text-blue-600 focus:ring-blue-200"> Aktif</label>
                                    <div class="flex gap-1.5">
                                        <button form="iku-{{ $i->id }}" class="{{ $btnSimpan }}">Simpan</button>
                                        <button type="button" class="{{ $btnHapus }}" title="{{ $jml ? 'Dipakai ' . $jml . ' surat, nonaktifkan saja' : 'Hapus IKU' }}"
                                            onclick="confirmDelete('hapus-iku-{{ $i->id }}', {{ \Illuminate\Support\Js::from('IKU ' . $i->nomor) }})">Hapus</button>
                                    </div>
                                    @if ($jml)
                                        <span class="text-[11px] text-slate-400">{{ $jml }} surat bertag</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr class="{{ $s->aktif ? '' : 'iku-doc-off' }}">
                            @include('iku._sel-sasaran')
                            <td colspan="3" class="iku-doc-kosong">Belum ada IKU</td>
                            <td x-show="ubah" x-cloak></td>
                        </tr>
                    @endforelse

                    {{-- Tambah IKU ke sasaran ini: baris di kolom yang sama, masih di bawah sel sasarannya --}}
                    <tr x-show="ubah" x-cloak>
                        <template x-if="tambahIku !== {{ $s->id }}">
                            <td colspan="4" class="!bg-slate-50/70 !py-1.5">
                                <button type="button" @click="tambahIku = {{ $s->id }}; $nextTick(() => $root.querySelector('[form=iku-baru-{{ $s->id }}][name=nama]')?.focus())"
                                    class="inline-flex items-center gap-1.5 rounded-md border border-dashed border-blue-300 bg-white px-2.5 py-1 text-xs font-medium text-blue-700 transition hover:border-blue-400 hover:bg-blue-50">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 4a1 1 0 011 1v4h4a1 1 0 110 2h-4v4a1 1 0 11-2 0v-4H5a1 1 0 110-2h4V5a1 1 0 011-1z"/></svg>
                                    Tambah IKU
                                </button>
                            </td>
                        </template>
                        <template x-if="tambahIku === {{ $s->id }}">
                            <td class="iku-doc-no !w-16 !bg-blue-50/50">
                                <input form="iku-baru-{{ $s->id }}" type="number" name="nomor" min="1" max="99" required value="{{ old('sasaran_id') == $s->id ? old('nomor') : ($s->iku->max('nomor') ?? 0) + 1 }}" aria-label="Nomor IKU baru" class="{{ $sel }} min-w-[3rem] !px-1 text-center">
                            </td>
                        </template>
                        <template x-if="tambahIku === {{ $s->id }}">
                            <td class="!bg-blue-50/50">
                                <textarea form="iku-baru-{{ $s->id }}" name="nama" rows="3" required placeholder="Indikator kinerja baru…" aria-label="Indikator kinerja baru" class="{{ $sel }}">{{ old('sasaran_id') == $s->id ? old('nama') : '' }}</textarea>
                            </td>
                        </template>
                        <template x-if="tambahIku === {{ $s->id }}">
                            <td class="iku-doc-target !bg-blue-50/50">
                                <input form="iku-baru-{{ $s->id }}" name="target" maxlength="50" value="{{ old('sasaran_id') == $s->id ? old('target') : '' }}" placeholder="100%" aria-label="Target IKU baru" class="{{ $sel }} text-center">
                            </td>
                        </template>
                        <template x-if="tambahIku === {{ $s->id }}">
                            <td class="!bg-blue-50/50">
                                <div class="flex gap-1.5">
                                    <button form="iku-baru-{{ $s->id }}" class="{{ $btnSimpan }}">Tambah</button>
                                    <button type="button" @click="tambahIku = null" class="{{ $btnHapus }} !text-slate-600">Batal</button>
                                </div>
                            </td>
                        </template>
                    </tr>
                @endforeach

            </tbody>

            {{-- Sasaran baru untuk unit ini: baris di tabel & kolom yang sama, bisa beberapa sasaran sekaligus --}}
            @include('iku._form-sasaran-baru', [
                'formKey' => 'unit-' . $uid, 'unitTetap' => $uid, 'kodeMulai' => $rows->count() + 1,
                'mulaiSatu' => false, 'batal' => 'sasaran = []', 'tampil' => 'ubah',
            ])
        </table>
    </div>

    {{-- ===================== Kegiatan & Anggaran ===================== --}}
    @if ($kegUnit->isNotEmpty() || $uid > 0)
        <div class="iku-doc-wrap mt-5" @if ($kegUnit->isEmpty()) x-show="ubah" x-cloak @endif>
            <table class="iku-doc iku-doc-keg">
                <thead>
                    <tr>
                        <th class="iku-doc-no">No</th>
                        <th>Kegiatan</th>
                        <th class="iku-doc-uang">Anggaran</th>
                        <th x-show="ubah" x-cloak class="!w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($kegUnit as $k)
                        <tr class="{{ $k->aktif ? '' : 'iku-doc-off' }}">
                            <td class="iku-doc-no">{{ $loop->iteration }}</td>
                            <td>
                                <span x-show="!ubah">{{ $k->uraian }}</span>
                                <textarea x-show="ubah" x-cloak form="keg-{{ $k->id }}" name="uraian" rows="2" required aria-label="Uraian kegiatan" class="{{ $sel }}">{{ $k->uraian }}</textarea>
                            </td>
                            <td class="iku-doc-uang">
                                <span x-show="!ubah">Rp{{ number_format($k->anggaran, 0, ',', '.') }},-</span>
                                <input x-show="ubah" x-cloak form="keg-{{ $k->id }}" name="anggaran" inputmode="numeric" value="{{ number_format($k->anggaran, 0, ',', '.') }}" aria-label="Anggaran" class="{{ $sel }} min-w-[9rem] text-right tabular-nums">
                            </td>
                            <td x-show="ubah" x-cloak>
                                <div class="flex flex-col items-start gap-1.5">
                                    <label class="{{ $cek }}"><input form="keg-{{ $k->id }}" type="checkbox" name="aktif" value="1" @checked($k->aktif) class="rounded border-slate-300 text-blue-600 focus:ring-blue-200"> Aktif</label>
                                    <div class="flex gap-1.5">
                                        <button form="keg-{{ $k->id }}" class="{{ $btnSimpan }}">Simpan</button>
                                        <button type="button" class="{{ $btnHapus }}"
                                            onclick="confirmDelete('hapus-keg-{{ $k->id }}', {{ \Illuminate\Support\Js::from('kegiatan ' . \Illuminate\Support\Str::limit($k->uraian, 40)) }})">Hapus</button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    {{-- Tambah kegiatan --}}
                    <tr x-show="ubah" x-cloak>
                        <td colspan="4" class="!bg-slate-50">
                            <button type="button" x-show="!tambahKeg" @click="tambahKeg = true" class="{{ $btnSm }}">+ Tambah kegiatan</button>
                            <form x-show="tambahKeg" method="POST" action="{{ route('iku.kegiatan.store') }}" class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_11rem_auto] sm:items-end">
                                @csrf
                                <input type="hidden" name="tahun" value="{{ $tahun }}">
                                <input type="hidden" name="unit_id" value="{{ $uid }}">
                                {!! $hiddenKembali() !!}
                                <div><label class="{{ $lb }}">Uraian kegiatan</label><textarea name="uraian" rows="2" required class="{{ $sel }}"></textarea></div>
                                <div><label class="{{ $lb }}">Anggaran (Rp)</label><input name="anggaran" inputmode="numeric" placeholder="1.500.000.000" class="{{ $sel }} text-right"></div>
                                <div class="flex gap-1.5">
                                    <button class="{{ $btnSimpan }}">Tambah</button>
                                    <button type="button" @click="tambahKeg = false" class="{{ $btnHapus }} !text-slate-600">Batal</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                </tbody>
                @if ($kegUnit->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td colspan="2" class="iku-doc-jumlah">Jumlah Anggaran</td>
                            <td class="iku-doc-uang iku-doc-jumlah">Rp{{ number_format($kegUnit->sum('anggaran'), 0, ',', '.') }},-</td>
                            <td x-show="ubah" x-cloak></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    @endif
</div>
