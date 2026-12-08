{{--
    Tanda Terima Berkas (kontrol fisik SPP/SPM), A4 landscape. Mengikuti template TTD_PPSPM_horizontal.
    Satu blok per unit kerja (unit berikutnya mulai di halaman baru). Baris nama kolom diulang otomatis kalau tabel lanjut ke halaman berikut.
    Kolom PPK, PPSPM, Kembali dari PPSPM, Bendahara Pengeluaran sengaja kosong untuk paraf / tanggal.
    Variabel: $perUnit = [{unit: "Biro ...", baris: [{nomor_spp, deskripsi, nominal_memo, ...}]}]
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Tanda Terima Berkas</title>
    <style>
        @page { margin: 28px 30px; }
        body { font-family: Helvetica, Arial, sans-serif; color: #000; font-size: 10px; }
        .unit { page-break-after: always; }
        .unit:last-child { page-break-after: auto; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #000; padding: 4px 5px; vertical-align: middle; }
        table.kepala td { border-bottom: 0; }
        .judul { font-size: 14px; font-weight: bold; text-align: center; padding: 7px 5px; }
        .sub { font-size: 9px; font-weight: bold; text-align: center; padding: 6px 5px; }
        thead tr.kolom th { background: #e6e6e6; font-size: 8.5px; font-weight: bold; text-align: center; height: 26px; }
        tbody td { height: 26px; font-size: 9px; }
        .tengah { text-align: center; }
        .uang { text-align: center; font-size: 10px; white-space: nowrap; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    @foreach ($perUnit as $g)
        <div class="unit">
            {{-- Judul dibuat tabel sendiri supaya lebar kolom di bawahnya terbaca DomPDF (baris pertama tabel = patokan lebar) --}}
            <table class="kepala">
                <tr><td class="judul">Tanda Terima Berkas</td></tr>
                <tr><td class="sub">Unit Kerja: {{ $g['unit'] }}</td></tr>
            </table>
            <table>
                <thead>
                    <tr class="kolom">
                        <th style="width: 4%">No</th>
                        <th style="width: 11%">Nomor SPP/SPM</th>
                        <th style="width: 27%">Deskripsi Kegiatan</th>
                        <th style="width: 11%">Nominal</th>
                        <th style="width: 9%">PPK</th>
                        <th style="width: 9%">PPSPM</th>
                        <th style="width: 13.5%">Kembali dari PPSPM</th>
                        <th style="width: 15.5%">Bendahara Pengeluaran</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($g['baris'] as $m)
                        <tr>
                            <td class="tengah">{{ $loop->iteration }}</td>
                            <td class="tengah">{{ $m['nomor_spp'] }}</td>
                            <td>{{ $m['deskripsi'] }}</td>
                            <td class="uang">{{ (int) $m['nominal_memo'] > 0 ? 'Rp' . number_format((int) $m['nominal_memo'], 0, ',', '.') : '' }}</td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
</body>
</html>
