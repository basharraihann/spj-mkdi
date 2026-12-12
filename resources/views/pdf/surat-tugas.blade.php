{{--
    Dokumen Surat Tugas (PDF dan pratinjau). $d dari App\Services\SuratTugasDokumen.
    $pratinjau = true: dirender di iframe form (tanpa tanda sistem, ada bingkai halaman).
    1 peserta  -> template perorangan (identitas peserta langsung di badan surat).
    >1 peserta -> template dengan lampiran "Daftar Peserta yang Ditugaskan".

    Ukuran diambil langsung dari PDF contoh (A4 595 x 842 pt), semua dalam pt:
      - kop  : logo 86 x 85 pt di x=86 pt, teks Arial 12 pt, garis 3 pt (x 44 s.d. 565 pt)
      - isi  : Bookman Old Style 11 pt, spasi 1 (12,9 pt), kiri 70,6 pt, kanan 74 pt
      - kolom: label 94,8 pt | titik dua 19,8 pt | isi
      - ttd  : mulai x=327 pt, lebar 194 pt
    Font Bookman Old Style & Arial (TTF) ada di public/fonts/ (disalin otomatis, lihat App\Services\FontSuratTugas).
    PDF: font didaftarkan ke DomPDF oleh controller; $fontPdf = keluarga font yang berhasil. Yang gagal -> DejaVu.
--}}
@php
    $pratinjau = $pratinjau ?? false;
    $tunggal = (bool) ($d['tunggal'] ?? false);
    $jamak = count($d['peserta']) > 1;
    $p1 = $d['peserta'][0] ?? null;

    // Placeholder abu-abu hanya muncul di pratinjau; di PDF final dibiarkan kosong (seperti contoh "NOMOR: ").
    $ada = fn($v, $kosong = '………………') => $v !== '' && $v !== null
        ? e($v)
        : ($pratinjau ? '<span class="kosong">' . $kosong . '</span>' : '');

    // dompdf membaca font dari path lokal, browser (pratinjau) dari URL.
    $font = fn($f) => $pratinjau ? asset('fonts/' . $f) : public_path('fonts/' . $f);
    // Tinggi baris. dompdf: tinggi baris = line-height x tinggi font (ascent+descent) x 1,1 (font_height_ratio),
    // jadi 0,918 (kurang lebih 1/1,1) menghasilkan spasi "single" seperti Word (12,9 pt). Browser pakai nilai pt aslinya.
    $lh = fn($pt, $rasio) => $pratinjau ? $pt . 'pt' : $rasio;

    // Pratinjau (browser): @font-face dari URL. PDF: tanpa @font-face (sudah didaftarkan aman oleh controller).
    $fontFiles = $pratinjau ? \App\Services\FontSuratTugas::FILE : [];
    $fontPdf = $pratinjau ? ['Bookman Old Style', 'Arial'] : ($fontPdf ?? []);
    $fontSerif = in_array('Bookman Old Style', $fontPdf, true) ? '"Bookman Old Style", "DejaVu Serif", serif' : '"DejaVu Serif", serif';
    $fontSans = in_array('Arial', $fontPdf, true) ? 'Arial, "Liberation Sans", "DejaVu Sans", sans-serif' : '"DejaVu Sans", sans-serif';
@endphp
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Surat Tugas {{ $d['nomor'] }}</title>
    <style>
        @foreach ($fontFiles as [$fam, $file, $weight, $style])
            @if (file_exists(public_path('fonts/' . $file)))
                @font-face { font-family: '{{ $fam }}'; src: url('{{ $font($file) }}') format('truetype'); font-weight: {{ $weight }}; font-style: {{ $style }}; }
            @endif
        @endforeach

        /* Margin halaman: atas 12 pt (logo kop), kiri/kanan 25 pt (tepi tabel lampiran), bawah 36 pt.
           Badan surat diberi indent sendiri lewat .isi supaya kop & tabel lampiran bisa lebih lebar. */
        @page { size: A4 portrait; margin: 12pt 25pt 36pt 25pt; }

        body, div, p, table { margin: 0; padding: 0; }
        body {
            font-family: {!! $fontSerif !!};
            font-size: 11pt; line-height: {{ $lh(12.9, 0.918) }}; color: #000;
        }
        @if ($pratinjau)
            html { background: #e5e7eb; }
            body { width: 595pt; margin: 0 auto; background: #fff; padding: 12pt 25pt 36pt 25pt; box-sizing: border-box; }
            .pemisah-halaman { margin: 36pt -25pt 12pt; border-top: 10pt solid #e5e7eb; }
        @endif

        .kosong { color: #9ca3af; }
        table { border-collapse: collapse; border-spacing: 0; }
        td, th { padding: 0; vertical-align: top; }

        /* ---------- KOP ---------- */
        table.kop { width: 545pt; }
        table.kop td.kop-logo { width: 86.2pt; padding-left: 61.2pt; }
        table.kop td.kop-logo img { display: block; width: 86.2pt; height: 85.1pt; }
        table.kop td.kop-teks {
            padding: 18pt 21.6pt 0 0; text-align: center;
            font-family: {!! $fontSans !!}; font-size: 12pt; line-height: {{ $lh(15.9, 1.045) }};
        }
        table.kop td.kop-teks b { font-weight: bold; }
        .garis-kop { height: 0; border-top: 3pt solid #000; margin: 10.1pt 4.8pt 0 18.8pt; }

        /* ---------- BADAN SURAT ---------- */
        .isi { padding: 0 48.7pt 0 45.6pt; }          /* teks: x 70,6 pt s.d. 521,3 pt */
        .judul { text-align: center; font-weight: bold; margin-top: 18pt; }
        .nomor { text-align: center; margin-top: 6.3pt; padding-left: 13pt; }
        .tengah { text-align: center; font-weight: bold; }

        table.blok { width: 100%; }
        table.blok td.lbl { width: 94.8pt; }
        table.blok td.sep { width: 19.8pt; }
        .teks { text-align: justify; }

        table.nomoran { width: 100%; }
        table.nomoran td.no { text-align: right; padding-right: 7.7pt; }
        table.nomoran.dasar td.no { width: 18pt; }    /* "1." di x 192,9 pt, teks di x 210,9 pt */
        table.nomoran.untuk td.no { width: 12.4pt; }  /* "1." di x 187,2 pt, teks di x 205,3 pt */

        table.identitas td.id-lbl { width: 70.1pt; }
        table.identitas td.id-sep { width: 14.2pt; }

        .m-menimbang { margin-top: 21.3pt; }
        .m-dasar     { margin-top: 13pt; }
        .m-memberi   { margin-top: 16pt; padding-left: 13pt; }
        .m-kepada    { margin-top: {{ $tunggal ? '2pt' : '15pt' }}; }
        .m-untuk     { margin-top: {{ $tunggal ? '25pt' : '15pt' }}; }

        /* ---------- TANDA TANGAN (dipakai oleh surat-tugas._ttd) ---------- */
        .ttd-wrap { margin-left: 256.7pt; width: 194pt; margin-top: 13.5pt; page-break-inside: avoid; text-align: left; }
        .ttd-wrap .ttd { width: auto; margin: 0; page-break-inside: avoid; }
        .ttd-wrap .ttd .ruang { height: 41.7pt; padding-top: 28pt; }
        .ttd-wrap.lampiran { margin-top: 41pt; }
        .ttd-wrap.lampiran .ttd .ruang { height: 34.7pt; padding-top: 22pt; }

        /* ---------- LAMPIRAN ---------- */
        .lampiran-atas { padding-top: 59.2pt; }        /* "Lampiran Surat Tugas" di y = 71 pt */
        table.lampiran-info { margin-left: 357.5pt; line-height: {{ $lh(13.9, 0.983) }}; }
        table.lampiran-info td.li-lbl { width: 53.1pt; }
        table.lampiran-info td.li-sep { width: 6pt; }
        .judul-daftar { text-align: center; font-weight: bold; margin: 27.9pt 0 0; }

        /* Tabel selebar area cetak (545 pt), huruf 11 pt seperti contoh. Lebar kolom di bawah = lebar isi (total - padding 8 pt - garis). */
        table.daftar { width: 545pt; margin: 15.3pt 0 0; font-size: 11pt; line-height: {{ $lh(12.9, 0.918) }}; }
        table.daftar th, table.daftar td {
            border: 0.48pt solid #000; padding: 2pt 4pt; vertical-align: middle; text-align: center;
        }
        table.daftar th { font-weight: bold; }
        table.daftar td.nama { text-align: left; }
        table.daftar .nip { white-space: nowrap; }
        table.daftar .k-no  { width: 19.52pt; }
        table.daftar .k-nm  { width: 163.52pt; }
        table.daftar .k-gol { width: 68.52pt; }
        table.daftar .k-jab { width: 159.52pt; }
        table.daftar .k-tgl { width: 91.52pt; }
    </style>
</head>

<body>
    @unless ($pratinjau)
        {{-- Surat tugas sengaja tanpa tanda "dibuat melalui Sistem SPJ" (dokumen resmi bertanda tangan). --}}
    @endunless

    {{-- ================= KOP ================= --}}
    <table class="kop">
        <tr>
            <td class="kop-logo"><img src="{{ $pratinjau ? asset('images/logo.png') : public_path('images/logo.png') }}"></td>
            <td class="kop-teks">
                <b>KEMENTERIAN KOORDINATOR BIDANG PANGAN</b><br>
                <b>REPUBLIK INDONESIA</b><br>
                Graha Mandiri, Jl. Imam Bonjol No. 61, Jakarta Pusat 10310<br>
                Email:&nbsp; kemenkopangan@kemenkopangan.go.id
            </td>
        </tr>
    </table>
    <div class="garis-kop"></div>

    <div class="isi">
        <div class="judul">SURAT TUGAS</div>
        <div class="nomor">NOMOR: {!! $ada($d['nomor']) !!}</div>

        {{-- ================= MENIMBANG ================= --}}
        <table class="blok m-menimbang">
            <tr>
                <td class="lbl">Menimbang</td>
                <td class="sep">:</td>
                <td class="teks">
                    @if ($tunggal)
                        Bahwa dalam rangka kegiatan {!! $ada($d['kegiatan'], '[kegiatan]') !!} pada {!! $ada($d['rentang'], '[tanggal]') !!}@if ($d['tempat'] !== '') di {{ $d['tempat'] }}@endif, dianggap perlu dibuatkan surat tugas untuk melaksanakan tugas tersebut;
                    @else
                        Bahwa dalam rangka kegiatan {!! $ada($d['kegiatan'], '[kegiatan]') !!}, dianggap perlu dibuatkan surat tugas untuk melaksanakan tugas tersebut;
                    @endif
                </td>
            </tr>
        </table>

        {{-- ================= DASAR ================= --}}
        <table class="blok m-dasar">
            <tr>
                <td class="lbl">Dasar</td>
                <td class="sep">:</td>
                <td>
                    <table class="nomoran dasar">
                        @forelse ($d['dasar'] as $i => $baris)
                            <tr><td class="no">{{ $i + 1 }}.</td><td class="teks">{{ $baris }}</td></tr>
                        @empty
                            <tr><td class="no">1.</td><td class="teks">{!! $pratinjau ? '<span class="kosong">[dasar surat tugas]</span>' : '' !!}</td></tr>
                        @endforelse
                    </table>
                </td>
            </tr>
        </table>

        <div class="tengah m-memberi">MEMBERI TUGAS</div>

        {{-- ================= KEPADA ================= --}}
        <table class="blok m-kepada">
            <tr>
                <td class="lbl">Kepada</td>
                <td class="sep">:</td>
                <td class="teks">
                    @if ($tunggal)
                        <table class="identitas">
                            <tr><td class="id-lbl">Nama</td><td class="id-sep">:</td><td>{{ $p1['nama'] }}</td></tr>
                            <tr><td></td><td></td><td>NIP. {{ $p1['nip'] !== '' ? $p1['nip'] : '-' }}</td></tr>
                            <tr><td class="id-lbl">Golongan</td><td class="id-sep">:</td><td>{{ $p1['golongan'] !== '' ? $p1['golongan'] : '-' }}</td></tr>
                            <tr><td class="id-lbl">Jabatan</td><td class="id-sep">:</td><td>{{ $p1['jabatan'] !== '' ? $p1['jabatan'] : '-' }}</td></tr>
                        </table>
                    @elseif ($jamak)
                        <div style="text-align: left;">Para Pejabat/Staf yang tercantum pada lampiran Surat<br>Tugas ini.</div>
                    @else
                        {!! $pratinjau ? '<span class="kosong">[pilih peserta]</span>' : '' !!}
                    @endif
                </td>
            </tr>
        </table>

        {{-- ================= UNTUK ================= --}}
        <table class="blok m-untuk">
            <tr>
                <td class="lbl">Untuk</td>
                <td class="sep">:</td>
                <td>
                    <table class="nomoran untuk">
                        <tr>
                            <td class="no">1.</td>
                            <td class="teks">Melakukan Perjalanan Dinas dalam rangka {!! $ada($d['kegiatan'], '[kegiatan]') !!} pada{{ $tunggal ? '' : ' tanggal' }} {!! $ada($d['rentang'], '[tanggal]') !!}@if ($d['tempat'] !== '') di {{ $d['tempat'] }}@endif;</td>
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

        <div class="ttd-wrap">
            @include('surat-tugas._ttd', ['d' => $d])
        </div>
    </div>

    {{-- ================= LAMPIRAN (>1 peserta) ================= --}}
    @if ($jamak)
        @if ($pratinjau)
            <div class="pemisah-halaman"></div>
        @else
            <div style="page-break-before: always;"></div>
        @endif

        <div class="lampiran-atas">
            <table class="lampiran-info">
                <tr><td colspan="3"><b>Lampiran Surat Tugas</b></td></tr>
                <tr><td class="li-lbl">Nomor</td><td class="li-sep">:</td><td>{{ $d['nomor'] }}</td></tr>
                <tr><td class="li-lbl">Tanggal</td><td class="li-sep">:</td><td>{{ $d['tanggal_surat'] }}</td></tr>
            </table>
        </div>

        <div class="judul-daftar">DAFTAR PESERTA YANG DITUGASKAN</div>

        <table class="daftar">
            <thead>
                <tr>
                    <th class="k-no">No</th>
                    <th class="k-nm">Nama/NIP</th>
                    <th class="k-gol">Gol</th>
                    <th class="k-jab">Jabatan</th>
                    <th class="k-tgl">Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($d['peserta'] as $i => $p)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td class="nama">{{ $p['nama'] }}@if ($p['nip'] !== '')<br><span class="nip">NIP. {{ $p['nip'] }}</span>@endif</td>
                        {{-- "Pembina (IV/a)" dipecah dua baris seperti contoh --}}
                        <td>@if ($p['golongan'] !== ''){!! str_replace(' (', '<br>(', e($p['golongan'])) !!}@else<b>-</b>@endif</td>
                        <td>{{ $p['jabatan'] !== '' ? $p['jabatan'] : '-' }}</td>
                        <td>{{ $p['tanggal'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="isi">
            <div class="ttd-wrap lampiran">
                @include('surat-tugas._ttd', ['d' => $d, 'tanpaTanggal' => true])
            </div>
        </div>
    @endif
</body>

</html>