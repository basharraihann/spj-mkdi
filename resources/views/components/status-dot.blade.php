{{--
    Titik warna status, warnanya dari App\Support\Warna (satu sumber untuk seluruh aplikasi).
    <x-status-dot kelompok="status" kunci="outstanding" />
    <x-status-dot kelompok="pegawai" kunci="non_pns" ukuran="h-2 w-2" />
    Kelompok: status | tahap | anggaran | pegawai | berkas | disposisi
--}}
@props(['kelompok' => 'status', 'kunci' => null, 'ukuran' => 'h-1.5 w-1.5'])

<span {{ $attributes->merge(['class' => 'inline-block shrink-0 rounded-full ' . $ukuran . ' ' . \App\Support\Warna::dot($kelompok, $kunci)]) }} aria-hidden="true"></span>
