{{--
Pilihan IKU untuk satu surat (dipakai di form catat/ubah surat dan form teruskan).
Variabel:
$ikuDaftar : Collection SasaranKegiatan (dengan ->iku), dari SasaranKegiatan::pilihan()
$ikuNilai : nilai terpasang sekarang: '' | 'non' | id IKU
$ikuWajib : true = wajib diisi (Eselon II saat meneruskan), false = usulan (TU)
$ikuId : id elemen (unik per form)
$ikuGalat : tampilkan pesan error di form ini?
--}}
@php
    $ikuDaftar = $ikuDaftar ?? collect();
    $ikuWajib = $ikuWajib ?? false;
    $ikuId = $ikuId ?? 'iku';
    $ikuGalat = $ikuGalat ?? true;
    $ikuPilih = (string) (session()->hasOldInput() ? old('iku', '') : ($ikuNilai ?? ''));
    $ikuBerGalat = $ikuGalat && $errors->has('iku');
    $banyakTahun = $ikuDaftar->pluck('tahun')->unique()->count() > 1;
@endphp

@if ($ikuDaftar->isNotEmpty())
    <div>
        <label for="{{ $ikuId }}" class="mb-1.5 block text-sm font-medium text-slate-700">
            IKU
            @if ($ikuWajib)
                <span class="text-red-500" aria-hidden="true">*</span>
            @else
                <span class="font-normal text-slate-400">(usulan, dikonfirmasi Eselon II)</span>
            @endif
        </label>
        <select id="{{ $ikuId }}" name="iku" @required($ikuWajib)
            class="block w-full rounded-lg border bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-none outline-none transition focus:ring-4 {{ $ikuBerGalat ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 hover:border-slate-400 focus:border-blue-500 focus:ring-blue-100' }}">
            <option value="">{{ $ikuWajib ? 'Pilih IKU…' : 'Belum ditentukan' }}</option>
            @foreach ($ikuDaftar as $sk)
                <optgroup
                    label="{{ $banyakTahun ? $sk->tahun . ' · ' : '' }}{{ $sk->kode }} · {{ \Illuminate\Support\Str::limit($sk->nama, 80) }}">
                    @foreach ($sk->iku as $i)
                        <option value="{{ $i->id }}" @selected($ikuPilih === (string) $i->id)>
                            IKU {{ $i->nomor }} ·
                            {{ \Illuminate\Support\Str::limit($i->nama, 90) }}{{ $i->aktif ? '' : ' (nonaktif)' }}
                        </option>
                    @endforeach
                </optgroup>
            @endforeach
            <option value="non" @selected($ikuPilih === 'non')>Non-IKU (di luar IKU)</option>
        </select>
        @if ($ikuBerGalat)
            <p class="mt-1.5 text-xs text-red-600">{{ $errors->first('iku') }}</p>
        @else
            <p class="mt-1.5 text-xs text-slate-500">
                {{ $ikuWajib ? 'Pilih IKU yang didukung kegiatan ini, atau Non-IKU kalau di luar IKU.' : 'Boleh dikosongkan. Eselon II yang menetapkan saat meneruskan disposisi.' }}
            </p>
        @endif
    </div>
@endif