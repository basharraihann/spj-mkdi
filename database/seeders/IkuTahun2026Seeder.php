<?php

namespace Database\Seeders;

use App\Models\Iku;
use App\Models\SasaranKegiatan;
use Illuminate\Database\Seeder;

/** Target Kinerja 2026 Biro Manajemen Kinerja, Data, dan Informasi. php artisan db:seed --class=IkuTahun2026Seeder */
class IkuTahun2026Seeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['SK.1', 'Terwujudnya Layanan Perencanaan Program, Kegiatan dan Anggaran Kementerian Koordinator Bidang Pangan yang Lincah, Kolaboratif, dan Akuntabel',
                1, 'Persentase Penyelesaian Dokumen Program dan Anggaran Tepat Waktu', '100%'],
            ['SK.2', 'Meningkatnya Implementasi Pelaksanaan Sistem Akuntabilitas Kinerja Kementerian Koordinator Bidang Pangan',
                2, 'Nilai SAKIP', 'B'],
            ['SK.3', 'Terselenggaranya Pelayanan Data, Sistem Informasi dan TIK',
                3, 'Persentase Pemenuhan Variabel Penilaian Sistem Pemerintahan Berbasis Elektronik (SPBE)', '80%'],
            ['SK.4', 'Terwujudnya Pengelolaan Reformasi Birokrasi Kementerian Koordinator Bidang Pangan',
                4, 'Persentase Capaian Indeks Reformasi Birokrasi (a. Indeks Perencanaan Pembangunan, b. Tingkat Kematangan Penyelenggaraan Statistik Sektoral, c. Indeks Kualitas Kebijakan)', '70%'],
        ];

        foreach ($data as $i => [$kode, $sk, $nomor, $iku, $target]) {
            $s = SasaranKegiatan::updateOrCreate(['tahun' => 2026, 'kode' => $kode], ['nama' => $sk, 'urutan' => $i + 1, 'aktif' => true]);
            Iku::updateOrCreate(['tahun' => 2026, 'nomor' => $nomor], [
                'sasaran_id' => $s->id, 'nama' => $iku, 'target' => $target, 'urutan' => $nomor, 'aktif' => true,
            ]);
        }
    }
}
