{{--
Tombol aksi seragam untuk seluruh aplikasi (Lihat, Ubah/Edit, PDF, Unduh, Hapus, dll).
Gaya kalem: kotak putih bergaris abu + ikon kecil berwarna lembut sesuai jenis
(Lihat biru, Ubah kuning tua, PDF merah bata, Unduh hijau, Duplikat ungu). Saat disorot latar ikut
berwarna sangat muda. Hapus = teks merah, Simpan = biru penuh.

Contoh:
<x-tombol-aksi jenis="lihat" :href="route('agendas.show', $agenda)" />
<x-tombol-aksi jenis="ubah" :href="route('pk.edit', $pk)" />
<x-tombol-aksi jenis="pdf" :href="route('pk.pdf', $pk)" target="_blank" />
<x-tombol-aksi jenis="hapus" onclick="confirmDelete('form-id', 'data ini')" />
<x-tombol-aksi jenis="ubah" @click="edit = !edit">Ubah IKU</x-tombol-aksi>

Props:
- jenis   : lihat | detail | ubah | edit | pdf | unduh | salin | log | hapus | batal | simpan | tambah | netral
- href    : bila diisi jadi <a>, bila kosong jadi <button type="button">
- ikon    : false = tanpa ikon sama sekali (juga untuk hanya-ikon)
- hanyaIkon : true = hanya ikon (label jadi title/aria-label), untuk tempat sempit
- ukuran  : sm (default, untuk tabel) | md (untuk header/form)
Untuk hapus dengan form DELETE pakai <x-delete-button>, gayanya sama.
--}}

@props([
    'jenis' => 'netral',
    'href' => null,
    'ikon' => true,
    'hanyaIkon' => false,
    'ukuran' => 'sm',
])

@php
    $jenis = ['edit' => 'ubah', 'detail' => 'lihat'][$jenis] ?? $jenis;

    // Gaya sederhana: semua tombol netral (putih, garis abu), Hapus hanya teksnya merah,
    // Simpan satu-satunya yang berwarna penuh (aksi utama).
    $netral = 'border-slate-300 bg-white text-slate-700 shadow-sm shadow-slate-200/60 hover:bg-slate-50 hover:text-slate-900';
    $warna = [
        'lihat' => 'border-slate-300 bg-white text-slate-700 shadow-sm shadow-slate-200/60 hover:border-sky-300 hover:bg-sky-50 hover:text-sky-800',
        'ubah' => 'border-slate-300 bg-white text-slate-700 shadow-sm shadow-slate-200/60 hover:border-amber-300 hover:bg-amber-50 hover:text-amber-800',
        'pdf' => 'border-slate-300 bg-white text-slate-700 shadow-sm shadow-slate-200/60 hover:border-rose-300 hover:bg-rose-50 hover:text-rose-800',
        'unduh' => 'border-slate-300 bg-white text-slate-700 shadow-sm shadow-slate-200/60 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800',
        'salin' => 'border-slate-300 bg-white text-slate-700 shadow-sm shadow-slate-200/60 hover:border-violet-300 hover:bg-violet-50 hover:text-violet-800',
        'log' => 'border-slate-300 bg-white text-slate-700 shadow-sm shadow-slate-200/60 hover:border-slate-400 hover:bg-slate-50 hover:text-slate-900',
        'tambah' => 'border-blue-700 bg-blue-700 text-white shadow-sm hover:border-blue-800 hover:bg-blue-800',
        'hapus' => 'border-slate-300 bg-white text-red-600 shadow-sm shadow-slate-200/60 hover:border-red-300 hover:bg-red-50 hover:text-red-700',
        'simpan' => 'border-blue-700 bg-blue-700 text-white hover:border-blue-800 hover:bg-blue-800',
        'batal' => 'border-transparent bg-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900',
    ][$jenis] ?? $netral;

    $labelBawaan = [
        'lihat' => 'Lihat', 'ubah' => 'Ubah', 'pdf' => 'PDF', 'unduh' => 'Unduh', 'salin' => 'Duplikat', 'log' => 'Log',
        'simpan' => 'Simpan', 'hapus' => 'Hapus', 'batal' => 'Batal', 'tambah' => 'Tambah', 'netral' => '',
    ][$jenis] ?? '';

    // Warna ikon: lembut, satu nada per jenis aksi.
    $warnaIkon = [
        'lihat' => 'text-sky-600', 'ubah' => 'text-amber-600', 'pdf' => 'text-rose-600',
        'unduh' => 'text-emerald-600', 'salin' => 'text-violet-600', 'log' => 'text-slate-500', 'hapus' => 'text-red-500',
    ][$jenis] ?? '';

    // Heroicons outline 24px
    $path = [
        'lihat' => 'M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
        'ubah' => 'm16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10',
        'pdf' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m.75 12 3 3m0 0 3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
        'unduh' => 'M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3',
        'salin' => 'M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75',
        'log' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'simpan' => 'm4.5 12.75 6 6 9-13.5',
        'hapus' => 'm14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0',
        'batal' => 'M6 18 18 6M6 6l12 12',
        'tambah' => 'M12 4.5v15m7.5-7.5h-15',
    ][$jenis] ?? null;

    $teks = $slot->isEmpty() ? $labelBawaan : trim($slot);
    $tampilIkon = true;
    $ukuranKelas = $hanyaIkon
        ? ($ukuran === 'md' ? 'h-9 w-9' : 'h-8 w-8')
        : ($ukuran === 'md' ? 'h-9 gap-2 px-4 text-sm' : 'h-8 gap-1.5 px-3 text-xs');
    $kelas = 'inline-flex shrink-0 cursor-pointer items-center justify-center whitespace-nowrap rounded-md border font-medium no-underline transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:ring-offset-1 disabled:pointer-events-none disabled:opacity-50 '
        . $ukuranKelas . ' ' . $warna;
    $ikonKelas = ($ukuran === 'md' ? 'h-4 w-4' : 'h-3.5 w-3.5') . ' ' . $warnaIkon;
    $tag = $href ? 'a' : 'button';
    $ekstra = $hanyaIkon && $teks ? ['title' => strip_tags($teks), 'aria-label' => strip_tags($teks)] : [];
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @elseif (!$attributes->has('type')) type="button" @endif
    {{ $attributes->merge(array_merge($ekstra, ['class' => $kelas])) }}>
    @if ($ikon && $tampilIkon && $path)
        <svg class="{{ $ikonKelas }} shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}" />
        </svg>
    @endif
    @unless ($hanyaIkon)
        <span>{!! $teks !!}</span>
    @endunless
</{{ $tag }}>
