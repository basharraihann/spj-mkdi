{{--
    Satu baris "Tujuan tambahan" di form agenda (satu ST ke lebih dari satu daerah).
    Dipakai dua kali: render server-side untuk tujuan yang sudah ada / old(), dan di <template> untuk
    baris baru (idx = __IDX__ diganti JS).

    $idx          : kunci array legs[$idx][...]
    $leg          : ['id', 'tujuan', 'kota_tujuan', 'tanggal_mulai', 'tanggal_selesai'] (boleh kosong)
    $provinsiList : daftar provinsi (sama dengan dropdown tujuan utama)
--}}
@php
    $tujuanLeg = (string) ($leg['tujuan'] ?? '');
    $inputClass = 'w-full border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:border-blue-400 focus:ring-1 focus:ring-blue-400 outline-none transition';
@endphp
<div class="tujuan-tambahan-row rounded-xl border border-gray-200 bg-gray-50/60 p-3">
    <input type="hidden" name="legs[{{ $idx }}][id]" value="{{ $leg['id'] ?? '' }}">

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[1.2fr_1.2fr_1fr_1fr_auto] gap-3 items-end">
        <div>
            <label class="block text-[11px] font-semibold text-gray-500 mb-1">Tujuan (Provinsi)</label>
            <select name="legs[{{ $idx }}][tujuan]" class="leg-provinsi {{ $inputClass }}">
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
            <label class="block text-[11px] font-semibold text-gray-500 mb-1">Kab/Kota</label>
            <select name="legs[{{ $idx }}][kota_tujuan]" class="leg-kota {{ $inputClass }}"
                data-current="{{ $leg['kota_tujuan'] ?? '' }}"></select>
        </div>

        <div>
            <label class="block text-[11px] font-semibold text-gray-500 mb-1">Tanggal Mulai</label>
            <input type="date" name="legs[{{ $idx }}][tanggal_mulai]" value="{{ $leg['tanggal_mulai'] ?? '' }}"
                class="leg-mulai {{ $inputClass }}">
        </div>

        <div>
            <label class="block text-[11px] font-semibold text-gray-500 mb-1">Tanggal Selesai</label>
            <input type="date" name="legs[{{ $idx }}][tanggal_selesai]" value="{{ $leg['tanggal_selesai'] ?? '' }}"
                class="leg-selesai {{ $inputClass }}">
        </div>

        <div>
            <button type="button"
                class="leg-hapus w-full rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-medium text-red-500 hover:bg-red-50 transition">
                Hapus
            </button>
        </div>
    </div>
</div>
