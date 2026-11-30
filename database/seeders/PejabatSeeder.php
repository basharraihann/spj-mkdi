<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data pejabat + unit jabatannya. Jalankan SETELAH UnitSeeder:
 *   php artisan db:seed --class=UnitSeeder
 *   php artisan db:seed --class=PejabatSeeder
 *
 * Aman dijalankan ulang. Pejabat dikenali lewat JABATAN:
 * - sudah ada  : hanya unit_id yang diisi. Nama tidak ditimpa (nama bisa saja sudah diperbarui di menu Data Pejabat).
 * - belum ada  : dibuat baru.
 */
class PejabatSeeder extends Seeder
{
    public function run(): void
    {
        // [nama tanpa gelar, jabatan, kode unit]
        $data = [
            ['Zulkifli Hasan', 'Menteri Koordinator Bidang Pangan', 'Menko'],
            ['Hanif Faisol Nurofiq', 'Wakil Menteri Koordinator (Wamenko) Bidang Pangan', 'Wamenko'],
            ['Bara Krishna Hasibuan', 'Staf Ahli Bidang Transformasi Digital dan Hubungan Antar Lembaga', 'Sahli Transformasi'],
            ['Prayudi Syamsuri', 'Staf Ahli Bidang Manajemen Konektivitas', 'Sahli Manajemen'],
            ['Sugeng Santoso', 'Staf Ahli Bidang Ekonomi Maritim', 'Sahli Ekonomi'],
            ['Reni Sutaryo', 'Inspektur', 'Inspektorat'],
            ['Kasan', 'Plt. Sekretaris Kementerian Koordinator', 'Setmenko'],
            ['Achmad Murman', 'Kepala Biro Manajemen Kinerja, Data dan Informasi', 'Biro MKDI'],
            ['Erwana Firdaous', 'Kepala Biro Hukum dan Kerja Sama', 'Biro HKS'],
            ['M Akbar Rahmaturrahim', 'Kepala Biro Sumber Daya Manusia dan Organisasi', 'Biro SDMO'],
            ['Gunawan', 'Kepala Biro Umum dan Hubungan Masyarakat', 'Biro UHM'],
            ['Ronny Salomo Maresa', 'Kepala Biro Keuangan dan BMN', 'Biro KBMN'],

            ['Tatang Yuliono', 'Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan', 'Deputi 1'],
            ['Devid Yohannis Muhammad', 'Sekretaris Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan', 'Sesdep D1'],
            ['Lorenta P.K. Siahaan', 'Asisten Deputi Tata Niaga Perdagangan Pangan Luar Negeri', 'Asdep 1 D1'],
            ['Santi Setiastuti', 'Asisten Deputi Tata Niaga Perdagangan Pangan Dalam Negeri', 'Asdep 2 D1'],
            ['Mohamad Siradj Parwito', 'Asisten Deputi Stabilisasi Harga Pangan', 'Asdep 3 D1'],
            ['Ridky Irfan Wirautama', 'Asisten Deputi Logistik Pangan Dalam Negeri', 'Asdep 4 D1'],
            ['Muhamad Mawardi', 'Asisten Deputi Sistem Distribusi Pangan', 'Asdep 5 D1'],

            ['Widiastuti', 'Deputi Bidang Koordinasi Usaha Pangan dan Pertanian', 'Deputi 2'],
            ['Karsan', 'Sekretaris Deputi Bidang Koordinasi Usaha Pangan dan Pertanian', 'Sesdep D2'],
            ['Kus Prisetihadi', 'Asisten Deputi Peningkatan Daya Saing Produk Tanaman Pangan', 'Asdep 1 D2'],
            ['Silvi Charlote Sumanti', 'Asisten Deputi Peningkatan Daya Saing Produk Pertanian', 'Asdep 2 D2'],
            ['Bona Kusuma', 'Asisten Deputi Pengelolaan Sarana dan Prasarana Produksi Pertanian', 'Asdep 3 D2'],
            ['Radian Bagiyono', 'Asisten Deputi Peningkatan Daya Saing Produk Perkebunan & Hortikultura', 'Asdep 4 D2'],
            ['Harimurti', 'Asisten Deputi Peningkatan Daya Saing Produk Peternakan', 'Asdep 5 D2'],

            ['Nani Hendiarti', 'Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan', 'Deputi 3'],
            ['Dirhansyah Conbul', 'Sekretaris Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan', 'Sesdep D3'],
            ['Mochamad Saleh Nugrahadi', 'Asisten Deputi Cadangan Pangan dan Bantuan Pangan', 'Asdep 1 D3'],
            ['Sugeng Harmono', 'Asisten Deputi Pengelolaan Hutan Berkelanjutan', 'Asdep 2 D3'],
            ['Sabbat Christian Jannes', 'Asisten Deputi Keamanan dan Mutu Pangan dan Gizi', 'Asdep 3 D3'],
            ['Rofi Alhanif', 'Asisten Deputi Ekonomi Sirkuler dan Dampak Lingkungan', 'Asdep 4 D3'],
            ['Fajar Nuradi', 'Asisten Deputi Produksi Pangan dan Perubahan Iklim', 'Asdep 5 D3'],

            ['Dandy Satria Iswara', 'Deputi Bidang Koordinasi Sumber Daya Maritim', 'Deputi 4'],
            ['Muh. Rasman Manafi', 'Sekretaris Deputi Bidang Koordinasi Sumber Daya Maritim', 'Sesdep D4'],
            ['Yogi Yanuar', 'Asisten Deputi Pengelolaan Kelautan dan Ruang Laut', 'Asdep 1 D4'],
            ['Rumaksono', 'Asisten Deputi Pengelolaan Perikanan Tangkap', 'Asdep 2 D4'],
            ['Cahyadi Rasyid', 'Asisten Deputi Pengembangan Perikanan Budidaya', 'Asdep 3 D4'],
            ['Yanti Permatasari', 'Asisten Deputi Peningkatan Daya Saing Sumber Daya Maritim', 'Asdep 4 D4'],
            ['Leni Rosylin', 'Asisten Deputi Sarana dan Prasarana Kelautan dan Perikanan', 'Asdep 5 D4'],
        ];

        $unit = DB::table('units')->pluck('id', 'kode');
        $now = now();
        $baru = $dihubungkan = 0;
        $tanpaUnit = [];

        DB::transaction(function () use ($data, $unit, $now, &$baru, &$dihubungkan, &$tanpaUnit) {
            $urutan = (int) DB::table('pejabat')->max('urutan');

            foreach ($data as [$nama, $jabatan, $kode]) {
                $unitId = $unit[$kode] ?? null;
                if (!$unitId) {
                    $tanpaUnit[] = $kode;
                }

                $ada = DB::table('pejabat')->where('jabatan', $jabatan)->first();

                if ($ada) {
                    if ($unitId && (int) $ada->unit_id !== (int) $unitId) {
                        DB::table('pejabat')->where('id', $ada->id)->update(['unit_id' => $unitId, 'updated_at' => $now]);
                        $dihubungkan++;
                    }
                    continue;
                }

                DB::table('pejabat')->insert([
                    'unit_id' => $unitId,
                    'nama' => $nama,
                    'jabatan' => $jabatan,
                    'urutan' => ++$urutan,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $baru++;
            }
        });

        $this->command?->info("Pejabat: {$baru} baru, {$dihubungkan} dihubungkan ke unit.");
        if ($tanpaUnit) {
            $this->command?->warn('Unit tidak ditemukan (jalankan UnitSeeder dulu): ' . implode(', ', array_unique($tanpaUnit)));
        }
    }
}
