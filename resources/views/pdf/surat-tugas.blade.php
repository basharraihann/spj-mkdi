{{--
    Dokumen Surat Tugas (PDF dan pratinjau). $d dari App\Services\SuratTugasDokumen.
    $pratinjau = true: dirender di iframe form (tanpa tanda sistem, ada bingkai halaman).
    1 peserta  -> template perorangan (identitas peserta langsung di badan surat).
    >1 peserta -> template dengan lampiran "Daftar Peserta yang Ditugaskan".
--}}
@php
    $pratinjau = $pratinjau ?? false;
    $ada = fn($v, $kosong = '………………') => $v !== '' && $v !== null ? e($v) : '<span style="color:#9ca3af">' . $kosong . '</span>';
    $p1 = $d['peserta'][0] ?? null;
@endphp
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Surat Tugas {{ $d['nomor'] }}</title>
    <style>
        @page { margin: 36px 64px 44px 64px; }
        body { font-family: "DejaVu Serif", serif; font-size: 10.5pt; color: #000; line-height: 1.35; }
        @if ($pratinjau)
            body { margin: 0; padding: 36px 64px 44px 64px; background: #fff; }
        @endif
        .kop { width: 100%; border-bottom: 3px solid #000; margin-bottom: 14px; padding-bottom: 6px; }
        .kop td { vertical-align: middle; }
        .logo { width: 86px; height: auto; }
        .org { text-align: center; font-weight: bold; font-size: 12.5pt; line-height: 1.3; font-family: Arial, sans-serif; }
        .alamat { text-align: center; font-size: 10.5pt; line-height: 1.4; font-family: Arial, sans-serif; }
        .judul { text-align: center; font-weight: bold; margin: 8px 0 0; font-size: 11pt; }
        .nomor { text-align: center; margin: 2px 0 14px; }
        table.blok { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.blok td { vertical-align: top; padding: 0; }
        td.lbl { width: 76px; }
        td.sep { width: 12px; }
        td.no { width: 20px; text-align: left; }
        .teks { text-align: justify; }
        .tengah { text-align: center; font-weight: bold; margin: 12px 0 8px; }
        .ttd { width: 46%; margin-left: 54%; margin-top: 14px; page-break-inside: avoid; }
        .ttd .ruang { height: 62px; }
        table.daftar { width: 100%; border-collapse: collapse; font-size: 10pt; }
        table.daftar th, table.daftar td { border: 1px solid #000; padding: 3px 5px; vertical-align: middle; }
        table.daftar th { text-align: center; }
        .c { text-align: center; }
    </style>
</head>

<body>
    @unless ($pratinjau)
        @include('pdf._tanda-sistem')
    @endunless

    <table class="kop">
        <tr>
            <td style="width:96px;"><img src="{{ public_path('images/logo.png') }}" class="logo"></td>
            <td>
                <div class="org">KEMENTERIAN KOORDINATOR BIDANG PANGAN<br>REPUBLIK INDONESIA</div>
                <div class="alamat">Graha Mandiri, Jl. Imam Bonjol No. 61, Jakarta Pusat 10310<br>Email: kemenkopangan@kemenkopangan.go.id</div>
            </td>
        </tr>
    </table>

    <div class="judul">SURAT TUGAS</div>
    <div class="nomor">NOMOR: {!! $ada($d['nomor']) !!}</div>

    <table class="blok">
        <tr>
            <td class="lbl">Menimbang</td><td class="sep">:</td>
            <td class="teks">Bahwa dalam rangka kegiatan {!! $ada($d['kegiatan'], '[kegiatan]') !!}, dianggap perlu dibuatkan surat tugas untuk melaksanakan tugas tersebut;</td>
        </tr>
    </table>

    <table class="blok">
        <tr>
            <td class="lbl">Dasar</td><td class="sep">:</td>
            <td>
                <table class="blok" style="margin:0;">
                    @forelse ($d['dasar'] as $i => $baris)
                        <tr><td class="no">{{ $i + 1 }}.</td><td class="teks">{{ $baris }}</td></tr>
                    @empty
                        <tr><td class="no">1.</td><td class="teks"><span style="color:#9ca3af">[dasar surat tugas]</span></td></tr>
                    @endforelse
                </table>
            </td>
        </tr>
    </table>

    <div class="tengah">MEMBERI TUGAS</div>

    <table class="blok">
        <tr>
            <td class="lbl">Kepada</td><td class="sep">:</td>
            <td class="teks">
                @if ($d['tunggal'])
                    <table class="blok" style="margin:0;">
                        <tr><td style="width:80px;">Nama</td><td class="sep">:</td><td>{{ $p1['nama'] }}</td></tr>
                        <tr><td></td><td></td><td>NIP. {{ $p1['nip'] !== '' ? $p1['nip'] : '-' }}</td></tr>
                        <tr><td>Golongan</td><td class="sep">:</td><td>{{ $p1['golongan'] }}</td></tr>
                        <tr><td>Jabatan</td><td class="sep">:</td><td>{{ $p1['jabatan'] !== '' ? $p1['jabatan'] : '-' }}</td></tr>
                    </table>
                @elseif (count($d['peserta']) > 1)
                    Para Pejabat/Staf yang tercantum pada lampiran Surat Tugas ini.
                @else
                    <span style="color:#9ca3af">[pilih peserta]</span>
                @endif
            </td>
        </tr>
    </table>

    <table class="blok">
        <tr>
            <td class="lbl">Untuk</td><td class="sep">:</td>
            <td>
                <table class="blok" style="margin:0;">
                    <tr>
                        <td class="no">1.</td>
                        <td class="teks">Melakukan Perjalanan Dinas dalam rangka {!! $ada($d['kegiatan'], '[kegiatan]') !!}
                            pada tanggal {!! $ada($d['rentang'], '[tanggal]') !!}@if ($d['tempat'] !== '') di {{ $d['tempat'] }}@endif;</td>
                    </tr>
                    <tr>
                        <td class="no">2.</td>
                        <td class="teks">Selesai melaksanakan tugas agar menyampaikan laporan tertulis sesuai dengan ketentuan yang berlaku;</td>
                    </tr>
                    <tr>
                        <td class="no">3.</td>
                        <td class="teks">Biaya yang diperlukan untuk kegiatan tersebut dibebankan pada Anggaran Satuan Kerja Kementerian Koordinator Bidang Pangan Tahun {{ $d['tahun'] }}.</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @include('surat-tugas._ttd', ['d' => $d])

    @if (count($d['peserta']) > 1)
        <div style="page-break-before: always;"></div>
        <table style="margin-left:56%; border-collapse:collapse; font-size:10pt;">
            <tr><td colspan="3"><b>Lampiran Surat Tugas</b></td></tr>
            <tr><td>Nomor</td><td style="padding:0 4px;">:</td><td>{{ $d['nomor'] }}</td></tr>
            <tr><td>Tanggal</td><td style="padding:0 4px;">:</td><td>{{ $d['tanggal_surat'] }}</td></tr>
        </table>
        <div class="tengah" style="margin-top:16px;">DAFTAR PESERTA YANG DITUGASKAN</div>
        <table class="daftar">
            <thead>
                <tr><th style="width:26px;">No</th><th>Nama/NIP</th><th style="width:78px;">Gol</th><th style="width:130px;">Jabatan</th><th style="width:92px;">Tanggal</th></tr>
            </thead>
            <tbody>
                @foreach ($d['peserta'] as $i => $p)
                    <tr>
                        <td class="c">{{ $i + 1 }}</td>
                        <td>{{ $p['nama'] }}@if ($p['nip'] !== '')<br>NIP. {{ $p['nip'] }}@endif</td>
                        <td class="c">{{ $p['golongan'] }}</td>
                        <td class="c">{{ $p['jabatan'] }}</td>
                        <td class="c">{{ $p['tanggal'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @include('surat-tugas._ttd', ['d' => $d, 'tanpaTanggal' => true])
    @endif
</body>

</html>
