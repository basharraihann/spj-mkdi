{{--
Preview live Perjanjian Kinerja (2 halaman A4), meniru resources/views/pdf/perjanjian-kinerja.blade.php.
Dipasang di dalam komponen Alpine pkForm (lihat _form.blade.php), membaca state form langsung.
Kertas digambar 794px (A4 @96dpi) lalu di-scale mengikuti lebar kolom.
--}}
<aside class="pk-preview-col">
    <div class="pk-preview-head">
        <div>
            <h3>Preview Perjanjian Kinerja</h3>
            <p><span class="pk-dot"></span> Update otomatis saat mengisi</p>
        </div>
    </div>

    <div class="pk-preview-box">
        <div class="pk-stage" x-ref="stage"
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
            <div class="pk-pages" x-ref="pages">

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
