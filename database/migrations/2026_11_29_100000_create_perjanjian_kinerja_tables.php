<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Modul Perjanjian Kinerja (Persuratan).
 *
 * pejabat            : data pejabat (nama tanpa gelar + jabatan) untuk dipilih di form PK.
 *                      Diisi awal dari Data_Pejabat.xlsx (40 baris) HANYA kalau tabel masih kosong.
 * perjanjian_kinerja : dokumen PK. Nama & jabatan disimpan sebagai salinan teks (snapshot),
 *                      jadi PK lama tidak ikut berubah kalau data pejabat diubah.
 *                      sasaran  = [{kode, uraian, indikator: [{uraian, target}]}]
 *                      kegiatan = [{uraian, anggaran}]
 *
 * Hanya MEMBUAT tabel baru, tidak mengubah tabel lain.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('pejabat')) {
            Schema::create('pejabat', function (Blueprint $t) {
                $t->id();
                $t->string('nama');
                $t->string('jabatan');
                $t->unsignedInteger('urutan')->default(0);
                $t->timestamps();

                $t->index('urutan');
            });
        }

        if (DB::table('pejabat')->count() === 0) {
            $now = now();
            $rows = [];
            foreach ($this->dataAwal() as $i => [$nama, $jabatan]) {
                $rows[] = [
                    'nama' => $nama,
                    'jabatan' => $jabatan,
                    'urutan' => $i + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('pejabat')->insert($rows);
        }

        if (!Schema::hasTable('perjanjian_kinerja')) {
            Schema::create('perjanjian_kinerja', function (Blueprint $t) {
                $t->id();
                $t->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $t->unsignedSmallInteger('tahun');
                $t->string('judul_jabatan');                   // baris ke-2 judul, mis. "Sekretaris Kementerian Koordinator Bidang Pangan"

                $t->foreignId('pihak1_pejabat_id')->nullable()->constrained('pejabat')->nullOnDelete();
                $t->string('pihak1_nama');
                $t->string('pihak1_jabatan');

                $t->foreignId('pihak2_pejabat_id')->nullable()->constrained('pejabat')->nullOnDelete();
                $t->string('pihak2_nama');
                $t->string('pihak2_jabatan');

                $t->string('tempat', 100)->default('Jakarta');
                $t->string('tanggal', 100)->nullable();       // teks bebas, mis. "Januari 2026" atau "2 Januari 2026"

                $t->json('sasaran')->nullable();
                $t->json('kegiatan')->nullable();

                $t->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();

                $t->index(['unit_id', 'tahun']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('perjanjian_kinerja');
        Schema::dropIfExists('pejabat');
    }

    /** Isi awal dari Data_Pejabat.xlsx (nama tanpa gelar). */
    private function dataAwal(): array
    {
        return [
            ['Zulkifli Hasan', 'Menteri Koordinator Bidang Pangan'],
            ['Hanif Faisol Nurofiq', 'Wakil Menteri Koordinator (Wamenko) Bidang Pangan'],
            ['Bara Krishna Hasibuan', 'Staf Ahli Bidang Transformasi Digital dan Hubungan Antar Lembaga'],
            ['Prayudi Syamsuri', 'Staf Ahli Bidang Manajemen Konektivitas'],
            ['Sugeng Santoso', 'Staf Ahli Bidang Ekonomi Maritim'],
            ['Reni Sutaryo', 'Inspektur'],
            ['Kasan', 'Plt. Sekretaris Kementerian Koordinator'],
            ['Achmad Murman', 'Kepala Biro Manajemen Kinerja, Data dan Informasi'],
            ['Erwana Firdaous', 'Kepala Biro Hukum dan Kerja Sama'],
            ['M Akbar Rahmaturrahim', 'Kepala Biro Sumber Daya Manusia dan Organisasi'],
            ['Gunawan', 'Kepala Biro Umum dan Hubungan Masyarakat'],
            ['Ronny Salomo Maresa', 'Kepala Biro Keuangan dan BMN'],
            ['Tatang Yuliono', 'Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan'],
            ['Devid Yohannis Muhammad', 'Sekretaris Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan'],
            ['Lorenta P.K. Siahaan', 'Asisten Deputi Tata Niaga Perdagangan Pangan Luar Negeri'],
            ['Santi Setiastuti', 'Asisten Deputi Tata Niaga Perdagangan Pangan Dalam Negeri'],
            ['Mohamad Siradj Parwito', 'Asisten Deputi Stabilisasi Harga Pangan'],
            ['Ridky Irfan Wirautama', 'Asisten Deputi Logistik Pangan Dalam Negeri'],
            ['Muhamad Mawardi', 'Asisten Deputi Sistem Distribusi Pangan'],
            ['Widiastuti', 'Deputi Bidang Koordinasi Usaha Pangan dan Pertanian'],
            ['Karsan', 'Sekretaris Deputi Bidang Koordinasi Usaha Pangan dan Pertanian'],
            ['Kus Prisetihadi', 'Asisten Deputi Peningkatan Daya Saing Produk Tanaman Pangan'],
            ['Silvi Charlote Sumanti', 'Asisten Deputi Peningkatan Daya Saing Produk Pertanian'],
            ['Bona Kusuma', 'Asisten Deputi Pengelolaan Sarana dan Prasarana Produksi Pertanian'],
            ['Radian Bagiyono', 'Asisten Deputi Peningkatan Daya Saing Produk Perkebunan & Hortikultura'],
            ['Harimurti', 'Asisten Deputi Peningkatan Daya Saing Produk Peternakan'],
            ['Nani Hendiarti', 'Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan'],
            ['Dirhansyah Conbul', 'Sekretaris Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan'],
            ['Mochamad Saleh Nugrahadi', 'Asisten Deputi Cadangan Pangan dan Bantuan Pangan'],
            ['Sugeng Harmono', 'Asisten Deputi Pengelolaan Hutan Berkelanjutan'],
            ['Sabbat Christian Jannes', 'Asisten Deputi Keamanan dan Mutu Pangan dan Gizi'],
            ['Rofi Alhanif', 'Asisten Deputi Ekonomi Sirkuler dan Dampak Lingkungan'],
            ['Fajar Nuradi', 'Asisten Deputi Produksi Pangan dan Perubahan Iklim'],
            ['Dandy Satria Iswara', 'Deputi Bidang Koordinasi Sumber Daya Maritim'],
            ['Muh. Rasman Manafi', 'Sekretaris Deputi Bidang Koordinasi Sumber Daya Maritim'],
            ['Yogi Yanuar', 'Asisten Deputi Pengelolaan Kelautan dan Ruang Laut'],
            ['Rumaksono', 'Asisten Deputi Pengelolaan Perikanan Tangkap'],
            ['Cahyadi Rasyid', 'Asisten Deputi Pengembangan Perikanan Budidaya'],
            ['Yanti Permatasari', 'Asisten Deputi Peningkatan Daya Saing Sumber Daya Maritim'],
            ['Leni Rosylin', 'Asisten Deputi Sarana dan Prasarana Kelautan dan Perikanan'],
        ];
    }
};
