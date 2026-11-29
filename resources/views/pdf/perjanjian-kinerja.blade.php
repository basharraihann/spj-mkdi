@php
    use App\Models\PerjanjianKinerja;

    $up = fn($s) => mb_strtoupper((string) $s, 'UTF-8');
    $sasaran = $pk->sasaran ?? [];
    $kegiatan = $pk->kegiatan ?? [];
    $tanggalTtd = $pk->tanggalKosong()
        ? e($pk->tempat) . ',<span style="display:inline-block; width:60px;"></span>' . e($pk->tanggal)
        : e($pk->tempat) . ', ' . e($pk->tanggal);
@endphp
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Perjanjian Kinerja {{ $pk->tahun }} - {{ $pk->judul_jabatan }}</title>
    <style>
        @page {
            margin: 40px 60px;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 13.5px;
            color: #000;
            line-height: 1.45;
        }

        /* ---------- Kop ---------- */
        .header-table {
            width: 100%;
            border-bottom: 4px double #000;
            padding-bottom: 8px;
            margin-bottom: 22px;
        }

        .header-table td {
            vertical-align: middle;
        }

        .logo {
            width: 105px;
            height: auto;
            padding-right: 26px;
        }

        .org-name {
            text-align: center;
            font-weight: bold;
            font-size: 16px;
            line-height: 1.3;
        }

        .org-address {
            text-align: center;
            font-size: 13.5px;
            line-height: 1.45;
        }

        /* ---------- Halaman 1 ---------- */
        .judul {
            text-align: center;
            font-weight: bold;
            font-size: 14px;
            line-height: 1.4;
            margin-bottom: 18px;
        }

        .paragraf {
            text-align: justify;
            margin: 0 0 14px;
        }

        table.pihak {
            border-collapse: collapse;
            margin: 0 0 2px;
        }

        table.pihak td {
            vertical-align: top;
            padding: 0 0 1px;
        }

        table.pihak td.no {
            width: 32px;
            padding-left: 6px;
        }

        table.pihak td.label {
            width: 62px;
        }

        table.pihak td.colon {
            width: 18px;
        }

        .sebutan {
            margin: 0 0 16px;
        }

        /* ---------- Tanda tangan ---------- */
        table.ttd {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
        }

        table.ttd td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 8px;
        }

        .ttd-ruang {
            height: 78px;
        }

        .tebal {
            font-weight: bold;
        }

        /* ---------- Halaman 2: lampiran ---------- */
        .page-break {
            page-break-before: always;
        }

        .lampiran-kepala {
            width: 46%;
            margin-left: 54%;
            font-weight: bold;
            line-height: 1.35;
            margin-bottom: 26px;
        }

        .judul-lampiran {
            text-align: center;
            font-weight: bold;
            font-size: 14px;
            line-height: 1.4;
            margin-bottom: 14px;
        }

        table.tabel {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
            margin-bottom: 16px;
        }

        table.tabel th,
        table.tabel td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: top;
        }

        table.tabel th {
            background: #c6dbf1;
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
        }

        table.tabel tr {
            page-break-inside: avoid;
        }

        .tengah {
            text-align: center;
        }

        .kanan {
            text-align: right;
        }
    </style>
</head>

<body>
    @include('pdf._tanda-sistem')

    {{-- ================= HALAMAN 1: PERJANJIAN ================= --}}
    <table class="header-table">
        <tr>
            <td style="text-align:left;">
                <table style="margin:0 0 0 30px; border-collapse:collapse;">
                    <tr>
                        <td class="logo">
                            <img src="{{ public_path('images/logo.png') }}" class="logo">
                        </td>
                        <td>
                            <div class="org-name">KEMENTERIAN KOORDINATOR BIDANG PANGAN<br>REPUBLIK INDONESIA</div>
                            <div class="org-address">Graha Mandiri, Jl. Imam Bonjol No. 61, Jakarta Pusat 10310<br>Email:
                                kemenkopangan@kemenkopangan.go.id</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="judul">
        PERJANJIAN KINERJA TAHUN {{ $pk->tahun }}<br>
        {{ $up($pk->judul_jabatan) }}
    </div>

    <p class="paragraf">
        Dalam rangka mewujudkan manajemen pemerintahan yang efektif, transparan dan akuntabel serta
        berorientasi pada hasil, kami yang bertanda tangan di bawah ini :
    </p>

    <table class="pihak">
        <tr>
            <td class="no">1</td>
            <td class="label">Nama</td>
            <td class="colon">:</td>
            <td>{{ $pk->pihak1_nama }}</td>
        </tr>
        <tr>
            <td class="no"></td>
            <td class="label">Jabatan</td>
            <td class="colon">:</td>
            <td>{{ $pk->pihak1_jabatan }}</td>
        </tr>
    </table>
    <div class="sebutan">Selanjutnya disebut <b>PIHAK PERTAMA</b></div>

    <table class="pihak">
        <tr>
            <td class="no">2</td>
            <td class="label">Nama</td>
            <td class="colon">:</td>
            <td>{{ $pk->pihak2_nama }}</td>
        </tr>
        <tr>
            <td class="no"></td>
            <td class="label">Jabatan</td>
            <td class="colon">:</td>
            <td>{{ $pk->pihak2_jabatan }}</td>
        </tr>
    </table>
    <div class="sebutan">Selaku atasan <b>PIHAK PERTAMA</b>, selanjutnya disebut <b>PIHAK KEDUA</b></div>

    <p class="paragraf">
        <b>PIHAK PERTAMA</b> berjanji akan mewujudkan target kinerja yang seharusnya sesuai lampiran
        perjanjian ini, dalam rangka mencapai target kinerja jangka menengah seperti yang telah ditetapkan
        dalam dokumen perencanaan. Keberhasilan dan kegagalan pencapaian target kinerja tersebut menjadi
        tanggung jawab kami.
    </p>

    <p class="paragraf" style="margin-bottom: 40px;">
        <b>PIHAK KEDUA</b> akan melakukan supervisi yang diperlukan serta akan melakukan evaluasi terhadap
        capaian kinerja dari perjanjian ini dan mengambil tindakan yang diperlukan dalam rangka pemberian
        penghargaan dan sanksi.
    </p>

    <table class="ttd">
        <tr>
            <td></td>
            <td>{!! $tanggalTtd !!}</td>
        </tr>
        <tr>
            <td style="padding-top: 34px;" class="tebal">PIHAK KEDUA,</td>
            <td style="padding-top: 34px;" class="tebal">PIHAK PERTAMA,</td>
        </tr>
        <tr>
            <td class="ttd-ruang"></td>
            <td class="ttd-ruang"></td>
        </tr>
        <tr>
            <td class="tebal">{{ $pk->pihak2_nama }}</td>
            <td class="tebal">{{ $pk->pihak1_nama }}</td>
        </tr>
    </table>

    {{-- ================= HALAMAN 2: LAMPIRAN ================= --}}
    <div class="page-break"></div>

    <div class="lampiran-kepala">
        LAMPIRAN<br>
        PERJANJIAN KINERJA TAHUN {{ $pk->tahun }}<br>
        {{ $up($pk->judul_jabatan) }}
    </div>

    <div class="judul-lampiran">
        TARGET KINERJA TAHUN {{ $pk->tahun }}<br>
        {{ $up($pk->judul_jabatan) }}
    </div>

    <table class="tabel">
        <thead>
            <tr>
                <th colspan="2" style="width: 46%;">SASARAN PROGRAM</th>
                <th colspan="2">INDIKATOR KINERJA</th>
                <th style="width: 15%;">TARGET<br>TAHUNAN</th>
            </tr>
        </thead>
        <tbody>
            @php $noInd = 0; @endphp
            @foreach ($sasaran as $s)
                @php $ind = $s['indikator'] ?? []; $n = max(count($ind), 1); @endphp
                @foreach ($ind ?: [['uraian' => '', 'target' => '']] as $i => $row)
                    @php $noInd++; @endphp
                    <tr>
                        @if ($i === 0)
                            <td rowspan="{{ $n }}" style="width: 9%;">{{ $s['kode'] ?? '' }}</td>
                            <td rowspan="{{ $n }}">{{ $s['uraian'] ?? '' }}</td>
                        @endif
                        <td class="tengah" style="width: 4%;">{{ $noInd }}</td>
                        <td>{{ $row['uraian'] ?? '' }}</td>
                        <td class="tengah">{{ $row['target'] ?? '' }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

    @if (count($kegiatan))
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 9%;">NO</th>
                    <th>KEGIATAN</th>
                    <th style="width: 26%;">ANGGARAN</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($kegiatan as $i => $k)
                    <tr>
                        <td class="tengah">{{ $i + 1 }}</td>
                        <td>{{ $k['uraian'] ?? '' }}</td>
                        <td class="kanan">{{ PerjanjianKinerja::rupiah($k['anggaran'] ?? 0) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2" class="tengah tebal">JUMLAH ANGGARAN</td>
                    <td class="kanan tebal">{{ PerjanjianKinerja::rupiah($pk->totalAnggaran()) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <table class="ttd" style="margin-top: 10px;">
        <tr>
            <td></td>
            <td>{!! $tanggalTtd !!}</td>
        </tr>
        <tr>
            <td style="padding-top: 20px;">{{ $pk->pihak2_jabatan }}</td>
            <td style="padding-top: 20px;">{{ $pk->pihak1_jabatan }}</td>
        </tr>
        <tr>
            <td class="ttd-ruang"></td>
            <td class="ttd-ruang"></td>
        </tr>
        <tr>
            <td class="tebal">{{ $pk->pihak2_nama }}</td>
            <td class="tebal">{{ $pk->pihak1_nama }}</td>
        </tr>
    </table>
</body>

</html>
