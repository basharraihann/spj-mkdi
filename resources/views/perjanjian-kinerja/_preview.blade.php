{{--
Preview live Perjanjian Kinerja (2 halaman A4), meniru resources/views/pdf/perjanjian-kinerja.blade.php.
Dipasang di dalam komponen Alpine pkForm (lihat _form.blade.php), membaca state form langsung.
Kertas digambar 794px (A4 @96dpi) lalu di-scale mengikuti lebar kolom.
Semua gaya ditulis sebagai kelas Tailwind langsung di markup (tanpa blok <style>).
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
                new ResizeObserver(atur).observe(pages);
                $nextTick(atur);
            ">
            <div class="w-[794px] origin-top-left" x-ref="pages">

                {{-- ================= HALAMAN 1 ================= --}}
                <div class="w-[794px] min-h-[1123px] bg-white px-[60px] py-[40px] font-[Arial,sans-serif] text-[13.5px] leading-[1.45] text-black shadow-[0_2px_10px_rgba(0,0,0,.12)] [&_b]:font-bold">
                    <table class="mb-[22px] w-full border-b-4 border-double border-black [&_td]:pb-2 [&_td]:align-middle">
                        <tr>
                            <td class="w-[131px] pl-[30px]"><img src="{{ asset('images/logo.png') }}" alt="" class="h-auto w-[105px]"></td>
                            <td>
                                <div class="text-center text-base font-bold leading-[1.3]">KEMENTERIAN KOORDINATOR BIDANG PANGAN<br>REPUBLIK INDONESIA</div>
                                <div class="text-center text-[13.5px] leading-[1.45]">Graha Mandiri, Jl. Imam Bonjol No. 61, Jakarta Pusat 10310<br>Email:
                                    kemenkopangan@kemenkopangan.go.id</div>
                            </td>
                        </tr>
                    </table>

                    <div class="mb-[18px] text-center text-sm font-bold leading-[1.4]">
                        PERJANJIAN KINERJA TAHUN <span x-text="tahun"></span><br>
                        <span x-text="upper(judul) || '…'"></span>
                    </div>

                    <p class="mb-[14px] text-justify">Dalam rangka mewujudkan manajemen pemerintahan yang efektif, transparan dan
                        akuntabel serta berorientasi pada hasil, kami yang bertanda tangan di bawah ini :</p>

                    <table class="mb-[2px] [&_td]:p-0 [&_td]:pb-px [&_td]:align-top">
                        <tr>
                            <td class="w-[32px] !pl-[6px]">1</td>
                            <td class="w-[62px]">Nama</td>
                            <td class="w-[18px]">:</td>
                            <td x-text="p1.nama || '…'"></td>
                        </tr>
                        <tr>
                            <td></td>
                            <td class="w-[62px]">Jabatan</td>
                            <td class="w-[18px]">:</td>
                            <td x-text="p1.jabatan || '…'"></td>
                        </tr>
                    </table>
                    <div class="mb-4">Selanjutnya disebut <b>PIHAK PERTAMA</b></div>

                    <table class="mb-[2px] [&_td]:p-0 [&_td]:pb-px [&_td]:align-top">
                        <tr>
                            <td class="w-[32px] !pl-[6px]">2</td>
                            <td class="w-[62px]">Nama</td>
                            <td class="w-[18px]">:</td>
                            <td x-text="p2.nama || '…'"></td>
                        </tr>
                        <tr>
                            <td></td>
                            <td class="w-[62px]">Jabatan</td>
                            <td class="w-[18px]">:</td>
                            <td x-text="p2.jabatan || '…'"></td>
                        </tr>
                    </table>
                    <div class="mb-4">Selaku atasan <b>PIHAK PERTAMA</b>, selanjutnya disebut <b>PIHAK KEDUA</b>
                    </div>

                    <p class="mb-[14px] text-justify"><b>PIHAK PERTAMA</b> berjanji akan mewujudkan target kinerja yang seharusnya
                        sesuai lampiran perjanjian ini, dalam rangka mencapai target kinerja jangka menengah seperti
                        yang telah ditetapkan dalam dokumen perencanaan. Keberhasilan dan kegagalan pencapaian target
                        kinerja tersebut menjadi tanggung jawab kami.</p>

                    <p class="mb-[40px] text-justify"><b>PIHAK KEDUA</b> akan melakukan supervisi yang
                        diperlukan serta akan melakukan evaluasi terhadap capaian kinerja dari perjanjian ini dan
                        mengambil tindakan yang diperlukan dalam rangka pemberian penghargaan dan sanksi.</p>

                    <table class="w-full [&_td]:w-1/2 [&_td]:px-2 [&_td]:py-0 [&_td]:text-center [&_td]:align-top">
                        <tr>
                            <td></td>
                            <td><span x-text="tempat"></span>,<span :class="tanggalKosong() ? 'inline-block w-[60px]' : 'inline-block w-[4px]'"></span><span
                                    x-text="tanggal"></span></td>
                        </tr>
                        <tr>
                            <td class="!pt-[34px] font-bold">PIHAK KEDUA,</td>
                            <td class="!pt-[34px] font-bold">PIHAK PERTAMA,</td>
                        </tr>
                        <tr>
                            <td class="h-[78px]"></td>
                            <td class="h-[78px]"></td>
                        </tr>
                        <tr>
                            <td class="font-bold" x-text="p2.nama"></td>
                            <td class="font-bold" x-text="p1.nama"></td>
                        </tr>
                    </table>
                </div>

                {{-- ================= HALAMAN 2: LAMPIRAN ================= --}}
                <div class="mt-[18px] w-[794px] min-h-[1123px] bg-white px-[60px] py-[40px] font-[Arial,sans-serif] text-[13.5px] leading-[1.45] text-black shadow-[0_2px_10px_rgba(0,0,0,.12)] [&_b]:font-bold">
                    <div class="mb-[26px] ml-[54%] w-[46%] font-bold leading-[1.35]">
                        LAMPIRAN<br>
                        PERJANJIAN KINERJA TAHUN <span x-text="tahun"></span><br>
                        <span x-text="upper(judul)"></span>
                    </div>

                    <div class="mb-[14px] text-center text-sm font-bold leading-[1.4]">
                        TARGET KINERJA TAHUN <span x-text="tahun"></span><br>
                        <span x-text="upper(judul) || '…'"></span>
                    </div>

                    <table class="mb-4 w-full text-[12.5px] [&_td]:border [&_td]:border-black [&_td]:px-[6px] [&_td]:py-[5px] [&_td]:align-top [&_th]:border [&_th]:border-black [&_th]:bg-[#c6dbf1] [&_th]:px-[6px] [&_th]:py-[5px] [&_th]:text-center [&_th]:align-middle [&_th]:font-bold">
                        <thead>
                            <tr>
                                <th colspan="2" class="w-[46%]">SASARAN PROGRAM</th>
                                <th colspan="2">INDIKATOR KINERJA</th>
                                <th class="w-[15%]">TARGET<br>TAHUNAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="r in barisTarget" :key="r.key">
                                <tr>
                                    <template x-if="r.awal">
                                        <td :rowspan="r.n" class="w-[9%]" x-text="r.s.kode"></td>
                                    </template>
                                    <template x-if="r.awal">
                                        <td :rowspan="r.n" x-text="r.s.uraian"></td>
                                    </template>
                                    <td class="w-[4%] text-center" x-text="r.no"></td>
                                    <td x-text="r.ind.uraian"></td>
                                    <td class="text-center" x-text="r.ind.target"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>

                    <table class="mb-4 w-full text-[12.5px] [&_td]:border [&_td]:border-black [&_td]:px-[6px] [&_td]:py-[5px] [&_td]:align-top [&_th]:border [&_th]:border-black [&_th]:bg-[#c6dbf1] [&_th]:px-[6px] [&_th]:py-[5px] [&_th]:text-center [&_th]:align-middle [&_th]:font-bold" x-show="kegiatan.length">
                        <thead>
                            <tr>
                                <th class="w-[9%]">NO</th>
                                <th>KEGIATAN</th>
                                <th class="w-[26%]">ANGGARAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(g, gi) in kegiatan" :key="g._k">
                                <tr>
                                    <td class="text-center" x-text="gi + 1"></td>
                                    <td x-text="g.uraian"></td>
                                    <td class="whitespace-nowrap text-right" x-text="rupiah(angka(g.anggaran))"></td>
                                </tr>
                            </template>
                            <tr>
                                <td colspan="2" class="text-center font-bold">JUMLAH ANGGARAN</td>
                                <td class="whitespace-nowrap text-right font-bold" x-text="rupiah(totalAnggaran())"></td>
                            </tr>
                        </tbody>
                    </table>

                    <table class="mt-[10px] w-full [&_td]:w-1/2 [&_td]:px-2 [&_td]:py-0 [&_td]:text-center [&_td]:align-top">
                        <tr>
                            <td></td>
                            <td><span x-text="tempat"></span>,<span :class="tanggalKosong() ? 'inline-block w-[60px]' : 'inline-block w-[4px]'"></span><span
                                    x-text="tanggal"></span></td>
                        </tr>
                        <tr>
                            <td class="!pt-[20px]" x-text="p2.jabatan"></td>
                            <td class="!pt-[20px]" x-text="p1.jabatan"></td>
                        </tr>
                        <tr>
                            <td class="h-[78px]"></td>
                            <td class="h-[78px]"></td>
                        </tr>
                        <tr>
                            <td class="font-bold" x-text="p2.nama"></td>
                            <td class="font-bold" x-text="p1.nama"></td>
                        </tr>
                    </table>
                </div>

            </div>
        </div>
    </div>
</aside>
