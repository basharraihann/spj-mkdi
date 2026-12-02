<?php

namespace Database\Seeders;

use App\Models\Iku;
use App\Models\KegiatanAnggaran;
use App\Models\SasaranKegiatan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master IKU / Target Kinerja 2026 seluruh unit kerja Kemenko Pangan.
 * Sumber: Target_Kinerja_2026_Kemenko_Pangan_Gabungan_Per_Unit_dgn_Kegiatan.xlsx
 * Berisi Sasaran + IKU, serta Kegiatan + Anggaran (tabel kegiatan_anggaran) tiap unit.
 * Unit dicari lewat units.kode (tidak membuat unit baru).
 * Jalankan: php artisan db:seed --class=IkuTahun2026Seeder  (aman diulang)
 */
class IkuTahun2026Seeder extends Seeder
{
    private const TAHUN = 2026;

    public function run(): void
    {
        $unitIds = DB::table('units')->pluck('id', 'kode');
        $hilang = [];
        $nSasaran = 0;
        $nIku = 0;

        foreach ($this->data() as [$kodeUnit, , $sasaran]) {
            $unitId = $unitIds[$kodeUnit] ?? null;
            if (!$unitId) {
                $hilang[] = $kodeUnit;
                continue;
            }

            foreach ($sasaran as $i => [$skKode, $skNama, $ikus]) {
                $sk = SasaranKegiatan::updateOrCreate(
                    ['tahun' => self::TAHUN, 'unit_id' => $unitId, 'kode' => $skKode],
                    ['nama' => $skNama, 'urutan' => $i + 1, 'aktif' => true]
                );
                $nSasaran++;

                foreach ($ikus as [$nomor, $ikuNama, $target]) {
                    Iku::updateOrCreate(
                        ['sasaran_id' => $sk->id, 'nomor' => $nomor],
                        ['tahun' => self::TAHUN, 'nama' => $ikuNama, 'target' => $target, 'urutan' => $nomor, 'aktif' => true]
                    );
                    $nIku++;
                }
            }
        }

        $this->command?->info("Master IKU {$nSasaran} sasaran, {$nIku} IKU diproses.");
        $this->isiKegiatan($unitIds);
        if ($hilang) {
            $this->command?->warn('Unit tidak ditemukan di tabel units (dilewati): ' . implode(', ', $hilang));
        }
    }

    /**
     * Kegiatan + Anggaran tiap unit (tabel "Kegiatan / Anggaran" Perjanjian Kinerja).
     * Aman diulang: baris dicocokkan lewat tahun + unit + urutan, jadi tidak menggandakan data.
     * Dilewati dengan peringatan kalau migrasi kegiatan_anggaran belum dijalankan.
     */
    private function isiKegiatan($unitIds): void
    {
        if (!Schema::hasTable('kegiatan_anggaran')) {
            $this->command?->warn('Tabel kegiatan_anggaran belum ada: jalankan "php artisan migrate" lalu seeder ini lagi.');

            return;
        }

        $n = 0;
        foreach ($this->kegiatan() as [$kodeUnit, $daftar]) {
            $unitId = $unitIds[$kodeUnit] ?? null;
            if (!$unitId) {
                continue;
            }

            foreach ($daftar as $i => [$uraian, $anggaran]) {
                KegiatanAnggaran::updateOrCreate(
                    ['tahun' => self::TAHUN, 'unit_id' => $unitId, 'urutan' => $i + 1],
                    ['uraian' => $uraian, 'anggaran' => $anggaran, 'aktif' => true]
                );
                $n++;
            }
        }

        $this->command?->info("Master kegiatan & anggaran {$n} baris diproses.");
    }

    /** [units.kode, [[uraian kegiatan, anggaran (Rp)], ...]] */
    private function kegiatan(): array
    {
        return [
            ['Menko',
                [
                    ['Program Dukungan Manajemen', 140870096000],
                    ['Program Koordinasi Pelaksanaan Kebijakan', 66117053000],
                ]
            ],
            ['Setmenko',
                [
                    ['Peningkatan Pelayanan Manajemen Kinerja, Data, dan Informasi', 1683124000],
                    ['Pengelolaan Sumber Daya Manusia dan Organisasi', 1286187000],
                    ['Pengelolaan Layanan Hukum, dan Kerja Sama', 1398015000],
                    ['Penyelenggaraan Layanan Umum dan Hubungan Masyarakat', 66183039000],
                    ['Penyelenggaraan Layanan Keuangan dan Belanja Milik Negara', 64182088000],
                ]
            ],
            ['Sahli Transformasi',
                [
                    ['Fasilitasi Kegiatan Staf Ahli Bidang Transformasi Digital dan Antar Lembaga', 150000000],
                ]
            ],
            ['Sahli Manajemen',
                [
                    ['Fasilitasi Kegiatan Staf Ahli Bidang Manajemen Konektivitas', 150000000],
                ]
            ],
            ['Sahli Ekonomi',
                [
                    ['Fasilitasi Kegiatan Staf Ahli Bidang Ekonomi Maritim', 150000000],
                ]
            ],
            ['Biro UHM',
                [
                    ['Penyelenggaraan Layanan Umum dan Hubungan Masyarakat', 66183039000],
                ]
            ],
            ['Biro SDMO',
                [
                    ['Pengelolaan Sumber Daya Manusia dan Organisasi', 1286187000],
                ]
            ],
            ['Biro MKDI',
                [
                    ['Peningkatan Pelayanan Manajemen Kinerja, Data, dan Informasi', 1683124000],
                ]
            ],
            ['Biro KBMN',
                [
                    ['Penyelenggaraan Layanan Keuangan dan Barang Milik Negara', 64182088000],
                ]
            ],
            ['Biro HKS',
                [
                    ['Pengelolaan Layanan Hukum, dan Kerja Sama', 1398015000],
                ]
            ],
            ['Inspektorat',
                [
                    ['Layanan Umum', 148996000],
                    ['Layanan Audit Internal', 1166377000],
                ]
            ],
            ['Deputi 1',
                [
                    ['Rekomendasi Kebijakan Tata Niaga Perdagangan Pangan Luar Negeri', 1085307000],
                    ['Rekomendasi Kebijakan Tata Niaga Perdagangan Pangan Dalam Negeri', 1142347000],
                    ['Rekomendasi Kebijakan Stabilisasi Harga Pangan', 1018086000],
                    ['Rekomendasi Kebijakan Logistik Pangan Dalam Negeri', 1050864000],
                    ['Rekomendasi Kebijakan Sistem Distribusi Pangan', 1078796000],
                    ['Rekomendasi Kebijakan Program Prioritas Nasional Bidang Tata Niaga dan Distribusi Pangan', 2568049000],
                    ['Layanan Sekretariat Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan', 275493000],
                    ['Pemenuhan Prioritas Direktif Presiden', 22673604000],
                ]
            ],
            ['Sesdep D1',
                [
                    ['Rekomendasi Kebijakan Program Prioritas Nasional Bidang Tata Niaga dan Distribusi Pangan', 2368871710],
                    ['Layanan Sekretariat Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan', 275493000],
                ]
            ],
            ['Asdep 1 D1',
                [
                    ['Rekomendasi Kebijakan Tata Niaga Perdagangan Pangan Luar Negeri', 1085307000],
                ]
            ],
            ['Asdep 2 D1',
                [
                    ['Rekomendasi Kebijakan Tata Niaga Perdagangan Pangan Dalam Negeri', 1142347000],
                ]
            ],
            ['Asdep 3 D1',
                [
                    ['Rekomendasi Kebijakan Stabilisasi Harga Pangan', 1018086000],
                ]
            ],
            ['Asdep 4 D1',
                [
                    ['Rekomendasi Kebijakan Logistik Pangan Dalam Negeri', 1050864000],
                ]
            ],
            ['Asdep 5 D1',
                [
                    ['Rekomendasi Kebijakan Sistem Distribusi Pangan', 1078796000],
                ]
            ],
            ['Deputi 2',
                [
                    ['Rekomendasi Kebijakan Peningkatan Daya Saing Produk Tanaman Pangan', 582974000],
                    ['Rekomendasi Kebijakan Peningkatan Daya Saing Produk Pertanian', 653457000],
                    ['Rekomendasi Kebijakan Pengelolaan Sarana dan Prasarana Produksi Pertanian', 555041000],
                    ['Rekomendasi Kebijakan Peningkatan Daya Saing Produk Perkebunan dan Hortikultura', 542334000],
                    ['Rekomendasi Kebijakan Peningkatan Daya Saing Produk Peternakan', 549282000],
                    ['Rekomendasi Kebijakan Program Prioritas Nasional Bidang Usaha Pangan dan Pertanian', 3971854000],
                    ['Layanan Sekretariat Deputi Bidang Koordinasi Usaha Pangan dan Pertanian', 271363000],
                    ['Pemenuhan Prioritas Direktif Presiden', 5145058000],
                ]
            ],
            ['Sesdep D2',
                [
                    ['Rekomendasi Kebijakan Program Prioritas Nasional Bidang Usaha Pangan dan Pertanian', 3971854000],
                    ['Layanan Sekretariat Deputi Bidang Koordinasi Usaha Pangan dan Pertanian', 271363000],
                ]
            ],
            ['Asdep 1 D2',
                [
                    ['Rekomendasi Kebijakan Peningkatan Daya Saing Produk Tanaman Pangan', 582974000],
                ]
            ],
            ['Asdep 2 D2',
                [
                    ['Rekomendasi Kebijakan Peningkatan Daya Saing Produk Pertanian', 653457000],
                ]
            ],
            ['Asdep 3 D2',
                [
                    ['Rekomendasi Kebijakan Pengelolaan Sarana dan Prasarana Produksi Pertanian', 555041000],
                ]
            ],
            ['Asdep 4 D2',
                [
                    ['Rekomendasi Kebijakan Peningkatan Daya Saing Produk Perkebunan dan Hortikultura', 542334000],
                ]
            ],
            ['Asdep 5 D2',
                [
                    ['Rekomendasi Kebijakan Peningkatan Daya Saing Produk Peternakan', 549282000],
                ]
            ],
            ['Deputi 3',
                [
                    ['Rekomendasi Kebijakan Cadangan Pangan dan Bantuan Pangan', 952809000],
                    ['Rekomendasi Kebijakan Pengelolaan Hutan Berkelanjutan', 894229000],
                    ['Rekomendasi Kebijakan Keamanan Pangan dan Mutu Pangan dan Gizi', 1208060000],
                    ['Rekomendasi Kebijakan Pengembangan Ekonomi Sirkular dan Dampak Lingkungan', 955058000],
                    ['Rekomendasi Kebijakan Produksi Pangan dan Perubahan Iklim', 857533000],
                    ['Rekomendasi Kebijakan Program Prioritas Nasional Bidang Keterjangkauan dan Keamanan Pangan', 2469386000],
                    ['Layanan Sekretariat Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan', 280073000],
                    ['Pemenuhan Prioritas Direktif Presiden', 6162925000],
                ]
            ],
            ['Sesdep D3',
                [
                    ['Rekomendasi Kebijakan Program Prioritas Nasional Bidang Keterjangkauan dan Keamanan Pangan', 2469386000],
                    ['Layanan Sekretariat Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan', 280073000],
                ]
            ],
            ['Asdep 1 D3',
                [
                    ['Rekomendasi Kebijakan Cadangan Pangan dan Bantuan Pangan', 952809000],
                ]
            ],
            ['Asdep 2 D3',
                [
                    ['Rekomendasi Kebijakan Pengelolaan Hutan Berkelanjutan', 894229000],
                ]
            ],
            ['Asdep 3 D3',
                [
                    ['Rekomendasi Kebijakan Keamanan Pangan dan Mutu Pangan dan Gizi', 1900000000],
                ]
            ],
            ['Asdep 4 D3',
                [
                    ['Rekomendasi Kebijakan Pengembangan Ekonomi Sirkular dan Dampak Lingkungan', 955058000],
                ]
            ],
            ['Asdep 5 D3',
                [
                    ['Rekomendasi Kebijakan Produksi Pangan dan Perubahan Iklim', 857533000],
                ]
            ],
            ['Deputi 4',
                [
                    ['Rekomendasi Kebijakan Pengelolaan Kelautan dan Ruang Laut', 678968000],
                    ['Rekomendasi Kebijakan Pengelolaan Perikanan Tangkap', 683759000],
                    ['Rekomendasi Kebijakan Pengembangan Perikanan Budidaya', 700358000],
                    ['Rekomendasi Kebijakan Peningkatan Daya Saing Sumber Daya Maritim', 736164000],
                    ['Rekomendasi Kebijakan Sarana dan Prasarana Kelautan dan Perikanan', 679537000],
                    ['Rekomendasi Kebijakan Program Prioritas Nasional Bidang Sumber Daya Maritim', 1779234000],
                    ['Layanan Sekretariat Deputi Bidang Koordinasi Sumber Daya Maritim', 271126000],
                    ['Pemenuhan Prioritas Direktif Presiden', 4741980000],
                ]
            ],
            ['Sesdep D4',
                [
                    ['Rekomendasi Kebijakan Program Prioritas Nasional Bidang Sumber Daya Maritim', 1779234000],
                    ['Layanan Sekretariat Deputi Bidang Koordinasi Sumber Daya Maritim', 271126000],
                ]
            ],
            ['Asdep 1 D4',
                [
                    ['Rekomendasi Kebijakan Pengelolaan Kelautan dan Ruang Laut', 678968000],
                ]
            ],
            ['Asdep 2 D4',
                [
                    ['Rekomendasi Kebijakan Pengelolaan Perikanan Tangkap', 683759000],
                ]
            ],
            ['Asdep 3 D4',
                [
                    ['Rekomendasi Kebijakan Pengembangan Perikanan Budidaya', 700358000],
                ]
            ],
            ['Asdep 4 D4',
                [
                    ['Rekomendasi Kebijakan Peningkatan Daya Saing Sumber Daya Maritim', 736164000],
                ]
            ],
            ['Asdep 5 D4',
                [
                    ['Rekomendasi Kebijakan Sarana dan Prasarana Kelautan dan Perikanan', 679537000],
                ]
            ],
        ];
    }

    /** [units.kode, label Excel, [[kode sasaran, nama sasaran, [[no IKU, indikator, target], ...]], ...]] */
    private function data(): array
    {
        return [
            [
                'Menko',
                'Menteri Koordinator Bidang Pangan',
                [
                    [
                        'SS.1',
                        'Terwujudnya Ketahanan Pangan, Nilai Tambah Sektor Pangan, dan Peningkatan Koordinasi Pembangunan Nasional Bidang Pangan',
                        [
                            [1, 'Pertumbuhan PDB Sektor Pangan (Pertanian, Kehutanan, Perikanan)', '2,38%'],
                            [2, 'Indeks Ketahanan Pangan (IKP)', '75,40'],
                            [3, 'Prevalensi Ketidakcukupan Konsumsi Pangan (PoU)', '6,55%'],
                            [4, 'Persentase Kinerja Pembangunan Bidang Pangan pada Kementerian/Lembaga di bawah koordinasi Kementerian Koordinator Bidang Pangan', '71,25%'],
                        ]
                    ],
                    [
                        'SS.2',
                        'Terwujudnya Tata Kelola Kelembagaan Kementerian Koordinator Bidang Pangan yang Efektif dan Efisien',
                        [
                            [5, 'Indeks Reformasi Birokrasi Kementerian Koordinator Bidang Pangan', '71,25'],
                        ]
                    ],
                ]
            ],
            [
                'Setmenko',
                'Sekretaris Kementerian Koordinator Bidang Pangan',
                [
                    [
                        'SP.1',
                        'Terwujudnya Tata Kelola Kelembagaan Kementerian Koordinator Bidang Pangan yang Lincah, Kolaboratif, dan Akuntabel',
                        [
                            [1, 'Opini BPK atas Laporan Keuangan', 'WTP'],
                            [2, 'Indeks Sistem Merit', '0,70'],
                            [3, 'Persentase Peraturan Perundang-undangan yang Ditetapkan', '80%'],
                        ]
                    ],
                    [
                        'SP.2',
                        'Terwujudnya Budaya Birokrasi Kementerian Koordinator Bidang Pangan BerAKHLAK dengan ASN Profesional',
                        [
                            [4, 'Indeks Reformasi Birokrasi Kementerian Koordinator Bidang Pangan', '71,25'],
                            [5, 'Indeks Keterbukaan Informasi Publik', '70'],
                        ]
                    ],
                ]
            ],
            [
                'Sahli Transformasi',
                'Staf Ahli Bidang Transformasi Digital dan Hubungan Antar Lembaga',
                [
                    [
                        'SP.1',
                        'Terwujudnya Rekomendasi Kebijakan Isu-Isu Strategis yang Berkualitas',
                        [
                            [1, 'Persentase Rekomendasi Kebijakan Isu-Isu Strategis Bidang Transformasi Digital dan Hubungan Antar Lembaga kepada Menteri Koordinator Bidang Pangan', '85%'],
                        ]
                    ],
                    [
                        'SP.2',
                        'Terwujudnya Pelaksanaan Tugas Lainnya',
                        [
                            [2, 'Jumlah Pemenuhan Penugasan Lainnya', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Sahli Manajemen',
                'Staf Ahli Bidang Manajemen Konektivitas',
                [
                    [
                        'SP.1',
                        'Terwujudnya Rekomendasi Kebijakan Isu-Isu Strategis yang Berkualitas',
                        [
                            [1, 'Persentase Rekomendasi Kebijakan Isu-Isu Strategis Bidang Manajemen Konektivitas kepada Menteri Koordinator Bidang Pangan', '85%'],
                        ]
                    ],
                    [
                        'SP.2',
                        'Terwujudnya Pelaksanaan Tugas Lainnya',
                        [
                            [2, 'Jumlah Pemenuhan Penugasan Lainnya', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Sahli Ekonomi',
                'Staf Ahli Bidang Ekonomi Maritim',
                [
                    [
                        'SP.1',
                        'Terwujudnya Rekomendasi Kebijakan Isu-Isu Strategis yang Berkualitas',
                        [
                            [1, 'Persentase Rekomendasi Kebijakan Isu-Isu Strategis Bidang Ekonomi Maritim kepada Menteri Koordinator Bidang Pangan', '85%'],
                        ]
                    ],
                    [
                        'SP.2',
                        'Terwujudnya Pelaksanaan Tugas Lainnya',
                        [
                            [2, 'Jumlah Pemenuhan Penugasan Lainnya', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Biro UHM',
                'Kepala Biro Umum dan Hubungan Masyarakat',
                [
                    [
                        'SK.1',
                        'Terwujudnya Pelayanan Umum dan Hubungan Masyarakat yang Efektif',
                        [
                            [1, 'Indeks Kepuasan Layanan Keprotokolan Sesuai Ketentuan', '80'],
                            [2, 'Persentase Dokumen Persidangan yang Sesuai Ketentuan', '80%'],
                            [3, 'Persentase Dokumen Publikasi yang Sesuai Ketentuan', '80%'],
                            [4, 'Indeks Kepuasan Layanan Kerumahtanggaan dan Pengamanan', '80'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Pengelolaan Reformasi Birokrasi Kementerian Koordinator Bidang Pangan',
                        [
                            [
                                5,
                                'Persentase Capaian Indeks Reformasi Birokrasi
a. Digitalisasi Arsip
b. Indeks Tata Kelola Pengadaan
c. Indeks Pelayanan Publik
d. Survei Kepuasan Masyarakat',
                                '70%'
                            ],
                        ]
                    ],
                ]
            ],
            [
                'Biro SDMO',
                'Kepala Biro Sumber Daya Manusia dan Organisasi',
                [
                    [
                        'SK.1',
                        'Terwujudnya Sumber Daya Manusia yang Kapabel dan Organisasi yang Lincah serta Terlaksananya Layanan Manajemen Sumber Daya Manusia yang sesuai ketentuan',
                        [
                            [1, 'Presentase Penyelesaian Dokumen Organisasi dan Tatalaksana Kementerian Koordinator Bidang Pangan yang sesuai ketentuan', '100%'],
                            [2, 'Presentase Penyelesaian Layanan Manajemen Sumber Daya Manusia Lingkup Kementerian Koordinator Bidang Pangan yang sesuai ketentuan', '100%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Pengelolaan Reformasi Birokrasi Kementerian Koordinator Bidang Pangan',
                        [
                            [
                                3,
                                'Persentase Capaian Indeks Reformasi Birokrasi
a. Indeks Sistem Merit
b. Capaian Kebijakan Sistem Kerja Baru dan Fleksibilitas Bekerja
c. Penyederhanaan Struktur Organisasi
d. Indeks BerAKHLAK',
                                '70%'
                            ],
                        ]
                    ],
                ]
            ],
            [
                'Biro MKDI',
                'Kepala Biro Manajemen Kinerja, Data, dan Informasi',
                [
                    [
                        'SK.1',
                        'Terwujudnya Layanan Perencanaan Program, Kegiatan dan Anggaran Kementerian Koordinator Bidang Pangan yang Lincah, Kolaboratif, dan Akuntabel',
                        [
                            [1, 'Persentase Penyelesaian Dokumen Program dan Anggaran Tepat Waktu', '100%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Meningkatnya Implementasi Pelaksanaan Sistem Akuntabilitas Kinerja Kementerian Koordinator Bidang Pangan',
                        [
                            [2, 'Nilai SAKIP', 'B'],
                        ]
                    ],
                    [
                        'SK.3',
                        'Terselenggaranya Pelayanan Data, Sistem Informasi dan TIK',
                        [
                            [3, 'Persentase Pemenuhan Variabel Penilaian Sistem Pemerintahan Berbasis Elektronik (SPBE)', '80%'],
                        ]
                    ],
                    [
                        'SK.4',
                        'Terwujudnya Pengelolaan Reformasi Birokrasi Kementerian Koordinator Bidang Pangan',
                        [
                            [
                                4,
                                'Persentase Capaian Indeks Reformasi Birokrasi
a. Indeks Perencanaan Pembangunan
b. Tingkat Kematangan Penyelenggaraan Statistik Sektoral
c. Indeks Kualitas Kebijakan',
                                '70%'
                            ],
                        ]
                    ],
                ]
            ],
            [
                'Biro KBMN',
                'Kepala Biro Keuangan dan Barang Milik Negara',
                [
                    [
                        'SK.1',
                        'Terwujudnya Pelayanan Keuangan dan Barang Milik Negara yang Efektif dan Efisien',
                        [
                            [1, 'Persentase Kesesuaian Laporan Keuangan dengan Standar Akuntansi Pemerintah dan Disampaikan Tepat Waktu', '90%'],
                            [2, 'Pembangunan Tata Kelola Pengelolaan Aset', '80%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Pengelolaan Reformasi Birokrasi Kementerian Koordinator Bidang Pangan',
                        [
                            [
                                3,
                                'Persentase Capaian Indeks Reformasi Birokrasi
a. Opini BPK
b. Tindak Lanjut BPK
c. Indikator Kinerja Pelaksanaan Anggaran',
                                '70%'
                            ],
                        ]
                    ],
                ]
            ],
            [
                'Biro HKS',
                'Kepala Biro Hukum dan Kerja Sama',
                [
                    [
                        'SK.1',
                        'Terwujudnya Peraturan yang Harmonis dan Efektif',
                        [
                            [1, 'Persentase Penyelesaian Rancangan Peraturan Menteri Koordinator Bidang Pangan', '80%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Layanan Advokasi Hukum secara Efektif dan Efisien',
                        [
                            [2, 'Persentase Penanganan Pelayanan Advokasi Hukum', '90%'],
                        ]
                    ],
                    [
                        'SK.3',
                        'Terwujudnya Layanan Informasi Hukum secara Mudah, Cepat, dan Akurat',
                        [
                            [3, 'Persentase Pemenuhan Nilai Indikator Pengelolaan Dokumen dan Informasi Hukum', '80%'],
                        ]
                    ],
                    [
                        'SK.4',
                        'Terwujudnya Kualitas Layanan Administrasi Kerja Sama Luar Negeri dan Dalam Negeri secara Efektif dan Efisien',
                        [
                            [4, 'Persentase Fasilitasi Penelaahan Dokumen Kerja Sama Dalam Negeri dan Luar Negeri', '80%'],
                        ]
                    ],
                    [
                        'SK.5',
                        'Terwujudnya Pengelolaan Reformasi Birokrasi Kementerian Koordinator Bidang Pangan',
                        [
                            [5, 'Persentase Capaian Indeks Reformasi Birokrasi (Indeks Reformasi Hukum)', '70%'],
                        ]
                    ],
                ]
            ],
            [
                'Inspektorat',
                'Inspektur Kementerian Koordinator Bidang Pangan',
                [
                    [
                        'SP.1',
                        'Terwujudnya Hasil Pengawasan yang Efektif',
                        [
                            [1, 'Persentase Temuan Finansial BPK', '≤1,5%'],
                            [2, 'Persentase Penyelesaian Tindak Lanjut Hasil Audit', '80%'],
                            [3, 'Indeks Pembangunan Sistem Pengendalian Internal Pemerintah (SPIP) Terintegrasi di Lingkungan Kementerian Koordinator Bidang Pangan', 'Level 2'],
                            [4, 'Indeks Penerapan Manajemen Risiko di Kementerian Koordinator Bidang Pangan', 'Level 2'],
                        ]
                    ],
                    [
                        'SP.2',
                        'Terwujudnya Pengelolaan Reformasi Birokrasi Kementerian Koordinator Bidang Pangan',
                        [
                            [5, 'Persentase Penanganan Aduan Masyarakat', '80%'],
                            [6, 'Pembangunan Zona Integritas (ZI) di Lingkungan Kementerian Koordinator Bidang Pangan', '1 Unit Kerja'],
                        ]
                    ],
                ]
            ],
            [
                'Deputi 1',
                'Deputi 1 Bidang Koordinasi Tata Niaga dan Distribusi Pangan',
                [
                    [
                        'SP.1',
                        'Terwujudnya Tata Niaga dan Distribusi Pangan yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Koefisien Varian Harga', '4±1%'],
                            [2, 'Penurunan Laju Impor Pangan Strategis yang Belum Swasembada Pangan', '5%'],
                            [3, 'Pembangunan Fisik Koperasi Desa/Kelurahan Merah Putih', '30.000 unit'],
                            [
                                4,
                                'Persentase Kinerja Pembangunan Bidang Pangan pada Kementerian/Lembaga di bawah Koordinasi Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan:
a. Inflasi Harga Pangan Bergejolak',
                                '78%'
                            ],
                        ]
                    ],
                    [
                        'SP.2',
                        'Terwujudnya Koordinasi dan Sinkronisasi Perumusan Kebijakan di Bidang Tata Niaga dan Distribusi Pangan yang Berkualitas',
                        [
                            [5, 'Persentase Rekomendasi Kebijakan Bidang Tata Niaga dan Distribusi Pangan yang Ditindaklanjuti', '85%'],
                            [6, 'Persentase Isu-isu Strategis yang diselesaikan', '85%'],
                        ]
                    ],
                    [
                        'SP.3',
                        'Terwujudnya Tata Kelola Kelembagaan Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan yang Efektif dan Efisien',
                        [
                            [7, 'Indeks Penilaian Mandiri Reformasi Birokrasi Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan', '80'],
                        ]
                    ],
                ]
            ],
            [
                'Sesdep D1',
                'Sekretaris Deputi 1 Bidang Koordinasi Tata Niaga dan Distribusi Pangan',
                [
                    [
                        'SK.1',
                        'Terwujudnya Pelaksanaan Program Prioritas Nasional Bidang Tata Niaga dan Distribusi Pangan',
                        [
                            [1, 'Persentase Rekomendasi Kebijakan Program Prioritas Nasional Bidang Tata Niaga dan Distribusi Pangan yang Ditindaklanjuti', '85%'],
                            [2, 'Persentase Isu-Isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi Pelaksanaan Tugas dan Pemberian Dukungan Administrasi di Lingkungan Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan yang Efektif dan Efisien',
                        [
                            [3, 'Indeks Penilaian Mandiri Reformasi Birokrasi Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan', '80'],
                            [4, 'Indeks Kepuasan Layanan Dukungan Administrasi di Lingkungan Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan', '80'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 1 D1',
                'Asisten Deputi Tata Niaga Perdagangan Pangan Luar Negeri',
                [
                    [
                        'SK.1',
                        'Terwujudnya Tata Niaga Perdagangan Pangan Luar Negeri yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Penurunan Laju Impor Pangan Strategis yang Belum Swasembada Pangan (%)', '5%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Tata Niaga Perdagangan Pangan Luar Negeri yang Berkualitas',
                        [
                            [2, 'Persentase Rekomendasi Kebijakan Tata Niaga Perdagangan Pangan Luar Negeri yang Ditindaklanjuti', '85%'],
                            [3, 'Persentase Isu-Isu Strategis Tata Niaga Perdagangan Pangan Luar Negeri yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 2 D1',
                'Asisten Deputi Tata Niaga Perdagangan Pangan Dalam Negeri',
                [
                    [
                        'SK.1',
                        'Terwujudnya Tata Niaga Perdagangan Pangan Dalam Negeri yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Pembangunan Fisik Koperasi Desa/Kelurahan Merah Putih', '30.000 unit'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Tata Niaga Perdagangan Pangan Dalam Negeri yang Berkualitas',
                        [
                            [2, 'Persentase Rekomendasi Kebijakan Tata Niaga Perdagangan Pangan Dalam Negeri Yang Ditindaklanjuti', '85%'],
                            [3, 'Persentase Isu-Isu Strategis Tata Niaga Perdagangan Pangan Dalam Negeri yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 3 D1',
                'Asisten Deputi Stabilisasi Harga Pangan',
                [
                    [
                        'SK.1',
                        'Terwujudnya Stabilisasi Harga Pangan yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Inflasi Harga Pangan Bergejolak', '3-5%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Stabilisasi Harga Pangan',
                        [
                            [2, 'Persentase Rekomendasi Kebijakan Bidang Stabilisasi Harga Pangan yang Ditindaklanjuti', '85%'],
                            [3, 'Persentase Isu-Isu Strategis Stabilisasi Harga Pangan yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 4 D1',
                'Asisten Deputi Logistik Pangan Dalam Negeri',
                [
                    [
                        'SK.1',
                        'Terwujudnya Logistik Pangan Dalam Negeri yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Koefisien Varian Harga Antar Wilayah', '17,5 – 22,5%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Logistik Pangan Dalam Negeri yang Berkualitas',
                        [
                            [2, 'Persentase Rekomendasi Kebijakan Logistik Pangan Dalam Negeri yang Ditindaklanjuti', '85%'],
                            [3, 'Persentase Isu-Isu Strategis Logistik Pangan Dalam Negeri yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 5 D1',
                'Asisten Deputi Sistem Distribusi Pangan',
                [
                    [
                        'SK.1',
                        'Terwujudnya Distribusi Pangan Dalam Negeri yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Penetapan Koridor Pangan Strategis', '30%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Sistem Distribusi Pangan yang Berkualitas',
                        [
                            [2, 'Persentase Rekomendasi Kebijakan Sistem Distribusi Pangan yang Ditindaklanjuti', '85%'],
                            [3, 'Persentase Isu-Isu Strategis Sistem Distribusi Pangan yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Deputi 2',
                'Deputi 2 Bidang Koordinasi Usaha Pangan dan Pertanian',
                [
                    [
                        'SP.1',
                        'Terwujudnya Usaha Pangan dan Pertanian yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Pertumbuhan PDB Sektor Pertanian, Peternakan Perburuan dan Jasa Pertanian', '2,20%'],
                            [2, 'Indeks ketersediaan pada Indeks Ketahanan Pangan (IKP) terhadap Komoditas Pangan, Hortikultura, Perkebunan dan Peternakan', '63,67'],
                            [
                                3,
                                'Persentase Kinerja Pembangunan Bidang Pangan pada Kementerian/Lembaga di bawah Koordinasi Deputi Bidang Koordinasi Usaha Pangan dan Pertanian :
a. Nilai Tukar Usaha Pertanian
b. Lahan Baku Sawah yang dicetak
c. Persentase Lahan Baku Sawah yang ditetapkan sebagai Lahan Pertanian Pangan Berkelanjutan (LP2B)',
                                '78%'
                            ],
                        ]
                    ],
                    [
                        'SP.2',
                        'Terwujudnya Koordinasi dan Sinkronisasi Perumusan Kebijakan di Bidang Usaha Pangan dan Pertanian yang Berkualitas',
                        [
                            [4, 'Persentase Rekomendasi Kebijakan Bidang Usaha Pangan dan Pertanian yang Ditindaklanjuti', '85%'],
                            [5, 'Persentase Isu-isu Strategis yang diselesaikan', '85%'],
                        ]
                    ],
                    [
                        'SP.3',
                        'Terwujudnya Tata Kelola Kelembagaan Deputi Bidang Koordinasi Usaha Pangan dan Pertanian yang Efektif dan Efisien',
                        [
                            [6, 'Indeks Penilaian Mandiri Reformasi Birokrasi Deputi Bidang Koordinasi Usaha Pangan dan Pertanian', '80'],
                        ]
                    ],
                ]
            ],
            [
                'Sesdep D2',
                'Sekretaris Deputi 2 Bidang Koordinasi Usaha Pangan dan Pertanian',
                [
                    [
                        'SK.1',
                        'Terwujudnya Pelaksanaan Program Prioritas Nasional Bidang Usaha Pangan dan Pertanian',
                        [
                            [1, 'Persentase Rekomendasi Kebijakan Program Prioritas Nasional Bidang Usaha Pangan dan Pertanian yang ditindaklanjuti', '85%'],
                            [2, 'Persentase Isu-Isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Pelaksana Program Prioritas, Koordinasi Pelaksanaan Tugas dan Pemberian Dukungan Administrasi di Lingkungan Deputi Bidang Koordinasi Usaha Pangan dan Pertanian yang Efektif dan Efisien',
                        [
                            [3, 'Indeks Penilaian Mandiri Reformasi Birokrasi bidang Koordinasi Usaha Pangan dan Pertanian', '80'],
                            [4, 'Indeks Kepuasan Layanan Dukungan Administrasi di Lingkungan Deputi Bidang Koordinasi Usaha Pangan dan Pertanian', '80'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 1 D2',
                'Asisten Deputi Peningkatan Daya Saing Produk Tanaman Pangan',
                [
                    [
                        'SK.1',
                        'Terwujudnya Peningkatan Daya Saing Produk Tanaman Pangan yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Pertumbuhan PDB Sub Sektor Tanaman Pangan', '2,20%'],
                            [2, 'Rasio konsumsi normatif per kapita terhadap produksi bersih pangan', '6,24'],
                            [3, 'Nilai Tukar Usaha Pertanian (NTUP) Produk Tanaman Pangan', '116,02'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Peningkatan Daya Saing Produk Tanaman Pangan yang Berkualitas',
                        [
                            [4, 'Persentase Rekomendasi Kebijakan Bidang Peningkatan Daya Saing Produk Tanaman Pangan yang ditindaklanjuti', '85%'],
                            [5, 'Persentase Isu-Isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 2 D2',
                'Asisten Deputi Peningkatan Daya Saing Produk Pertanian',
                [
                    [
                        'SK.1',
                        'Terwujudnya Peningkatan Daya Saing Produk Pertanian yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Pertumbuhan PDB Sub Sektor Jasa Pertanian dan Perburuan', '2,20%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Peningkatan Daya Saing Produk Pertanian yang Berkualitas',
                        [
                            [2, 'Persentase Rekomendasi Kebijakan Bidang Peningkatan Daya Saing Produk Pertanian yang ditindaklanjuti', '85%'],
                            [3, 'Persentase Isu-isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 3 D2',
                'Asisten Deputi Pengelolaan Sarana dan Prasarana Produksi Pertanian',
                [
                    [
                        'SK.1',
                        'Terwujudnya Pengelolaan Sarana dan Prasarana Produksi Pertanian yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Lahan baku sawah yang dicetak (ha)', '79.810'],
                            [2, 'Persentase lahan baku sawah yang di tetapkan sebagai lahan pertanian pangan berkelanjutan (LP2B)', '78%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Pengelolaan Sarana dan Prasarana Produksi Pertanian yang Berkualitas',
                        [
                            [3, 'Persentase Rekomendasi Kebijakan Bidang Pengelolaan Sarana dan Prasarana Produksi Pertanian yang Ditindaklanjuti', '85%'],
                            [4, 'Persentase Isu-isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 4 D2',
                'Asisten Deputi Peningkatan Daya Saing Produk Perkebunan dan Hortikultura',
                [
                    [
                        'SK.1',
                        'Terwujudnya Peningkatan Daya Saing Produk Perkebunan dan Hortikultura yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Pertumbuhan PDB Sub Sektor Tanaman Perkebunan', '2,20%'],
                            [2, 'Pertumbuhan PDB Sub Sektor Tanaman Hortikultura', '2%'],
                            [3, 'Nilai Tukar Usaha Pertanian (NTUP) Produk Tanaman Perkebunan', '150'],
                            [4, 'Nilai Tukar Usaha Pertanian (NTUP) Produk Tanaman Hortikultura', '125'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Peningkatan Daya Saing Produk Perkebunan dan Hortikultura yang Berkualitas',
                        [
                            [5, 'Persentase Rekomendasi Kebijakan Bidang Peningkatan Daya Saing Produk Perkebunan dan Hortikultura yang Berkualitas yang ditindaklanjuti', '85%'],
                            [6, 'Persentase Isu-isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 5 D2',
                'Asisten Deputi Peningkatan Daya Saing Produk Peternakan',
                [
                    [
                        'SK.1',
                        'Terwujudnya Peningkatan Daya Saing Produk Peternakan yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Pertumbuhan PDB Sub Sektor Peternakan', '3,5%'],
                            [2, 'Rasio ketersediaan protein hewani per kapita per hari terhadap standar kebutuhan', '68,91'],
                            [3, 'Nilai Tukar Usaha Pertanian (NTUP) Produk Peternakan', '104'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Peningkatan Daya Saing Produk Peternakan yang Berkualitas',
                        [
                            [4, 'Persentase Rekomendasi Kebijakan Bidang Peningkatan Daya Saing Produk Peternakan yang Berkualitas yang ditindaklanjuti', '85%'],
                            [5, 'Persentase Isu-isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Deputi 3',
                'Deputi 3 Bidang Koordinasi Keterjangkauan dan Keamanan Pangan',
                [
                    [
                        'SP.1',
                        'Terwujudnya Keterjangkauan dan Keamanan Pangan yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Pertumbuhan PDB Kehutanan', '1-2%'],
                            [2, 'Penurunan Intensitas Gas Rumah Kaca', '37,14%'],
                            [3, 'Prevalensi Ketidakcukupan Konsumsi Pangan (PoU)', '6,55%'],
                            [
                                4,
                                'Persentase Kinerja Pembangunan Bidang Pangan pada K/L di bawah Koordinasi Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan:
a. Indeks Kualitas Lingkungan Hidup
b. Nilai Pemanfaatan Sumber Daya Hutan Berkelanjutan
c. Indeks Kinerja Pengelolaan Sampah
d. Persentase SPPG yang Patuh Terhadap Standar Keamanan Pangan',
                                '78%'
                            ],
                        ]
                    ],
                    [
                        'SP.2',
                        'Terwujudnya Koordinasi dan Sinkronisasi Perumusan Kebijakan di Bidang Keterjangkauan dan Keamanan Pangan yang Berkualitas',
                        [
                            [5, 'Persentase Rekomendasi Kebijakan Bidang Keterjangkauan dan Keamanan Pangan yang Ditindaklanjuti', '85%'],
                            [6, 'Persentase Isu-isu Strategis yang diselesaikan', '85%'],
                        ]
                    ],
                    [
                        'SP.3',
                        'Terwujudnya Tata Kelola Kelembagaan Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan yang Efektif dan Efisien',
                        [
                            [7, 'Indeks Penilaian Mandiri Reformasi Birokrasi Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan', '80'],
                        ]
                    ],
                ]
            ],
            [
                'Sesdep D3',
                'Sekretaris Deputi 3 Bidang Koordinasi Keterjangkauan dan Keamanan Pangan',
                [
                    [
                        'SK.1',
                        'Terwujudnya Pelaksanaan Program Prioritas Nasional Bidang Keterjangkauan dan Keamanan Pangan',
                        [
                            [1, 'Persentase Rekomendasi Kebijakan Program Prioritas Nasional Bidang Keterjangkauan dan Keamanan Pangan yang Ditindaklanjuti', '85%'],
                            [2, 'Persentase Isu-Isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi Pelaksanaan Tugas dan Pemberian Dukungan Administrasi di Lingkungan Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan yang Efektif dan Efisien',
                        [
                            [3, 'Indeks Penilaian Mandiri Reformasi Birokrasi Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan', '80'],
                            [4, 'Indeks Kepuasan Layanan Dukungan Administrasi di Lingkungan Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan', '80'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 1 D3',
                'Asisten Deputi Cadangan Pangan dan Bantuan Pangan',
                [
                    [
                        'SK.1',
                        'Terwujudnya Pengelolaan Cadangan Pangan dan Bantuan Pangan yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Prevalensi Ketidakcukupan Konsumsi Pangan (PoU)', '6,55%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Cadangan Pangan dan Bantuan Pangan yang Berkualitas',
                        [
                            [2, 'Persentase Rekomendasi Kebijakan Bidang Cadangan Pangan dan Bantuan Pangan yang Ditindaklanjuti', '85%'],
                            [3, 'Persentase Isu-isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 2 D3',
                'Asisten Deputi Pengelolaan Hutan Berkelanjutan',
                [
                    [
                        'SK.1',
                        'Terwujudnya Pengelolaan Hutan Berkelanjutan yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Pertumbuhan PDB Kehutanan', '1-2%'],
                            [2, 'Nilai Pemanfaatan Sumberdaya Hutan Berkelanjutan', 'Rp134,74 Triliun'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Pengelolaan Hutan Berkelanjutan yang Berkualitas',
                        [
                            [3, 'Persentase Rekomendasi Kebijakan Bidang Pengelolaan Hutan Berkelanjutan yang Ditindaklanjuti', '85%'],
                            [4, 'Persentase Isu-Isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 3 D3',
                'Asisten Deputi Keamanan dan Mutu Pangan dan Gizi',
                [
                    [
                        'SK.1',
                        'Terwujudnya Keamanan dan Mutu Pangan dan Gizi yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Persentase Satuan Pelayanan Pemenuhan Gizi (SPPG) yang Patuh Terhadap Standar Keamanan Pangan', '70%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Keamanan dan Mutu Pangan dan Gizi yang Berkualitas',
                        [
                            [2, 'Persentase Rekomendasi Kebijakan Bidang Keamanan dan Mutu Pangan dan Gizi yang Ditindaklanjuti', '85%'],
                            [3, 'Persentase Isu-isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 4 D3',
                'Asisten Deputi Ekonomi Sirkuler dan Dampak Lingkungan',
                [
                    [
                        'SK.1',
                        'Terwujudnya Ekonomi Sirkuler dan Dampak Lingkungan untuk Mendukung Swasembada Pangan',
                        [
                            [1, 'Indeks Kualitas Lingkungan Hidup (IKLH)', '76,67'],
                            [2, 'Indeks Kinerja Pengelolaan Sampah', '60'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Ekonomi Sirkuler dan Dampak Lingkungan yang Berkualitas',
                        [
                            [3, 'Persentase Rekomendasi Kebijakan Bidang Ekonomi Sirkuler dan Dampak Lingkungan yang Ditindaklanjuti', '85%'],
                            [4, 'Persentase Isu-Isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 5 D3',
                'Asisten Deputi Produksi Pangan dan Perubahan Iklim',
                [
                    [
                        'SK.1',
                        'Terwujudnya Produksi Pangan dan Perubahan Iklim untuk Mendukung Swasembada Pangan',
                        [
                            [1, 'Penurunan Intensitas Emisi Gas Rumah Kaca (GRK)', '37,14%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Produksi Pangan dan Perubahan Iklim yang Berkualitas',
                        [
                            [2, 'Persentase Rekomendasi Kebijakan Bidang Produksi Pangan dan Perubahan Iklim yang Ditindaklanjuti', '85%'],
                            [3, 'Persentase Isu-Isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Deputi 4',
                'Deputi 4 Bidang Koordinasi Sumber Daya Maritim',
                [
                    [
                        'SP.1',
                        'Terwujudnya Sumber Daya Maritim yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Pertumbuhan PDB Perikanan', '4-6%'],
                            [2, 'Ketersediaan Pangan Asal Ikan', '13,62 juta ton'],
                            [3, 'Indeks Kesehatan Laut Indonesia', '75,71'],
                            [
                                4,
                                'Persentase Kinerja Pembangunan Bidang Pangan pada Kementerian/Lembaga di bawah Koordinasi Deputi Bidang Koordinasi Sumber Daya Maritim Kementerian Koordinator Bidang Pangan:
a. Volume Produksi Garam
b. Volume Produksi Rumput Laut
c. Volume Produksi Olahan Perikanan
d. Konsumsi Ikan Masyarakat
e. Persentase Penyelenggaraan Penataan Ruang Laut dan Kelautan',
                                '78%'
                            ],
                        ]
                    ],
                    [
                        'SP.2',
                        'Terwujudnya Koordinasi dan Sinkronisasi Perumusan Kebijakan di Bidang Sumber Daya Maritim yang berkualitas',
                        [
                            [5, 'Persentase Rekomendasi Kebijakan Bidang Sumber Daya Maritim yang Ditindaklanjuti', '85%'],
                            [6, 'Persentase Isu-isu Strategis yang diselesaikan', '85%'],
                        ]
                    ],
                    [
                        'SP.3',
                        'Terwujudnya Tata Kelola Kelembagaan Deputi Bidang Koordinasi Sumber Daya Maritim yang Efektif dan Efisien',
                        [
                            [7, 'Indeks Penilaian Mandiri Reformasi Birokrasi Deputi Bidang Koordinasi Sumber Daya Maritim', '80'],
                        ]
                    ],
                ]
            ],
            [
                'Sesdep D4',
                'Sekretaris Deputi 4 Bidang Koordinasi Sumber Daya Maritim',
                [
                    [
                        'SK.1',
                        'Terwujudnya Pelaksanaan Program Prioritas Nasional Bidang Sumber Daya Maritim',
                        [
                            [1, 'Persentase Rekomendasi Kebijakan Program Prioritas Nasional Bidang Sumber Daya Maritim yang Ditindaklanjuti', '85%'],
                            [2, 'Persentase Isu-Isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi Pelaksanaan Tugas dan Pemberian Dukungan Administrasi di Lingkungan Deputi Bidang Koordinasi Sumber Daya Maritim yang Efektif dan Efisien',
                        [
                            [3, 'Indeks Penilaian Mandiri Reformasi Birokrasi Deputi Bidang Koordinasi Sumber Daya Maritim', '80'],
                            [4, 'Indeks Kepuasan Layanan Dukungan Administrasi di Lingkungan Deputi Bidang Koordinasi Sumber Daya Maritim', '80'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 1 D4',
                'Asisten Deputi Pengelolaan Kelautan dan Ruang Laut',
                [
                    [
                        'SK.1',
                        'Terwujudnya Pengelolaan Kelautan dan Ruang Laut yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Indeks Kesehatan Laut Indonesia', '75,71'],
                            [2, 'Persentase Penyelenggaraan Penataan Ruang Laut dan Zonasi Pesisir', '34,69%'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Pengelolaan Kelautan dan Ruang Laut yang Berkualitas',
                        [
                            [3, 'Persentase Rekomendasi Kebijakan Bidang Pengelolaan Kelautan dan Ruang Laut yang Ditindaklanjuti', '85%'],
                            [4, 'Persentase Isu-Isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 2 D4',
                'Asisten Deputi Pengelolaan Perikanan Tangkap',
                [
                    [
                        'SK.1',
                        'Terwujudnya Pengelolaan Perikanan Tangkap yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Pertumbuhan PDB Perikanan', '4-6%'],
                            [2, 'Ketersediaan Pangan Asal Ikan yang Bersumber dari Perikanan Tangkap', '6,47 Juta Ton'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Pengelolaan Perikanan Tangkap yang Berkualitas',
                        [
                            [3, 'Persentase Rekomendasi Kebijakan Bidang Pengelolaan Perikanan Tangkap yang Ditindaklanjuti', '85%'],
                            [4, 'Persentase Isu-Isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 3 D4',
                'Asisten Deputi Pengembangan Perikanan Budidaya',
                [
                    [
                        'SK.1',
                        'Terwujudnya Pengembangan Perikanan Budidaya yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Ketersediaan Pangan Asal Ikan yang Bersumber dari Perikanan Budidaya', '7,15 Juta Ton'],
                            [2, 'Volume Produksi Rumput Laut', '12,22 Juta Ton'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Pengembangan Perikanan Budidaya yang Berkualitas',
                        [
                            [3, 'Persentase Rekomendasi Kebijakan Bidang Pengembangan Perikanan Budidaya yang Ditindaklanjuti', '85%'],
                            [4, 'Persentase Rekomendasi Kebijakan Bidang Pengembangan Perikanan Budidaya yang Ditindaklanjuti', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 4 D4',
                'Asisten Deputi Peningkatan Daya Saing Sumber Daya Maritim',
                [
                    [
                        'SK.1',
                        'Terwujudnya Peningkatan Daya Saing Sumber Daya Maritim yang Mendukung Swasembada Pangan',
                        [
                            [1, 'Volume Produksi Olahan Perikanan', '3,83 Juta Ton'],
                            [2, 'Konsumsi Ikan Masyarakat', '26,85 kg/kapita/tahun'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Peningkatan Daya Saing Sumber Daya Maritim yang Berkualitas',
                        [
                            [3, 'Persentase Rekomendasi Kebijakan Bidang Peningkatan Daya Saing Sumber Daya Maritim yang Ditindaklanjuti', '85%'],
                            [4, 'Persentase Isu-Isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
            [
                'Asdep 5 D4',
                'Asisten Deputi Sarana dan Prasarana Kelautan dan Perikanan',
                [
                    [
                        'SK.1',
                        'Terwujudnya Pengembangan Perikanan Budidaya untuk Mendukung Swasembada Pangan',
                        [
                            [1, 'Volume Produksi Garam', '2,50 Juta Ton'],
                        ]
                    ],
                    [
                        'SK.2',
                        'Terwujudnya Koordinasi, Sinkronisasi, dan Pengendalian Kebijakan Bidang Sarana dan Prasarana Kelautan dan Perikanan yang Berkualitas',
                        [
                            [2, 'Persentase Rekomendasi Kebijakan Bidang Sarana dan Prasarana Kelautan dan Perikanan yang Ditindaklanjuti', '85%'],
                            [3, 'Persentase Isu-Isu Strategis yang Diselesaikan', '85%'],
                        ]
                    ],
                ]
            ],
        ];
    }
}