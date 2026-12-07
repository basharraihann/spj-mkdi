{{-- Blok tanda tangan Surat Tugas (halaman surat dan lampiran).
    ${ttd_pengirim} = penanda posisi tanda tangan untuk Srikandi; jangan diubah. --}}
<div class="ttd">
    @if (empty($tanpaTanggal))
        {{ $d['tempat_ttd'] }}, {{ $d['tanggal_surat'] !== '' ? $d['tanggal_surat'] : '………………' }}<br>
    @endif
    {!! $d['ttd_jabatan'] !== '' ? nl2br(e($d['ttd_jabatan'])) : '<span style="color:#9ca3af">[jabatan penandatangan]</span>' !!}
    <div class="ruang">${ttd_pengirim}</div>
    {{ $d['ttd_nama'] !== '' ? $d['ttd_nama'] : '[nama penandatangan]' }}
</div>
