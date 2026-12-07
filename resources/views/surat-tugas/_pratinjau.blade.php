{{--
Pratinjau live Surat Tugas (kertas A4), meniru resources/views/pdf/surat-tugas.blade.php.
Dipasang di dalam komponen Alpine stForm (lihat _form.blade.php) dan membaca state form langsung (x-text),
jadi berubah seketika saat mengetik: tanpa request ke server, tanpa refresh.
Kertas digambar 595 x 842 pt (A4) lalu di-scale mengikuti lebar kolom.
Semua gaya ditulis sebagai kelas Tailwind (satuan pt sama dengan PDF), tanpa blok <style>.
Font Bookman Old Style / Arial dimuat lewat FontFace API bila TTF-nya ada di public/fonts.
1 peserta  -> template perorangan; >1 peserta -> surat + halaman lampiran daftar peserta.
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
    $fontAda = collect($fontFiles)
        ->filter(fn($f) => file_exists(public_path('fonts/' . $f[1])))
        ->map(fn($f) => ['f' => $f[0], 'u' => asset('fonts/' . $f[1]), 'w' => $f[2], 's' => $f[3]])
        ->values();

    // Kertas A4. Reset tabel meniru dompdf: tanpa padding, rata atas, content-box (lebar kolom = PDF).
    $kertas = "w-[595pt] min-h-[842pt] box-border overflow-hidden bg-white pt-[12pt] px-[25pt] pb-[36pt] text-black
        font-['Bookman_Old_Style','DejaVu_Serif',Georgia,serif] text-[11pt] leading-[12.9pt]
        shadow-[0_1px_2px_rgba(0,0,0,.08),0_10px_30px_rgba(0,0,0,.15)]
        [&_table]:border-collapse [&_table]:border-spacing-0 [&_table]:box-content
        [&_td]:p-0 [&_td]:align-top [&_td]:box-content [&_th]:p-0 [&_th]:align-top [&_th]:box-content
        [&_div]:box-content [&_img]:block [&_img]:max-w-none";
    $isi = 'pl-[45.6pt] pr-[48.7pt]';
    $blok = 'w-full';
    $lbl = 'w-[94.8pt]';
    $sep = 'w-[19.8pt]';
    $teks = 'text-justify';
    $no = '!pr-[7.7pt] text-right';
    $ttd = 'ml-[256.7pt] w-[194pt] text-left';
    $kosong = 'text-gray-400';
    $badge = 'rounded-full px-2 py-0.5 font-semibold';
@endphp

<aside id="st-pv" class="min-w-0 self-start min-[1180px]:sticky min-[1180px]:top-4"
    x-init="@js($fontAda).forEach((f) => { try { const ff = new FontFace(f.f, 'url(' + f.u + ')', { weight: f.w, style: f.s }); document.fonts.add(ff); ff.load().catch(() => {}); } catch (e) {} })">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2 px-1">
        <div>
            <h3 class="text-sm font-semibold text-gray-800">Pratinjau Surat Tugas</h3>
            <p class="flex flex-wrap items-center gap-1.5 text-[11px] text-gray-400">
                <span class="inline-block h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-400"></span>
                Update otomatis saat mengisi
                <span x-show="dok.tunggal" x-cloak class="{{ $badge }} bg-emerald-50 text-emerald-700">Template 1 pegawai</span>
                <span x-show="dok.jamak" x-cloak class="{{ $badge }} bg-blue-50 text-blue-700"
                    x-text="'Template ' + dok.peserta.length + ' pegawai + lampiran'"></span>
            </p>
        </div>
        <div class="flex gap-1.5" x-show="dok.jamak" x-cloak>
            <button type="button" @click="lihatHalaman('surat')"
                class="rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-gray-600 hover:bg-gray-50">Hal. 1 · Surat</button>
            <button type="button" @click="lihatHalaman('lampiran')"
                class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 hover:bg-blue-100">Hal. 2 · Lampiran</button>
        </div>
    </div>

    <div x-ref="pvBox" class="max-h-[calc(100vh-6.5rem)] overflow-y-auto rounded-2xl border border-gray-200/70 bg-gradient-to-b from-gray-100 to-gray-200/70 p-3 [scrollbar-gutter:stable]">
        <div class="relative w-full overflow-hidden" x-ref="stage"
            x-init="
                const pages = $refs.pages;
                const atur = () => {
                    const s = $refs.stage.clientWidth / (595 * 4 / 3);
                    pages.style.transform = 'scale(' + s + ')';
                    $refs.stage.style.height = (pages.offsetHeight * s) + 'px';
                };
                // Pantau ukuran kolom DAN tinggi halaman: halaman lampiran muncul/hilang lewat x-show
                // (perubahan atribut style), jadi tinggi stage wajib ikut dihitung ulang.
                new ResizeObserver(atur).observe($refs.stage);
                new ResizeObserver(atur).observe(pages);
                $nextTick(atur);
            ">
            <div x-ref="pages" class="w-[595pt] origin-top-left">

                {{-- ================= HALAMAN SURAT ================= --}}
                <div class="{{ $kertas }}" x-ref="halSurat">
                    <table class="w-[545pt]">
                        <tr>
                            <td class="w-[86.2pt] !pl-[61.2pt]"><img src="{{ asset('images/logo.png') }}" alt="" class="h-[85.1pt] w-[86.2pt]"></td>
                            <td class="!pr-[21.6pt] !pt-[18pt] text-center font-['Arial','Liberation_Sans','DejaVu_Sans',sans-serif] text-[12pt] leading-[15.9pt]">
                                <b>KEMENTERIAN KOORDINATOR BIDANG PANGAN</b><br>
                                <b>REPUBLIK INDONESIA</b><br>
                                Graha Mandiri, Jl. Imam Bonjol No. 61, Jakarta Pusat 10310<br>
                                Email:&nbsp; kemenkopangan@kemenkopangan.go.id
                            </td>
                        </tr>
                    </table>
                    <div class="ml-[18.8pt] mr-[4.8pt] mt-[10.1pt] h-0 border-t-[3pt] border-black"></div>

                    <div class="{{ $isi }}">
                        <div class="mt-[18pt] text-center font-bold">SURAT TUGAS</div>
                        <div class="mt-[6.3pt] pl-[13pt] text-center">NOMOR: <span x-text="dok.nomor"></span><span x-show="!dok.nomor" class="{{ $kosong }}">………………</span></div>

                        <table class="{{ $blok }} mt-[21.3pt]">
                            <tr>
                                <td class="{{ $lbl }}">Menimbang</td>
                                <td class="{{ $sep }}">:</td>
                                <td class="{{ $teks }}">
                                    Bahwa dalam rangka kegiatan
                                    <span x-show="dok.kegiatan" x-text="dok.kegiatan"></span><span x-show="!dok.kegiatan" class="{{ $kosong }}">[kegiatan]</span><template x-if="dok.tunggal"><span> pada <span x-text="dok.rentang || '[tanggal]'" :class="dok.rentang ? '' : '{{ $kosong }}'"></span><span x-show="dok.tempat" x-text="' di ' + dok.tempat"></span></span></template>, dianggap perlu dibuatkan surat tugas untuk melaksanakan tugas tersebut;
                                </td>
                            </tr>
                        </table>

                        <table class="{{ $blok }} mt-[13pt]">
                            <tr>
                                <td class="{{ $lbl }}">Dasar</td>
                                <td class="{{ $sep }}">:</td>
                                <td>
                                    <table class="w-full">
                                        <template x-for="(b, i) in dok.dasar" :key="i">
                                            <tr><td class="w-[18pt] {{ $no }}" x-text="(i + 1) + '.'"></td><td class="{{ $teks }}" x-text="b"></td></tr>
                                        </template>
                                        <tr x-show="dok.dasar.length === 0"><td class="w-[18pt] {{ $no }}">1.</td><td class="{{ $teks }} {{ $kosong }}">[dasar surat tugas]</td></tr>
                                    </table>
                                </td>
                            </tr>
                        </table>

                        <div class="mt-[16pt] pl-[13pt] text-center font-bold">MEMBERI TUGAS</div>

                        <table class="{{ $blok }}" :class="dok.tunggal ? 'mt-[2pt]' : 'mt-[15pt]'">
                            <tr>
                                <td class="{{ $lbl }}">Kepada</td>
                                <td class="{{ $sep }}">:</td>
                                <td class="{{ $teks }}">
                                    {{-- Template 1 pegawai: identitas langsung di badan surat --}}
                                    <template x-if="dok.tunggal">
                                        <table>
                                            <tr><td class="w-[70.1pt]">Nama</td><td class="w-[14.2pt]">:</td><td x-text="dok.peserta[0].nama"></td></tr>
                                            <tr><td></td><td></td><td x-text="'NIP. ' + (dok.peserta[0].nip || '-')"></td></tr>
                                            <tr><td class="w-[70.1pt]">Golongan</td><td class="w-[14.2pt]">:</td><td x-text="dok.peserta[0].golongan || '-'"></td></tr>
                                            <tr><td class="w-[70.1pt]">Jabatan</td><td class="w-[14.2pt]">:</td><td x-text="dok.peserta[0].jabatan || '-'"></td></tr>
                                        </table>
                                    </template>
                                    {{-- Template lebih dari 1 pegawai: merujuk ke lampiran --}}
                                    <div x-show="dok.jamak" class="text-left">Para Pejabat/Staf yang tercantum pada lampiran Surat<br>Tugas ini.</div>
                                    <span x-show="dok.peserta.length === 0" class="{{ $kosong }}">[pilih pegawai]</span>
                                </td>
                            </tr>
                        </table>

                        <table class="{{ $blok }}" :class="dok.tunggal ? 'mt-[25pt]' : 'mt-[15pt]'">
                            <tr>
                                <td class="{{ $lbl }}">Untuk</td>
                                <td class="{{ $sep }}">:</td>
                                <td>
                                    <table class="w-full">
                                        <tr>
                                            <td class="w-[12.4pt] {{ $no }}">1.</td>
                                            <td class="{{ $teks }}">Melakukan Perjalanan Dinas dalam rangka
                                                <span x-show="dok.kegiatan" x-text="dok.kegiatan"></span><span x-show="!dok.kegiatan" class="{{ $kosong }}">[kegiatan]</span>
                                                pada<span x-show="!dok.tunggal"> tanggal</span>
                                                <span x-text="dok.rentang || '[tanggal]'" :class="dok.rentang ? '' : '{{ $kosong }}'"></span><span x-show="dok.tempat" x-text="' di ' + dok.tempat"></span>;</td>
                                        </tr>
                                        <tr>
                                            <td class="w-[12.4pt] {{ $no }}">2.</td>
                                            <td class="{{ $teks }}">Selesai melaksanakan tugas agar menyampaikan laporan tertulis sesuai dengan ketentuan yang berlaku;</td>
                                        </tr>
                                        <tr>
                                            <td class="w-[12.4pt] {{ $no }}">3.</td>
                                            <td class="{{ $teks }}">Biaya yang diperlukan untuk kegiatan tersebut dibebankan pada Anggaran Satuan Kerja Kementerian Koordinator Bidang Pangan Tahun <span x-text="dok.tahun"></span>.</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>

                        <div class="{{ $ttd }} mt-[13.5pt]">
                            <span x-text="dok.tempatTtd + ', ' + (dok.tglSurat || '………………')"></span><br>
                            <span class="whitespace-pre-line" x-text="dok.ttdJabatan || '[jabatan penandatangan]'" :class="dok.ttdJabatan ? '' : '{{ $kosong }}'"></span>
                            <div class="h-[41.7pt] pt-[28pt]">${ttd_pengirim}</div>
                            <span x-text="dok.ttdNama || '[nama penandatangan]'" :class="dok.ttdNama ? '' : '{{ $kosong }}'"></span>
                        </div>
                    </div>
                </div>

                {{-- ================= LAMPIRAN (lebih dari 1 pegawai) ================= --}}
                <div class="{{ $kertas }} mt-6" x-ref="halLampiran" x-show="dok.jamak" x-cloak>
                    <div class="pt-[59.2pt]">
                        <table class="ml-[357.5pt] leading-[13.9pt]">
                            <tr><td colspan="3"><b>Lampiran Surat Tugas</b></td></tr>
                            <tr><td class="w-[53.1pt]">Nomor</td><td class="w-[6pt]">:</td><td x-text="dok.nomor"></td></tr>
                            <tr><td class="w-[53.1pt]">Tanggal</td><td class="w-[6pt]">:</td><td x-text="dok.tglSurat"></td></tr>
                        </table>
                    </div>
                    <div class="mt-[27.9pt] text-center font-bold">DAFTAR PESERTA YANG DITUGASKAN</div>
                    <table class="ml-[12pt] mt-[15.3pt] w-[521pt] text-[10pt] leading-[11.7pt]
                        [&_td]:!border-[0.48pt] [&_td]:!border-solid [&_td]:!border-black [&_td]:!px-[4pt] [&_td]:!py-[2.5pt] [&_td]:!align-middle [&_td]:text-center
                        [&_th]:!border-[0.48pt] [&_th]:!border-solid [&_th]:!border-black [&_th]:!px-[4pt] [&_th]:!py-[2pt] [&_th]:!align-middle [&_th]:text-center [&_th]:font-bold">
                        <thead>
                            <tr><th class="w-[15.52pt]">No</th><th class="w-[181.52pt]">Nama/NIP</th><th class="w-[53.52pt]">Gol</th><th class="w-[131.52pt]">Jabatan</th><th class="w-[96.52pt]">Tanggal</th></tr>
                        </thead>
                        <tbody>
                            <template x-for="(p, i) in dok.peserta" :key="i">
                                <tr>
                                    <td x-text="i + 1"></td>
                                    <td class="!text-left"><span x-text="p.nama"></span><template x-if="p.nip"><span><br><span class="whitespace-nowrap" x-text="'NIP. ' + p.nip"></span></span></template></td>
                                    <td><b x-show="p.golongan === '-'">-</b><span x-show="p.golongan !== '-'" x-text="p.golongan"></span></td>
                                    <td x-text="p.jabatan || '-'"></td>
                                    <td x-text="p.tanggal"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    <div class="{{ $isi }}">
                        <div class="{{ $ttd }} mt-[41pt]">
                            <span class="whitespace-pre-line" x-text="dok.ttdJabatan || '[jabatan penandatangan]'" :class="dok.ttdJabatan ? '' : '{{ $kosong }}'"></span>
                            <div class="h-[34.7pt] pt-[22pt]">${ttd_pengirim}</div>
                            <span x-text="dok.ttdNama || '[nama penandatangan]'" :class="dok.ttdNama ? '' : '{{ $kosong }}'"></span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</aside>
