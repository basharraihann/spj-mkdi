<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['kode' => 'Biro MKDI', 'nama' => 'Biro Manajemen Kinerja Data dan Informasi'],
            ['kode' => 'Biro HKS', 'nama' => 'Biro Hukum dan Kerjasama'],
            ['kode' => 'Biro SDMO', 'nama' => 'Biro Sumber Daya Manusia dan Organisasi'],
            ['kode' => 'Biro UHM', 'nama' => 'Biro Umum dan Hubungan Masyarakat'],
            ['kode' => 'Biro KBMN', 'nama' => 'Biro Keuangan dan BMN'],
            ['kode' => 'Deputi 1', 'nama' => 'Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan'],
            ['kode' => 'Deputi 2', 'nama' => 'Deputi Bidang Koordinasi Usaha Pangan dan Pertanian'],
            ['kode' => 'Deputi 3', 'nama' => 'Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan'],
            ['kode' => 'Deputi 4', 'nama' => 'Deputi Bidang Koordinasi Sumber Daya Maritim'],
            ['kode' => 'Wamenko', 'nama' => 'Wakil Menteri Koordinator Bidang Pangan'],
        ];

        // Struktur bertingkat. Urutan baris = urutan tampil; induk HARUS ditulis sebelum anaknya.
        // [kode, nama (dipakai hanya bila unit belum ada), jenis, kode induk]
        $struktur = [
            ['Menko', 'Menteri Koordinator Bidang Pangan', 'menteri', null],
            ['Wamenko', 'Wakil Menteri Koordinator Bidang Pangan', 'wakil_menteri', 'Menko'],

            ['Sahli Transformasi', 'Staf Ahli Bidang Transformasi Digital dan Hubungan Antar Lembaga', 'staf_ahli', 'Menko'],
            ['Sahli Manajemen', 'Staf Ahli Bidang Manajemen Konektivitas', 'staf_ahli', 'Menko'],
            ['Sahli Ekonomi', 'Staf Ahli Bidang Ekonomi Maritim', 'staf_ahli', 'Menko'],

            ['Inspektorat', 'Inspektorat', 'inspektorat', 'Menko'],

            ['Setmenko', 'Sekretariat Kementerian Koordinator', 'sekretariat', 'Menko'],
            ['Biro MKDI', 'Biro Manajemen Kinerja Data dan Informasi', 'biro', 'Setmenko'],
            ['Biro HKS', 'Biro Hukum dan Kerjasama', 'biro', 'Setmenko'],
            ['Biro SDMO', 'Biro Sumber Daya Manusia dan Organisasi', 'biro', 'Setmenko'],
            ['Biro UHM', 'Biro Umum dan Hubungan Masyarakat', 'biro', 'Setmenko'],
            ['Biro KBMN', 'Biro Keuangan dan BMN', 'biro', 'Setmenko'],

            ['Deputi 1', 'Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan', 'deputi', 'Menko'],
            ['Sesdep D1', 'Sekretaris Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan', 'sesdep', 'Deputi 1'],
            ['Asdep 1 D1', 'Asisten Deputi Tata Niaga Perdagangan Pangan Luar Negeri', 'asdep', 'Deputi 1'],
            ['Asdep 2 D1', 'Asisten Deputi Tata Niaga Perdagangan Pangan Dalam Negeri', 'asdep', 'Deputi 1'],
            ['Asdep 3 D1', 'Asisten Deputi Stabilisasi Harga Pangan', 'asdep', 'Deputi 1'],
            ['Asdep 4 D1', 'Asisten Deputi Logistik Pangan Dalam Negeri', 'asdep', 'Deputi 1'],
            ['Asdep 5 D1', 'Asisten Deputi Sistem Distribusi Pangan', 'asdep', 'Deputi 1'],

            ['Deputi 2', 'Deputi Bidang Koordinasi Usaha Pangan dan Pertanian', 'deputi', 'Menko'],
            ['Sesdep D2', 'Sekretaris Deputi Bidang Koordinasi Usaha Pangan dan Pertanian', 'sesdep', 'Deputi 2'],
            ['Asdep 1 D2', 'Asisten Deputi Peningkatan Daya Saing Produk Tanaman Pangan', 'asdep', 'Deputi 2'],
            ['Asdep 2 D2', 'Asisten Deputi Peningkatan Daya Saing Produk Pertanian', 'asdep', 'Deputi 2'],
            ['Asdep 3 D2', 'Asisten Deputi Pengelolaan Sarana dan Prasarana Produksi Pertanian', 'asdep', 'Deputi 2'],
            ['Asdep 4 D2', 'Asisten Deputi Peningkatan Daya Saing Produk Perkebunan & Hortikultura', 'asdep', 'Deputi 2'],
            ['Asdep 5 D2', 'Asisten Deputi Peningkatan Daya Saing Produk Peternakan', 'asdep', 'Deputi 2'],

            ['Deputi 3', 'Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan', 'deputi', 'Menko'],
            ['Sesdep D3', 'Sekretaris Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan', 'sesdep', 'Deputi 3'],
            ['Asdep 1 D3', 'Asisten Deputi Cadangan Pangan dan Bantuan Pangan', 'asdep', 'Deputi 3'],
            ['Asdep 2 D3', 'Asisten Deputi Pengelolaan Hutan Berkelanjutan', 'asdep', 'Deputi 3'],
            ['Asdep 3 D3', 'Asisten Deputi Keamanan dan Mutu Pangan dan Gizi', 'asdep', 'Deputi 3'],
            ['Asdep 4 D3', 'Asisten Deputi Ekonomi Sirkuler dan Dampak Lingkungan', 'asdep', 'Deputi 3'],
            ['Asdep 5 D3', 'Asisten Deputi Produksi Pangan dan Perubahan Iklim', 'asdep', 'Deputi 3'],

            ['Deputi 4', 'Deputi Bidang Koordinasi Sumber Daya Maritim', 'deputi', 'Menko'],
            ['Sesdep D4', 'Sekretaris Deputi Bidang Koordinasi Sumber Daya Maritim', 'sesdep', 'Deputi 4'],
            ['Asdep 1 D4', 'Asisten Deputi Pengelolaan Kelautan dan Ruang Laut', 'asdep', 'Deputi 4'],
            ['Asdep 2 D4', 'Asisten Deputi Pengelolaan Perikanan Tangkap', 'asdep', 'Deputi 4'],
            ['Asdep 3 D4', 'Asisten Deputi Pengembangan Perikanan Budidaya', 'asdep', 'Deputi 4'],
            ['Asdep 4 D4', 'Asisten Deputi Peningkatan Daya Saing Sumber Daya Maritim', 'asdep', 'Deputi 4'],
            ['Asdep 5 D4', 'Asisten Deputi Sarana dan Prasarana Kelautan dan Perikanan', 'asdep', 'Deputi 4'],
        ];

        DB::transaction(function () use ($units, $struktur) {
            // 1. Gabungkan duplikat MKDI: pertahankan unit lama (id 1),
            //    pindahkan semua referensi dari duplikat, lalu hapus duplikatnya.
            $lama = Unit::where('kode', 'MKDI')->first();
            $dupe = Unit::where('kode', 'Biro MKDI')->first();

            if ($lama && $dupe && $lama->id !== $dupe->id) {
                foreach (['users', 'agendas', 'memo_entries', 'nominatif_entries'] as $table) {
                    DB::table($table)
                        ->where('unit_id', $dupe->id)
                        ->update(['unit_id' => $lama->id]);
                }
                $dupe->delete();
            }

            // 2. Samakan kode lama ke format baru (id tetap)
            Unit::where('kode', 'MKDI')->update(['kode' => 'Biro MKDI']);
            Unit::where('kode', 'KEU')->update(['kode' => 'Biro KBMN']);

            // 3. Upsert sepuluh unit awal berdasarkan kode
            foreach ($units as $unit) {
                Unit::updateOrCreate(
                    ['kode' => $unit['kode']],
                    ['nama' => $unit['nama']]
                );
            }

            // 4. Struktur bertingkat. Unit dikenali lewat kode. Unit yang SUDAH ADA hanya diberi induk,
            //    jenis, dan urutan: id, kode, dan namanya tidak diubah. Hanya unit baru yang dibuat.
            $id = [];
            $path = [];
            foreach ($struktur as $i => [$kode, $nama, $jenis, $induk]) {
                $unit = Unit::firstOrNew(['kode' => $kode]);
                if (!$unit->exists) {
                    $unit->nama = $nama;
                }
                $unit->jenis = $jenis;
                $unit->urutan = $i + 1;
                $unit->parent_id = $induk ? $id[$induk] : null;
                $unit->save();

                $id[$kode] = $unit->id;
                $path[$kode] = ($induk ? $path[$induk] : '/') . $unit->id . '/';
                Unit::whereKey($unit->id)->update(['path' => $path[$kode]]);
            }
        });
    }
}