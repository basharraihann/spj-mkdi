<?php

namespace Database\Seeders;

use App\Models\Disposisi;
use App\Models\DisposisiFeedback;
use App\Models\DisposisiSurat;
use App\Models\Iku;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data contoh disposisi untuk Biro MKDI (surat masuk, undangan, nota dinas) lengkap
 * dengan alurnya: TU -> Eselon II -> staf, sampai laporan tindak lanjut.
 *
 * Jalankan: php artisan db:seed --class=DisposisiSeeder
 *
 * - Tanggal dibuat relatif terhadap hari ini, jadi kalender & "terlambat" selalu kelihatan hidup.
 * - Aman dijalankan berulang: data contoh lama (nomor agenda diawali "CONTOH-") dihapus dulu.
 * - WithoutModelEvents: tidak ada sinkron Google Calendar maupun notifikasi saat seeding.
 * - Tiap surat langsung bertag: 'iku' => nomor IKU Biro MKDI (1-4) atau 'non' (Non-IKU).
 *   Kalau IKU nomor itu belum ada di tahunnya (IkuTahun2026Seeder belum jalan), surat ditandai Non-IKU.
 */
class DisposisiSeeder extends Seeder
{
    use WithoutModelEvents;

    private const PREFIX = 'CONTOH-';

    public function run(): void
    {
        $unit = Unit::where('kode', 'Biro MKDI')->first();
        if (!$unit) {
            $this->command?->warn("Unit 'Biro MKDI' belum ada. Jalankan UnitSeeder dulu.");
            return;
        }

        [$tu, $es2] = $this->pelaku($unit);
        $staf = User::where('unit_id', $unit->id)->where('role', User::ROLE_USER)->orderBy('id')->get()->values();

        if ($staf->count() < 3) {
            $this->command?->warn('Staf di Biro MKDI kurang dari 3. Jalankan UserSeeder dulu.');
            return;
        }

        $hari = Carbon::today();

        DB::transaction(function () use ($unit, $tu, $es2, $staf, $hari) {
            DisposisiSurat::where('nomor_agenda', 'like', self::PREFIX . '%')->delete();

            foreach ($this->daftarSurat() as $i => $s) {
                $terima = $hari->copy()->addDays($s['terima']);
                $kegiatan = isset($s['kegiatan']) ? $hari->copy()->addDays($s['kegiatan']) : null;

                $surat = DisposisiSurat::create([
                    'unit_id' => $unit->id,
                    'nomor_agenda' => self::PREFIX . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'nomor_surat' => $s['nomor'],
                    'tanggal_surat' => $terima->copy()->subDays($s['jarak_surat'] ?? 1),
                    'tanggal_terima' => $terima,
                    'asal_surat' => $s['asal'],
                    'perihal' => $s['perihal'],
                    'isi_ringkas' => $s['isi'] ?? null,
                    'sifat' => $s['sifat'],
                    'jenis' => $s['jenis'],
                    'lampiran' => $s['lampiran'] ?? null,
                    'tanggal_kegiatan' => $kegiatan,
                    'tanggal_selesai' => $kegiatan && isset($s['lama']) ? $kegiatan->copy()->addDays($s['lama']) : null,
                    'waktu_mulai' => $kegiatan ? ($s['mulai'] ?? null) : null,
                    'waktu_selesai' => $kegiatan ? ($s['selesai'] ?? null) : null,
                    'tempat' => $s['tempat'] ?? null,
                    'link_daring' => $s['link'] ?? null,
                    'link_berkas' => 'https://drive.google.com/file/d/contoh-surat-' . ($i + 1) . '/view',
                    'status' => 'proses',
                    'dibuat_oleh' => $tu->id,
                    'created_at' => $terima->copy()->setTime(8, 30),
                    'updated_at' => $terima->copy()->setTime(8, 30),
                ]);

                $this->tagIku($surat, $s['iku'] ?? 'non', $unit, $es2, $terima);
                $this->alur($surat, $s, $tu, $es2, $staf, $i, $terima);
                $surat->perbaruiStatus();
            }
        });

        $this->command?->info('Beres! ' . count($this->daftarSurat()) . ' surat contoh + alur disposisinya sudah masuk.');
        $this->command?->line("  Login TU: {$tu->username} / Eselon II: {$es2->username} (password akun contoh: password)");
    }

    /**
     * Isi tag IKU surat: nomor IKU milik unit pada tahun kegiatan (atau tahun terima), atau Non-IKU.
     * Kolom iku_id/non_iku tidak ada di $fillable, jadi diisi lewat forceFill (sama seperti saat Eselon II memilih IKU).
     */
    private function tagIku(DisposisiSurat $surat, int|string $iku, Unit $unit, User $es2, Carbon $terima): void
    {
        $tahun = (int) ($surat->tanggal_kegiatan ?? $surat->tanggal_terima)->format('Y');
        $ikuId = $iku === 'non' ? null : Iku::where('nomor', $iku)->where('tahun', $tahun)
            ->whereHas('sasaran', fn($q) => $q->where('unit_id', $unit->id))
            ->value('id');

        $surat->forceFill([
            'iku_id' => $ikuId,
            'non_iku' => $ikuId === null,
            'iku_oleh' => $es2->id,
            'iku_at' => $terima->copy()->setTime(9, 20),
        ])->saveQuietly();
    }

    /** Cari TU Unit & Eselon II di Biro MKDI; kalau belum ada, buat akun contoh. */
    private function pelaku(Unit $unit): array
    {
        $cari = fn(string $role) => User::where('unit_id', $unit->id)->where('role', $role)->orderBy('id')->first();

        $tu = $cari(User::ROLE_TU_UNIT) ?? User::firstOrCreate(
            ['username' => 'tu.mkdi'],
            [
                'name' => 'TU Biro MKDI',
                'email' => 'tu.mkdi@example.com',
                'role' => User::ROLE_TU_UNIT,
                'unit_id' => $unit->id,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );

        $es2 = $cari(User::ROLE_ESELON2) ?? User::firstOrCreate(
            ['username' => 'karo.mkdi'],
            [
                'name' => 'Kepala Biro MKDI',
                'email' => 'karo.mkdi@example.com',
                'role' => User::ROLE_ESELON2,
                'unit_id' => $unit->id,
                'email_verified_at' => now(),
                'password' => Hash::make('password'),
            ]
        );

        return [$tu, $es2];
    }

    /**
     * Bentuk alur disposisi sesuai $s['alur']:
     * baru | dibaca | diteruskan | sebagian | selesai
     */
    private function alur(DisposisiSurat $surat, array $s, User $tu, User $es2, $staf, int $i, Carbon $terima): void
    {
        $alur = $s['alur'];
        $jam = fn(int $hari, int $j, int $m = 0) => $terima->copy()->addDays($hari)->setTime($j, $m);
        $batas = isset($s['batas']) ? Carbon::today()->addDays($s['batas']) : null;

        // 1. Permohonan disposisi: TU -> Eselon II (tanpa instruksi)
        $akar = $this->buat([
            'surat_id' => $surat->id,
            'dari_user_id' => $tu->id,
            'kepada_user_id' => $es2->id,
            'instruksi' => [],
            'status' => 'baru',
        ], $jam(0, 8, 35));

        if ($alur === 'baru') {
            return;
        }

        if ($alur === 'dibaca') {
            $akar->forceFill(['status' => 'dibaca', 'dibaca_at' => $jam(0, 10)])->save();
            return;
        }

        // 2. Eselon II meneruskan ke 1-2 staf (bergiliran supaya merata)
        $penerima = collect([$staf[$i % $staf->count()], $staf[($i + 3) % $staf->count()]])
            ->take($s['jumlah_staf'] ?? 1);

        $akar->forceFill([
            'status' => 'diteruskan',
            'dibaca_at' => $jam(0, 9, 15),
            'diteruskan_at' => $jam(0, 9, 30),
            'ikut' => $s['ikut'] ?? false,
        ])->save();

        foreach ($penerima as $n => $p) {
            $anak = $this->buat([
                'surat_id' => $surat->id,
                'parent_id' => $akar->id,
                'dari_user_id' => $es2->id,
                'kepada_user_id' => $p->id,
                'instruksi' => $s['instruksi'],
                'catatan' => $s['catatan'] ?? null,
                'batas_waktu' => $batas,
                'status' => 'baru',
            ], $jam(0, 9, 30));

            $selesai = $alur === 'selesai' || ($alur === 'sebagian' && $n === 0);

            if ($selesai) {
                $anak->forceFill([
                    'status' => 'selesai',
                    'dibaca_at' => $jam(0, 13),
                    'selesai_at' => $jam(1, 15, 45),
                    'laporan' => $s['laporan'] ?? 'Sudah ditindaklanjuti sesuai arahan.',
                    'laporan_link' => $s['laporan_link'] ?? null,
                ])->save();
            } elseif ($alur !== 'diteruskan' || $n > 0) {
                // sudah dibuka, belum selesai
                $anak->forceFill(['status' => 'dibaca', 'dibaca_at' => $jam(0, 14)])->save();
            }
        }

        // Tanggapan singkat supaya tab feedback tidak kosong
        if (!empty($s['feedback'])) {
            DisposisiFeedback::create([
                'surat_id' => $surat->id,
                'disposisi_id' => $akar->id,
                'user_id' => $penerima->first()->id,
                'isi' => $s['feedback'],
            ]);
        }
    }

    private function buat(array $data, Carbon $waktu): Disposisi
    {
        $d = new Disposisi($data);
        $d->created_at = $waktu;
        $d->updated_at = $waktu;
        $d->save();

        return $d;
    }

    /**
     * terima/kegiatan/batas = selisih hari dari hari ini (negatif = lampau).
     */
    private function daftarSurat(): array
    {
        return [
            [
                'jenis' => 'undangan', 'sifat' => 'segera', 'alur' => 'selesai',
                'iku' => 'non', 'nomor' => 'UND-118/D.1/TN.01/11/2026', 'asal' => 'Deputi Bidang Koordinasi Tata Niaga dan Distribusi Pangan',
                'perihal' => 'Undangan Rapat Koordinasi Stabilisasi Harga Beras Menjelang Nataru 2026/2027',
                'isi' => 'Rapat membahas ketersediaan stok dan harga beras di 10 provinsi rawan inflasi menjelang Natal dan Tahun Baru. Mohon membawa data dashboard harga pangan terkini.',
                'terima' => -14, 'kegiatan' => -10, 'mulai' => '09:00', 'selesai' => '12:00',
                'tempat' => 'Ruang Rapat Lt. 3, Gedung Kemenko Pangan',
                'instruksi' => ['hadiri', 'siapkan_bahan'], 'catatan' => 'Siapkan paparan data harga dari dashboard, maksimal 5 slide.',
                'batas' => -11, 'jumlah_staf' => 2, 'ikut' => true,
                'laporan' => 'Sudah hadir dan memaparkan data harga beras 10 provinsi. Notulen rapat terlampir.',
                'laporan_link' => 'https://drive.google.com/file/d/contoh-notulen-nataru/view',
                'feedback' => 'Bahan paparan sudah dikirim ke sekretariat Deputi 1 H-1.',
            ],
            [
                'jenis' => 'surat_masuk', 'sifat' => 'biasa', 'alur' => 'selesai',
                'iku' => 'non', 'nomor' => 'B-2045/SDMO/KP.02/11/2026', 'asal' => 'Biro Sumber Daya Manusia dan Organisasi',
                'perihal' => 'Permintaan Data Pegawai untuk Pemutakhiran SIASN Semester II',
                'isi' => 'Setiap unit diminta mengirimkan data pegawai terbaru (jabatan, pangkat, pendidikan) dalam format Excel terlampir.',
                'lampiran' => '1 berkas (format Excel)', 'terima' => -12,
                'instruksi' => ['tindak_lanjuti'], 'catatan' => 'Koordinasikan dengan kepegawaian, kirim sebelum batas waktu.',
                'batas' => -5,
                'laporan' => 'Data 15 pegawai sudah dikirim via email ke Biro SDMO.',
            ],
            [
                'jenis' => 'nota_dinas', 'sifat' => 'sangat_segera', 'alur' => 'sebagian',
                'iku' => 1, 'nomor' => 'ND-77/KBMN/KU.01/12/2026', 'asal' => 'Biro Keuangan dan BMN',
                'perihal' => 'Percepatan Penyampaian SPJ Perjalanan Dinas Akhir Tahun Anggaran 2026',
                'isi' => 'Seluruh SPJ perjalanan dinas TA 2026 wajib disampaikan paling lambat 19 Desember 2026 untuk keperluan penutupan buku.',
                'terima' => -5, 'jarak_surat' => 0,
                'instruksi' => ['tindak_lanjuti', 'koordinasikan'], 'catatan' => 'Cek semua agenda yang SPJ-nya belum lengkap, laporkan progresnya tiap Jumat.',
                'batas' => 4, 'jumlah_staf' => 2,
                'laporan' => 'SPJ bulan Oktober-November sudah lengkap (23 berkas). Sisa Desember menyusul.',
                'feedback' => 'Masih ada 4 SPJ yang kwitansi hotelnya belum dikumpulkan.',
            ],
            [
                'jenis' => 'undangan', 'sifat' => 'segera', 'alur' => 'diteruskan',
                'iku' => 3, 'nomor' => 'UND-245/BAPANAS/DI.02/12/2026', 'asal' => 'Badan Pangan Nasional',
                'perihal' => 'Undangan Workshop Integrasi Data Neraca Pangan Nasional',
                'isi' => 'Workshop membahas integrasi data neraca pangan antar K/L melalui satu peta data. Peserta diharapkan membawa laptop.',
                'terima' => -3, 'kegiatan' => 2, 'lama' => 1, 'mulai' => '08:30', 'selesai' => '16:00',
                'tempat' => 'Hotel Grand Mercure Kemayoran, Jakarta',
                'instruksi' => ['hadiri'], 'catatan' => 'Wakili Biro, sampaikan progres satu data pangan kita.',
                'batas' => 3, 'jumlah_staf' => 2,
            ],
            [
                'jenis' => 'undangan', 'sifat' => 'biasa', 'alur' => 'diteruskan',
                'iku' => 3, 'nomor' => 'UND-031/KOMINFO/DJAI/12/2026', 'asal' => 'Kementerian Komunikasi dan Digital',
                'perihal' => 'Undangan Sosialisasi Arsitektur SPBE Nasional Tahun 2027 (Daring)',
                'isi' => 'Sosialisasi kebijakan arsitektur SPBE dan penilaian indeks SPBE tahun 2027 bagi seluruh K/L.',
                'terima' => -2, 'kegiatan' => 1, 'mulai' => '13:30', 'selesai' => '15:30',
                'tempat' => 'Daring (Zoom Meeting)', 'link' => 'https://us06web.zoom.us/j/81234567890',
                'instruksi' => ['hadiri', 'untuk_diketahui'],
                'batas' => 1,
            ],
            [
                'jenis' => 'surat_masuk', 'sifat' => 'segera', 'alur' => 'diteruskan',
                'iku' => 2, 'nomor' => 'B-412/SES/PR.03/12/2026', 'asal' => 'Sekretariat Kemenko Pangan',
                'perihal' => 'Penyusunan Laporan Kinerja (LKj) Tahun 2026',
                'isi' => 'Unit diminta menyusun capaian IKU triwulan IV beserta analisis dan bukti dukung untuk bahan LKj Kementerian.',
                'terima' => -8,
                'instruksi' => ['siapkan_bahan', 'pelajari'], 'catatan' => 'Pakai data dari menu Kinerja, tambahkan narasi analisis.',
                'batas' => -1,
            ],
            [
                'jenis' => 'undangan', 'sifat' => 'biasa', 'alur' => 'dibaca',
                'iku' => 'non', 'nomor' => 'UND-77/D.3/KP.04/12/2026', 'asal' => 'Deputi Bidang Koordinasi Keterjangkauan dan Keamanan Pangan',
                'perihal' => 'Undangan Rapat Pembahasan Data Prevalensi Stunting dan Program Makan Bergizi',
                'terima' => -1, 'kegiatan' => 3, 'mulai' => '10:00', 'selesai' => '12:00',
                'tempat' => 'Ruang Rapat Deputi 3, Lt. 5', 'link' => 'https://meet.google.com/abc-defg-hij',
            ],
            [
                'jenis' => 'surat_masuk', 'sifat' => 'rahasia', 'alur' => 'dibaca',
                'iku' => 'non', 'nomor' => 'R-09/WAMENKO/12/2026', 'asal' => 'Wakil Menteri Koordinator Bidang Pangan',
                'perihal' => 'Permintaan Bahan Rapat Terbatas Ketahanan Pangan',
                'isi' => 'Mohon disiapkan ringkasan data produksi dan cadangan pangan pemerintah untuk bahan ratas.',
                'terima' => 0, 'jarak_surat' => 0,
            ],
            [
                'jenis' => 'nota_pimpinan', 'sifat' => 'segera', 'alur' => 'baru',
                'iku' => 3, 'nomor' => 'ND-15/MKDI/PR.01/12/2026', 'asal' => 'Biro Manajemen Kinerja, Data dan Informasi',
                'perihal' => 'Laporan Progres Pengembangan Dashboard Satu Data Pangan',
                'isi' => 'Nota dinas ke pimpinan berisi progres pengembangan dashboard, kendala integrasi data K/L, dan rencana tindak lanjut.',
                'lampiran' => '1 berkas', 'terima' => 0, 'jarak_surat' => 0,
            ],
            [
                'jenis' => 'undangan', 'sifat' => 'biasa', 'alur' => 'baru',
                'iku' => 4, 'nomor' => 'UND-502/BPS/SP.01/12/2026', 'asal' => 'Badan Pusat Statistik',
                'perihal' => 'Undangan Forum Satu Data Indonesia Tingkat Pusat 2026',
                'isi' => 'Forum membahas daftar data prioritas 2027 dan penetapan walidata pendukung di tiap K/L.',
                'terima' => 0, 'kegiatan' => 7, 'lama' => 2, 'mulai' => '08:00', 'selesai' => '17:00',
                'tempat' => 'Gedung BPS, Jl. Dr. Sutomo No. 6-8, Jakarta Pusat',
            ],
            [
                'jenis' => 'surat_masuk', 'sifat' => 'biasa', 'alur' => 'selesai',
                'iku' => 2, 'nomor' => 'B-88/UHM/HM.01/11/2026', 'asal' => 'Biro Umum dan Hubungan Masyarakat',
                'perihal' => 'Permintaan Konten Infografis Capaian Kinerja untuk Media Sosial',
                'terima' => -20,
                'instruksi' => ['siapkan_bahan'], 'catatan' => 'Ambil 3 capaian IKU paling menonjol.',
                'batas' => -15,
                'laporan' => 'Draf infografis sudah dikirim ke Biro UHM dan disetujui.',
                'laporan_link' => 'https://drive.google.com/drive/folders/contoh-infografis',
            ],
            [
                'jenis' => 'nota_dinas', 'sifat' => 'biasa', 'alur' => 'diteruskan',
                'iku' => 3, 'nomor' => 'ND-203/HKS/HK.02/12/2026', 'asal' => 'Biro Hukum dan Kerjasama',
                'perihal' => 'Permintaan Masukan atas Rancangan Perjanjian Kerja Sama Pertukaran Data dengan Kementan',
                'lampiran' => '1 berkas draf PKS', 'terima' => -4,
                'instruksi' => ['pelajari', 'untuk_diketahui'], 'catatan' => 'Fokus ke pasal keamanan dan kepemilikan data.',
                'batas' => 6,
            ],
        ];
    }
}
