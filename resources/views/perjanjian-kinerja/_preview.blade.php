@once
<style>
        /* Kertas A4 @96dpi, margin sama dengan PDF (40px 60px) */
        .pk-paper {
            background: #fff;
            width: 794px;
            min-height: 1123px;
            padding: 40px 60px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .12);
            font-family: Arial, sans-serif;
            font-size: 13.5px;
            line-height: 1.45;
            color: #000;
        }

        .pk-paper+.pk-paper {
            margin-top: 18px;
        }

        .pk-paper b,
        .pk-paper .b {
            font-weight: bold;
        }

        .pp-kop {
            width: 100%;
            border-bottom: 4px double #000;
            margin-bottom: 22px;
            border-collapse: collapse;
        }

        .pp-kop td {
            vertical-align: middle;
            padding-bottom: 8px;
        }

        .pp-logo {
            width: 131px;
            padding-left: 30px;
        }

        .pp-logo img {
            width: 105px;
            height: auto;
        }

        .pp-org {
            text-align: center;
            font-weight: bold;
            font-size: 16px;
            line-height: 1.3;
        }

        .pp-alamat {
            text-align: center;
            font-size: 13.5px;
            line-height: 1.45;
        }

        .pp-judul {
            text-align: center;
            font-weight: bold;
            font-size: 14px;
            line-height: 1.4;
            margin-bottom: 18px;
        }

        .pp-par {
            text-align: justify;
            margin: 0 0 14px;
        }

        .pp-pihak {
            border-collapse: collapse;
            margin-bottom: 2px;
        }

        .pp-pihak td {
            vertical-align: top;
            padding: 0 0 1px;
        }

        .pp-pihak td.no {
            width: 32px;
            padding-left: 6px;
        }

        .pp-pihak td.lb {
            width: 62px;
        }

        .pp-pihak td.cl {
            width: 18px;
        }

        .pp-sebut {
            margin-bottom: 16px;
        }

        .pp-ttd {
            width: 100%;
            border-collapse: collapse;
        }

        .pp-ttd td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 8px;
        }

        .pp-ttd td.ruang {
            height: 78px;
        }

        .pp-gap {
            display: inline-block;
            width: 60px;
        }

        .pp-sp {
            display: inline-block;
            width: 4px;
        }

        .pp-lamp-kepala {
            width: 46%;
            margin-left: 54%;
            font-weight: bold;
            line-height: 1.35;
            margin-bottom: 26px;
        }

        .pp-tabel {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
            margin-bottom: 16px;
        }

        .pp-tabel th,
        .pp-tabel td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: top;
        }

        .pp-tabel th {
            background: #c6dbf1;
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
        }

        .pp-tabel .c {
            text-align: center;
        }

        .pp-tabel .r {
            text-align: right;
            white-space: nowrap;
        }
</style>
@endonce
{{--
Preview live Perjanjian Kinerja (2 halaman A4), meniru resources/views/pdf/perjanjian-kinerja.blade.php.
Dipasang di dalam komponen Alpine pkForm (lihat _form.blade.php), membaca state form langsung.
Kertas digambar 794px (A4 @96dpi) lalu di-scale mengikuti lebar kolom.
--}}
<aside class="min-w-0 min-[1180px]:sticky min-[1180px]:top-4">
    <div class="mx-1 mb-3 flex items-center justify-between [&_h3]:text-sm [&_h3]:font-semibold [&_h3]:text-gray-800 [&_p]:flex [&_p]:items-center [&_p]:gap-1.5 [&_p]:text-[11px] [&_p]:text-gray-400">
        <div>
            <h3>Preview Perjanjian Kinerja</h3>
            <p><span class="inline-block h-1.5 w-1.5 rounded-full bg-emerald-400"></span> Update otomatis saat mengisi</p>
        </div>
    </div>

    <div class="max-h-[calc(100vh-6.5rem)] overflow-y-auto rounded-2xl border border-gray-200 bg-gradient-to-b from-gray-100 to-gray-200 p-3 [scrollbar-gutter:stable]">
        <div class="relative w-full overflow-hidden" x-ref="stage"
            x-init="
                const pages = $refs.pages;
                const atur = () => {
                    const s = $refs.stage.clientWidth / 794;
                    pages.style.transform = 'scale(' + s + ')';
                    $refs.stage.style.height = (pages.offsetHeight * s) + 'px';
                };
                new ResizeObserver(atur).observe($refs.stage);
                new MutationObserver(atur).observe(pages, { childList: true, subtree: true, characterData: true });
                $nextTick(atur);
            ">
            <div class="w-[794px] origin-top-left" x-ref="pages">

                {{-- ================= HALAMAN 1 ================= --}}
                <div class="pk-paper">
                    <table class="pp-kop">
                        <tr>
                            <td class="pp-logo"><img src="{{ asset('images/logo.png') }}" alt=""></td>
                            <td>
                                <div class="pp-org">KEMENTERIAN KOORDINATOR BIDANG PANGAN<br>REPUBLIK INDONESIA</div>
                                <div class="pp-alamat">Graha Mandiri, Jl. Imam Bonjol No. 61, Jakarta Pusat 10310<br>Email:
                                    kemenkopangan@kemenkopangan.go.id</div>
                            </td>
                        </tr>
                    </table>

                    <div class="pp-judul">
                        PERJANJIAN KINERJA TAHUN <span x-text="tahun"></span><br>
                        <span x-text="upper(judul) || '…'"></span>
                    </div>

                    <p class="pp-par">Dalam rangka mewujudkan manajemen pemerintahan yang efektif, transparan dan
                        akuntabel serta berorientasi pada hasil, kami yang bertanda tangan di bawah ini :</p>

                    <table class="pp-pihak">
                        <tr>
                            <td class="no">1</td>
                            <td class="lb">Nama</td>
                            <td class="cl">:</td>
                            <td x-text="p1.nama || '…'"></td>
                        </tr>
                        <tr>
                            <td></td>
                            <td class="lb">Jabatan</td>
                            <td class="cl">:</td>
                            <td x-text="p1.jabatan || '…'"></td>
                        </tr>
                    </table>
                    <div class="pp-sebut">Selanjutnya disebut <b>PIHAK PERTAMA</b></div>

                    <table class="pp-pihak">
                        <tr>
                            <td class="no">2</td>
                            <td class="lb">Nama</td>
                            <td class="cl">:</td>
                            <td x-text="p2.nama || '…'"></td>
                        </tr>
                        <tr>
                            <td></td>
                            <td class="lb">Jabatan</td>
                            <td class="cl">:</td>
                            <td x-text="p2.jabatan || '…'"></td>
                        </tr>
                    </table>
                    <div class="pp-sebut">Selaku atasan <b>PIHAK PERTAMA</b>, selanjutnya disebut <b>PIHAK KEDUA</b>
                    </div>

                    <p class="pp-par"><b>PIHAK PERTAMA</b> berjanji akan mewujudkan target kinerja yang seharusnya
                        sesuai lampiran perjanjian ini, dalam rangka mencapai target kinerja jangka menengah seperti
                        yang telah ditetapkan dalam dokumen perencanaan. Keberhasilan dan kegagalan pencapaian target
                        kinerja tersebut menjadi tanggung jawab kami.</p>

                    <p class="pp-par" style="margin-bottom:40px;"><b>PIHAK KEDUA</b> akan melakukan supervisi yang
                        diperlukan serta akan melakukan evaluasi terhadap capaian kinerja dari perjanjian ini dan
                        mengambil tindakan yang diperlukan dalam rangka pemberian penghargaan dan sanksi.</p>

                    <table class="pp-ttd">
                        <tr>
                            <td></td>
                            <td><span x-text="tempat"></span>,<span :class="tanggalKosong() ? 'pp-gap' : 'pp-sp'"></span><span
                                    x-text="tanggal"></span></td>
                        </tr>
                        <tr>
                            <td class="b" style="padding-top:34px;">PIHAK KEDUA,</td>
                            <td class="b" style="padding-top:34px;">PIHAK PERTAMA,</td>
                        </tr>
                        <tr>
                            <td class="ruang"></td>
                            <td class="ruang"></td>
                        </tr>
                        <tr>
                            <td class="b" x-text="p2.nama"></td>
                            <td class="b" x-text="p1.nama"></td>
                        </tr>
                    </table>
                </div>

                {{-- ================= HALAMAN 2: LAMPIRAN ================= --}}
                <div class="pk-paper">
                    <div class="pp-lamp-kepala">
                        LAMPIRAN<br>
                        PERJANJIAN KINERJA TAHUN <span x-text="tahun"></span><br>
                        <span x-text="upper(judul)"></span>
                    </div>

                    <div class="pp-judul" style="margin-bottom:14px;">
                        TARGET KINERJA TAHUN <span x-text="tahun"></span><br>
                        <span x-text="upper(judul) || '…'"></span>
                    </div>

                    <table class="pp-tabel">
                        <thead>
                            <tr>
                                <th colspan="2" style="width:46%;">SASARAN PROGRAM</th>
                                <th colspan="2">INDIKATOR KINERJA</th>
                                <th style="width:15%;">TARGET<br>TAHUNAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="r in barisTarget" :key="r.key">
                                <tr>
                                    <template x-if="r.awal">
                                        <td :rowspan="r.n" style="width:9%;" x-text="r.s.kode"></td>
                                    </template>
                                    <template x-if="r.awal">
                                        <td :rowspan="r.n" x-text="r.s.uraian"></td>
                                    </template>
                                    <td class="c" style="width:4%;" x-text="r.no"></td>
                                    <td x-text="r.ind.uraian"></td>
                                    <td class="c" x-text="r.ind.target"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <table class="pp-tabel" x-show="kegiatan.length">
                        <thead>
                            <tr>
                                <th style="width:9%;">NO</th>
                                <th>KEGIATAN</th>
                                <th style="width:26%;">ANGGARAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(g, gi) in kegiatan" :key="g._k">
                                <tr>
                                    <td class="c" x-text="gi + 1"></td>
                                    <td x-text="g.uraian"></td>
                                    <td class="r" x-text="rupiah(angka(g.anggaran))"></td>
                                </tr>
                            </template>
                            <tr>
                                <td colspan="2" class="c b">JUMLAH ANGGARAN</td>
                                <td class="r b" x-text="rupiah(totalAnggaran())"></td>
                            </tr>
                        </tbody>
                    </table>

                    <table class="pp-ttd" style="margin-top:10px;">
                        <tr>
                            <td></td>
                            <td><span x-text="tempat"></span>,<span :class="tanggalKosong() ? 'pp-gap' : 'pp-sp'"></span><span
                                    x-text="tanggal"></span></td>
                        </tr>
                        <tr>
                            <td style="padding-top:20px;" x-text="p2.jabatan"></td>
                            <td style="padding-top:20px;" x-text="p1.jabatan"></td>
                        </tr>
                        <tr>
                            <td class="ruang"></td>
                            <td class="ruang"></td>
                        </tr>
                        <tr>
                            <td class="b" x-text="p2.nama"></td>
                            <td class="b" x-text="p1.nama"></td>
                        </tr>
                    </table>
                </div>

            </div>
        </div>
    </div>
</aside>
