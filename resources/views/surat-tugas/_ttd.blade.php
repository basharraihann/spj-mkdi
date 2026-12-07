{{-- Blok tanda tangan Surat Tugas (halaman surat dan lampiran). --}}
<div class="ttd">
    @if (empty($tanpaTanggal))
        {{ $d['tempat_ttd'] }}, {{ $d['tanggal_surat'] !== '' ? $d['tanggal_surat'] : '………………' }}<br>
    @endif
    {!! $d['ttd_jabatan'] !== '' ? nl2br(e($d['ttd_jabatan'])) : '<span style="color:#9ca3af">[jabatan penandatangan]</span>' !!}
    <div class="ruang"></div>
    {{ $d['ttd_nama'] !== '' ? $d['ttd_nama'] : '[nama penandatangan]' }}
</div>
