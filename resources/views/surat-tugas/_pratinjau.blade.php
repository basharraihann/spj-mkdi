{{--
Pratinjau live Surat Tugas (kertas A4), meniru resources/views/pdf/surat-tugas.blade.php.
Dipasang di dalam komponen Alpine stForm (lihat _form.blade.php) dan membaca state form langsung (x-text),
jadi berubah seketika saat mengetik: tanpa request ke server, tanpa refresh.
Kertas digambar 595 x 842 pt (A4) lalu di-scale mengikuti lebar kolom.
Satuan pt sama dengan PDF; font Bookman Old Style / Arial dipakai bila TTF-nya ada di public/fonts.
--}}
@php
    $fontFiles = [
        ['Bookman Old Style', 'BOOKOS.TTF', 'normal', 'normal'],
        ['Bookman Old Style', 'BOOKOSB.TTF', 'bold', 'normal'],
        ['Bookman Old Style', 'BOOKOSI.TTF', 'normal', 'italic'],
        ['Bookman Old Style', 'BOOKOSBI.TTF', 'bold', 'italic'],
        ['Arial', 'arial.ttf', 'normal', 'normal'],
        ['Arial', 'arialbd.ttf', 'bold', 'normal'],
    ];
@endphp

<style>
    @foreach ($fontFiles as [$fam, $file, $weight, $style])
        @if (file_exists(public_path('fonts/' . $file)))
            @font-face { font-family: '{{ $fam }}'; src: url('{{ asset('fonts/' . $file) }}') format('truetype'); font-weight: {{ $weight }}; font-style: {{ $style }}; }
        @endif
    @endforeach

    #st-pv .kertas { width: 595pt; min-height: 842pt; box-sizing: border-box; padding: 12pt 25pt 36pt; background: #fff; color: #000;
        font-family: "Bookman Old Style", "DejaVu Serif", Georgia, serif; font-size: 11pt; line-height: 12.9pt;
        box-shadow: 0 1px 2px rgba(0,0,0,.08), 0 10px 30px rgba(0,0,0,.15); overflow: hidden; }
    #st-pv .kertas + .kertas { margin-top: 24px; }
    #st-pv .kertas table { border-collapse: collapse; border-spacing: 0; }
    #st-pv .kertas td, #st-pv .kertas th { padding: 0; vertical-align: top; }
    #st-pv .kertas img { max-width: none; display: block; }
    /* content-box seperti dompdf (Tailwind memakai border-box): lebar kolom sama persis dengan PDF */
    #st-pv .kertas table, #st-pv .kertas td, #st-pv .kertas th, #st-pv .kertas div { box-sizing: content-box; }
    #st-pv .kertas { box-sizing: border-box; }
    #st-pv .kosong { color: #9ca3af; }

    #st-pv table.kop { width: 545pt; }
    #st-pv table.kop td.kop-logo { width: 86.2pt; padding-left: 61.2pt; }
    #st-pv table.kop td.kop-logo img { width: 86.2pt; height: 85.1pt; }
    #st-pv table.kop td.kop-teks { padding: 18pt 21.6pt 0 0; text-align: center; font-family: Arial, "Liberation Sans", "DejaVu Sans", sans-serif; font-size: 12pt; line-height: 15.9pt; }
    #st-pv .garis-kop { height: 0; border-top: 3pt solid #000; margin: 10.1pt 4.8pt 0 18.8pt; }

    #st-pv .isi { padding: 0 48.7pt 0 45.6pt; }
    #st-pv .judul { text-align: center; font-weight: bold; margin-top: 18pt; }
    #st-pv .nomor { text-align: center; margin-top: 6.3pt; padding-left: 13pt; }
    #st-pv .tengah { text-align: center; font-weight: bold; }
    #st-pv table.blok { width: 100%; }
    #st-pv table.blok td.lbl { width: 94.8pt; }
    #st-pv table.blok td.sep { width: 19.8pt; }
    #st-pv .teks { text-align: justify; }
    #st-pv table.nomoran { width: 100%; }
    #st-pv table.nomoran td.no { text-align: right; padding-right: 7.7pt; }
    #st-pv table.nomoran.dasar td.no { width: 18pt; }
    #st-pv table.nomoran.untuk td.no { width: 12.4pt; }
    #st-pv table.identitas td.id-lbl { width: 70.1pt; }
    #st-pv table.identitas td.id-sep { width: 14.2pt; }
    #st-pv .m-menimbang { margin-top: 21.3pt; }
    #st-pv .m-dasar { margin-top: 13pt; }
    #st-pv .m-memberi { margin-top: 16pt; padding-left: 13pt; }

    #st-pv .ttd-wrap { margin-left: 256.7pt; width: 194pt; margin-top: 13.5pt; text-align: left; }
    #st-pv .ttd-wrap .ruang { height: 41.7pt; padding-top: 28pt; }
    #st-pv .ttd-wrap.lampiran { margin-top: 41pt; }
    #st-pv .ttd-wrap.lampiran .ruang { height: 34.7pt; padding-top: 22pt; }

    #st-pv .lampiran-atas { padding-top: 59.2pt; }
    #st-pv table.lampiran-info { margin-left: 357.5pt; line-height: 13.9pt; }
    #st-pv table.lampiran-info td.li-lbl { width: 53.1pt; }
    #st-pv table.lampiran-info td.li-sep { width: 6pt; }
    #st-pv .judul-daftar { text-align: center; font-weight: bold; margin: 27.9pt 0 0; }
    #st-pv table.daftar { width: 521pt; margin: 15.3pt 0 0 12pt; font-size: 10pt; line-height: 11.7pt; }
    #st-pv table.daftar th, #st-pv table.daftar td { border: 0.48pt solid #000; padding: 2.5pt 4pt; vertical-align: middle; text-align: center; }
    #st-pv table.daftar th { font-weight: bold; padding-top: 2pt; padding-bottom: 2pt; }
    #st-pv table.daftar td.nama { text-align: left; }
    #st-pv table.daftar .nip { white-space: nowrap; }
    #st-pv table.daftar .k-no { width: 15.52pt; }
    #st-pv table.daftar .k-nm { width: 181.52pt; }
    #st-pv table.daftar .k-gol { width: 53.52pt; }
    #st-pv table.daftar .k-jab { width: 131.52pt; }
    #st-pv table.daftar .k-tgl { width: 96.52pt; }
</style>

<aside id="st-pv" class="min-w-0 self-start min-[1180px]:sticky min-[1180px]:top-4">
    <div class="mb-3 flex items-center justify-between gap-3 px-1">
        <div>
            <h3 class="text-sm font-semibold text-gray-800">Pratinjau Surat Tugas</h3>
            <p class="flex items-center gap-1.5 text-[11px] text-gray-400">
                <span class="inline-block h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                Update otomatis saat mengisi
                <span x-show="dok.tunggal" x-cloak class="rounded-full bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700">Template 1 orang</span>
                <span x-show="dok.jamak" x-cloak class="rounded-full bg-blue-50 px-2 py-0.5 font-semibold text-blue-700">Template lampiran</span>
            </p>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200/70 bg-gradient-to-b from-gray-100 to-gray-200/70 p-3"
        style="max-height: calc(100vh - 6.5rem); overflow-y: auto; scrollbar-gutter: stable;">
        <div class="relative w-full overflow-hidden" x-ref="stage"
            x-init="
                const pages = $refs.pages;
                const atur = () => {
                    const s = $refs.stage.clientWidth / (595 * 4 / 3);
                    pages.style.transform = 'scale(' + s + ')';
                    $refs.stage.style.height = (pages.offsetHeight * s) + 'px';
                };
                new ResizeObserver(atur).observe($refs.stage);
                new MutationObserver(atur).observe(pages, { childList: true, subtree: true, characterData: true });
                $nextTick(atur);
            ">
            <div x-ref="pages" style="width: 595pt; transform-origin: top left;">

                {{-- ================= HALAMAN SURAT ================= --}}
                <div class="kertas">
                    <table class="kop" style="width:545pt;">
                        <tr>
                            <td class="kop-logo"><img src="{{ asset('images/logo.png') }}" alt=""></td>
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
                        <div class="nomor">NOMOR: <span x-text="dok.nomor" :class="dok.nomor ? '' : 'kosong'"></span><span x-show="!dok.nomor" class="kosong">………………</span></div>

                        <table class="blok m-menimbang">
                            <tr>
                                <td class="lbl">Menimbang</td>
                                <td class="sep">:</td>
                                <td class="teks">
                                    Bahwa dalam rangka kegiatan
                                    <span x-show="dok.kegiatan" x-text="dok.kegiatan"></span><span x-show="!dok.kegiatan" class="kosong">[kegiatan]</span><template x-if="dok.tunggal"><span> pada <span x-text="dok.rentang || '[tanggal]'" :class="dok.rentang ? '' : 'kosong'"></span><span x-show="dok.tempat" x-text="' di ' + dok.tempat"></span></span></template>, dianggap perlu dibuatkan surat tugas untuk melaksanakan tugas tersebut;
                                </td>
                            </tr>
                        </table>

                        <table class="blok m-dasar">
                            <tr>
                                <td class="lbl">Dasar</td>
                                <td class="sep">:</td>
                                <td>
                                    <table class="nomoran dasar">
                                        <template x-for="(b, i) in dok.dasar" :key="i">
                                            <tr><td class="no" x-text="(i + 1) + '.'"></td><td class="teks" x-text="b"></td></tr>
                                        </template>
                                        <tr x-show="dok.dasar.length === 0"><td class="no">1.</td><td class="teks kosong">[dasar surat tugas]</td></tr>
                                    </table>
                                </td>
                            </tr>
                        </table>

                        <div class="tengah m-memberi">MEMBERI TUGAS</div>

                        <table class="blok" :style="'margin-top:' + (dok.tunggal ? '2pt' : '15pt')">
                            <tr>
                                <td class="lbl">Kepada</td>
                                <td class="sep">:</td>
                                <td class="teks">
                                    <template x-if="dok.tunggal">
                                        <table class="identitas">
                                            <tr><td class="id-lbl">Nama</td><td class="id-sep">:</td><td x-text="dok.peserta[0].nama"></td></tr>
                                            <tr><td></td><td></td><td x-text="'NIP. ' + (dok.peserta[0].nip || '-')"></td></tr>
                                            <tr><td class="id-lbl">Golongan</td><td class="id-sep">:</td><td x-text="dok.peserta[0].golongan"></td></tr>
                                            <tr><td class="id-lbl">Jabatan</td><td class="id-sep">:</td><td x-text="dok.peserta[0].jabatan || '-'"></td></tr>
                                        </table>
                                    </template>
                                    <div x-show="dok.jamak" style="text-align:left;">Para Pejabat/Staf yang tercantum pada lampiran Surat<br>Tugas ini.</div>
                                    <span x-show="dok.peserta.length === 0" class="kosong">[pilih peserta]</span>
                                </td>
                            </tr>
                        </table>

                        <table class="blok" :style="'margin-top:' + (dok.tunggal ? '25pt' : '15pt')">
                            <tr>
                                <td class="lbl">Untuk</td>
                                <td class="sep">:</td>
                                <td>
                                    <table class="nomoran untuk">
                                        <tr>
                                            <td class="no">1.</td>
                                            <td class="teks">Melakukan Perjalanan Dinas dalam rangka
                                                <span x-show="dok.kegiatan" x-text="dok.kegiatan"></span><span x-show="!dok.kegiatan" class="kosong">[kegiatan]</span>
                                                pada<span x-show="!dok.tunggal"> tanggal</span>
                                                <span x-text="dok.rentang || '[tanggal]'" :class="dok.rentang ? '' : 'kosong'"></span><span x-show="dok.tempat" x-text="' di ' + dok.tempat"></span>;</td>
                                        </tr>
                                        <tr>
                                            <td class="no">2.</td>
                                            <td class="teks">Selesai melaksanakan tugas agar menyampaikan laporan tertulis sesuai dengan ketentuan yang berlaku;</td>
                                        </tr>
                                        <tr>
                                            <td class="no">3.</td>
                                            <td class="teks">Biaya yang diperlukan untuk kegiatan tersebut dibebankan pada Anggaran Satuan Kerja Kementerian Koordinator Bidang Pangan Tahun <span x-text="dok.tahun"></span>.</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>

                        <div class="ttd-wrap">
                            <span x-text="dok.tempatTtd + ', ' + (dok.tglSurat || '………………')"></span><br>
                            <span style="white-space: pre-line;" x-text="dok.ttdJabatan || '[jabatan penandatangan]'" :class="dok.ttdJabatan ? '' : 'kosong'"></span>
                            <div class="ruang">${ttd_pengirim}</div>
                            <span x-text="dok.ttdNama || '[nama penandatangan]'" :class="dok.ttdNama ? '' : 'kosong'"></span>
                        </div>
                    </div>
                </div>

                {{-- ================= LAMPIRAN (lebih dari 1 peserta) ================= --}}
                <div class="kertas" x-show="dok.jamak" x-cloak>
                    <div class="lampiran-atas">
                        <table class="lampiran-info">
                            <tr><td colspan="3"><b>Lampiran Surat Tugas</b></td></tr>
                            <tr><td class="li-lbl">Nomor</td><td class="li-sep">:</td><td x-text="dok.nomor"></td></tr>
                            <tr><td class="li-lbl">Tanggal</td><td class="li-sep">:</td><td x-text="dok.tglSurat"></td></tr>
                        </table>
                    </div>
                    <div class="judul-daftar">DAFTAR PESERTA YANG DITUGASKAN</div>
                    <table class="daftar">
                        <thead>
                            <tr><th class="k-no">No</th><th class="k-nm">Nama/NIP</th><th class="k-gol">Gol</th><th class="k-jab">Jabatan</th><th class="k-tgl">Tanggal</th></tr>
                        </thead>
                        <tbody>
                            <template x-for="(p, i) in dok.peserta" :key="i">
                                <tr>
                                    <td x-text="i + 1"></td>
                                    <td class="nama"><span x-text="p.nama"></span><template x-if="p.nip"><span><br><span class="nip" x-text="'NIP. ' + p.nip"></span></span></template></td>
                                    <td><b x-show="p.golongan === '-'">-</b><span x-show="p.golongan !== '-'" x-text="p.golongan"></span></td>
                                    <td x-text="p.jabatan || '-'"></td>
                                    <td x-text="p.tanggal"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    <div class="isi">
                        <div class="ttd-wrap lampiran">
                            <span style="white-space: pre-line;" x-text="dok.ttdJabatan || '[jabatan penandatangan]'" :class="dok.ttdJabatan ? '' : 'kosong'"></span>
                            <div class="ruang">${ttd_pengirim}</div>
                            <span x-text="dok.ttdNama || '[nama penandatangan]'" :class="dok.ttdNama ? '' : 'kosong'"></span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</aside>
