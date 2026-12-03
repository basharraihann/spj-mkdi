{{--
Satu baris "Tujuan tambahan" di form agenda (satu ST ke lebih dari satu daerah).
Dipakai dua kali: render server-side untuk tujuan yang sudah ada / old(), dan di <template> untuk
    baris baru (idx = __IDX__ diganti JS).

    $idx : kunci array legs[$idx][...]
    $leg : ['id', 'tujuan', 'kota_tujuan', 'tanggal_mulai', 'tanggal_selesai'] (boleh kosong)
    $provinsiList : daftar provinsi (sama dengan dropdown tujuan utama)

    Provinsi & Kab/Kota memakai js-searchable (lihat searchable.js) supaya tampilannya sama
    dengan field Tujuan utama. Class leg-* dan data-current dipakai script di _form.blade.php,
    jangan diubah.
    --}}
    @php
        $tujuanLeg = (string) ($leg['tujuan'] ?? '');
        $inputClass = 'w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm bg-white focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none transition';
        $labelClass = 'block text-xs font-semibold text-gray-500 mb-1.5';
    @endphp
    <div class="tujuan-tambahan-row rounded-xl border border-gray-200 bg-gray-50/60 p-4">
        <input type="hidden" name="legs[{{ $idx }}][id]" value="{{ $leg['id'] ?? '' }}">

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[1.2fr_1.2fr_1fr_1fr_auto] gap-3 items-end">
            <div>
                <label class="{{ $labelClass }}">Tujuan (Provinsi)</label>
                <select name="legs[{{ $idx }}][tujuan]" data-placeholder="Cari provinsi..."
                    class="leg-provinsi js-searchable {{ $inputClass }}">
                    <option value="">Pilih provinsi tujuan</option>
                    @foreach ($provinsiList as $provinsi)
                        <option value="{{ $provinsi }}" @selected($tujuanLeg === $provinsi)>{{ $provinsi }}</option>
                    @endforeach
                    @if ($tujuanLeg !== '' && !$provinsiList->contains($tujuanLeg))
                        <option value="{{ $tujuanLeg }}" selected>{{ $tujuanLeg }} (belum ada di master SBM)</option>
                    @endif
                </select>
            </div>

            <div>
                <label class="{{ $labelClass }}">Kab/Kota</label>
                <select name="legs[{{ $idx }}][kota_tujuan]" data-placeholder="Cari kab/kota..."
                    class="leg-kota js-searchable {{ $inputClass }}"
                    data-current="{{ $leg['kota_tujuan'] ?? '' }}"></select>
            </div>

            <div>
                <label class="{{ $labelClass }}">Tanggal Mulai</label>
                <input type="date" name="legs[{{ $idx }}][tanggal_mulai]" value="{{ $leg['tanggal_mulai'] ?? '' }}"
                    class="leg-mulai {{ $inputClass }}">
            </div>

            <div>
                <label class="{{ $labelClass }}">Tanggal Selesai</label>
                <input type="date" name="legs[{{ $idx }}][tanggal_selesai]" value="{{ $leg['tanggal_selesai'] ?? '' }}"
                    class="leg-selesai {{ $inputClass }}">
            </div>

            <div>
                <button type="button"
                    class="leg-hapus w-full rounded-lg border border-red-200 bg-white px-3.5 py-2.5 text-sm font-medium text-red-500 hover:bg-red-50 transition">
                    Hapus
                </button>
            </div>
        </div>
    </div>