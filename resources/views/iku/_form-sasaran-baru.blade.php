{{--
    Baris "sasaran baru" di dalam tabel Master IKU (kolom sama: Sasaran Program | Indikator Kinerja | Target | Aksi).
    Satu <tbody> berisi blok sasaran baru (boleh lebih dari satu), tiap blok bisa punya banyak IKU, plus baris
    tombol di bawahnya. Semua disimpan sekali klik ke IkuController::storeSasaran (field sasaran[i][iku][j][...]).

    Form-nya ada di sel baris tombol; isian lain menunjuk ke form itu lewat atribut form="...".
    Komponen Alpine: window.ikuFormSasaran (lihat iku/index).

    Variabel: $formKey ('atas' / 'unit-ID'), $tahun, $unitTetap (id unit atau null = pakai select di luar tabel dengan form="form-sasaran-atas"),
              $kodeMulai (angka untuk placeholder SK.n), $mulaiSatu (bool: langsung ada 1 blok), $batal (ekspresi Alpine),
              $tampil (ekspresi x-show untuk tbody, opsional), $hiddenKembali (opsional)
--}}
@php
    $formId = 'form-sasaran-' . $formKey;
    $pakaiOld = old('_form_sasaran') === $formKey;
    $awal = $pakaiOld && is_array(old('sasaran')) ? array_values(old('sasaran')) : ($mulaiSatu ? [[]] : []);
    $awal = array_map(fn($s) => [
        'kode' => $s['kode'] ?? '',
        'nama' => $s['nama'] ?? '',
        'iku' => array_values(array_map(fn($r) => ['nomor' => $r['nomor'] ?? '', 'nama' => $r['nama'] ?? '', 'target' => $r['target'] ?? ''], $s['iku'] ?? [])),
    ], $awal);
    $sel = 'block w-full rounded-md border border-slate-300 bg-white px-2 py-1.5 text-[13px] leading-snug text-slate-900 placeholder-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100';
    $btnKecil = 'inline-flex h-7 items-center justify-center rounded-md border border-slate-300 bg-white px-2.5 text-xs font-medium transition';
    $btnTambah = 'inline-flex items-center gap-1.5 rounded-md border border-dashed border-blue-300 bg-white px-2.5 py-1 text-xs font-medium text-blue-700 transition hover:border-blue-400 hover:bg-blue-50';
    $plus = '<svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 4a1 1 0 011 1v4h4a1 1 0 110 2h-4v4a1 1 0 11-2 0v-4H5a1 1 0 110-2h4V5a1 1 0 011-1z"/></svg>';
@endphp

<tbody x-data="ikuFormSasaran(@js($awal), {{ (int) $kodeMulai }}, {{ $mulaiSatu ? 'true' : 'false' }})" @if (!empty($tampil)) x-show="{{ $tampil }}" x-cloak @endif>
    <template x-for="b in baris" :key="b.key">
        <tr class="iku-baru">
            {{-- Sel sasaran (kode + nama), hanya di baris IKU pertama, rowspan sampai baris "Tambah IKU" --}}
            <template x-if="b.tipe === 'iku' && b.ri === 0">
                <td class="iku-doc-kode" :rowspan="b.s.iku.length + 1">
                    <input form="{{ $formId }}" :name="`sasaran[${b.si}][kode]`" x-model="b.s.kode" required maxlength="20"
                        :placeholder="'SK.' + ({{ (int) $kodeMulai }} + b.si)" aria-label="Kode sasaran" class="{{ $sel }} !w-20 !px-1.5">
                </td>
            </template>
            <template x-if="b.tipe === 'iku' && b.ri === 0">
                <td class="iku-doc-sasaran" :rowspan="b.s.iku.length + 1">
                    <textarea form="{{ $formId }}" :name="`sasaran[${b.si}][nama]`" x-model="b.s.nama" rows="3" required
                        placeholder="Nama sasaran program…" aria-label="Nama sasaran" class="{{ $sel }}" data-sasaran></textarea>
                    <button type="button" x-show="bolehHapusSasaran" @click="hapusSasaran(b.si)" class="{{ $btnKecil }} mt-1.5 text-red-600 hover:border-red-300 hover:bg-red-50">Hapus sasaran</button>
                </td>
            </template>

            {{-- Baris IKU --}}
            <template x-if="b.tipe === 'iku'">
                <td class="iku-doc-no !w-16">
                    <input form="{{ $formId }}" type="number" min="1" max="99" required :name="`sasaran[${b.si}][iku][${b.ri}][nomor]`" x-model="b.r.nomor"
                        aria-label="Nomor IKU" class="{{ $sel }} min-w-[3rem] !px-1 text-center">
                </td>
            </template>
            <template x-if="b.tipe === 'iku'">
                <td>
                    <textarea form="{{ $formId }}" rows="3" required :name="`sasaran[${b.si}][iku][${b.ri}][nama]`" x-model="b.r.nama"
                        placeholder="Indikator kinerja…" aria-label="Indikator kinerja" class="{{ $sel }}" data-iku></textarea>
                </td>
            </template>
            <template x-if="b.tipe === 'iku'">
                <td class="iku-doc-target">
                    <input form="{{ $formId }}" maxlength="50" :name="`sasaran[${b.si}][iku][${b.ri}][target]`" x-model="b.r.target"
                        placeholder="100%" aria-label="Target" class="{{ $sel }} text-center">
                </td>
            </template>
            <template x-if="b.tipe === 'iku'">
                <td class="!w-36">
                    <button type="button" @click="hapusIku(b.s, b.ri)" x-show="b.s.iku.length > 1"
                        class="{{ $btnKecil }} text-red-600 hover:border-red-300 hover:bg-red-50">Hapus</button>
                </td>
            </template>

            {{-- Baris "Tambah IKU" di kolom Indikator Kinerja, masih di bawah sasaran yang sama --}}
            <template x-if="b.tipe === 'tambah'">
                <td colspan="4" class="!bg-slate-50/70 !py-1.5">
                    <button type="button" @click="tambahIku(b.s)" class="{{ $btnTambah }}">{!! $plus !!} Tambah IKU</button>
                </td>
            </template>
        </tr>
    </template>

    {{-- Baris tombol: tambah sasaran, simpan, batal (form-nya di sini) --}}
    <tr>
        <td colspan="6" class="!bg-slate-50">
            <form id="{{ $formId }}" method="POST" action="{{ route('iku.sasaran.store') }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="hidden" name="_form_sasaran" value="{{ $formKey }}">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                @if ($unitTetap)
                    <input type="hidden" name="unit_id" value="{{ $unitTetap }}">
                @endif
                @if (isset($hiddenKembali))
                    {!! $hiddenKembali() !!}
                @endif

                <button type="button" @click="tambahSasaran()" class="{{ $btnTambah }} !py-1.5">{!! $plus !!} Tambah sasaran</button>
                <template x-if="sasaran.length">
                    <div class="ml-auto flex flex-wrap items-center gap-2">
                        <span class="text-xs text-slate-500"><span x-text="sasaran.length"></span> sasaran · <span x-text="jumlahIku"></span> IKU baru</span>
                        <button class="inline-flex h-8 items-center justify-center rounded-md bg-blue-700 px-3.5 text-xs font-semibold text-white transition hover:bg-blue-800">Simpan</button>
                        <button type="button" @click="{{ $batal }}" class="{{ $btnKecil }} h-8 px-3 text-slate-600 hover:bg-slate-50">Batal</button>
                    </div>
                </template>
            </form>
        </td>
    </tr>
</tbody>
