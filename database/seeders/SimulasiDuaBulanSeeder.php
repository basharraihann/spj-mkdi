<?php

namespace Database\Seeders;

use App\Models\Disposisi;
use App\Models\DisposisiSurat;
use App\Models\SuratTugas as SuratTugasModel;
use App\Services\MemoPengajuanService;
use App\Services\MemoTahapService;
use App\Services\NomorMemoService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Simulasi aplikasi yang sudah dipakai sekitar 2 bulan (61 hari ke belakang sampai hari ini).
 *
 * Isinya: surat masuk + alur disposisi, agenda perjalanan dinas + surat tugas + memo PNS/Non PNS,
 * memo mandiri (Biro MKDI dan beberapa unit lain), nominatif honorarium, dan seluruh perjalanan
 * memo di Keuangan (kirim, verifikasi SPK, input SAKTI, verifikasi PPK, OTP, SP2D, dikembalikan,
 * pengajuan pengembalian, posisi berkas fisik).
 *
 * Cara kerja:
 * - Jam aplikasi dimundurkan (Carbon::setTestNow) ke tiap kejadian, lalu aksi memo dijalankan
 *   lewat service asli (MemoTahapService, MemoPengajuanService). Jadi tahap, log status, log
 *   verifikasi, dan timestamp konsisten dengan yang dibuat aplikasi sungguhan.
 * - Hanya hari kerja (Senin-Jumat), jam 08.00-16.30. Kejadian setelah "sekarang" tidak dijalankan,
 *   jadi memo terbaru wajar masih di tengah jalan.
 * - Acak tapi tetap: seed acak tetap, hasil sama tiap dijalankan.
 * - Data asli tidak disentuh. Semua id yang dibuat dicatat di storage/app/private/seed-simulasi.json;
 *   saat dijalankan ulang, hanya baris di catatan itu yang dihapus dulu.
 * - WithoutModelEvents: tidak ada notifikasi atau sinkron Google Calendar.
 *
 * Memo diproses oleh TU Sekretariat yang cakupannya meliputi unit memo (keu.mkdi untuk Biro MKDI,
 * keu.sesdepN untuk unit di Deputi N; cadangan: admin). Memo unit lain dibuat operator unitnya (op.*).
 *
 * Prasyarat: UnitSeeder, UserSeeder, PegawaiSeeder, IkuTahun2026Seeder, MAK (mak_options) dan
 * pemetaan anggaran sudah terisi.
 *
 * Jalankan: php artisan db:seed --class=SimulasiDuaBulanSeeder
 */
class SimulasiDuaBulanSeeder extends Seeder
{
    use WithoutModelEvents;

    private const CATATAN = 'seed-simulasi.json';

    private const LAMA_HARI = 61;

    /** Dipakai saat uji coba: jangan tulis/baca file catatan. */
    public static bool $tanpaCatatan = false;

    private Carbon $sekarang;

    private array $dibuat = [
        'memo_entries' => [], 'agendas' => [], 'surat_tugas' => [], 'disposisi_surat' => [],
        'nominatif_entries' => [], 'memo_keys' => [],
    ];

    private int $nomor;

    private object $unit;

    private object $tu;

    private object $es2;

    private object $keu;

    private $staf;

    private $pegawai;

    private array $ikuUnit = [];

    private array $makUnit = [];

    private array $suratKegiatan = [];

    /** unit_id => akun TU Sekretariat yang memegang unit itu */
    private array $keuUnit = [];

    /** unit_id => akun operator (staf) unit itu */
    private array $operatorUnit = [];

    private array $statistik = ['kirim' => 0, 'sakti' => 0, 'sp2d' => 0, 'kembali' => 0, 'batal' => 0, 'pengajuan' => 0];

    public function run(): void
    {
        mt_srand(20261212);
        $this->sekarang = Carbon::now();
        // Data contoh tidak perlu membanjiri lonceng TU Sekretariat
        \App\Support\NotifikasiMemo::$nonaktif = true;

        if (!$this->siapkanPelaku()) {
            return;
        }

        try {
            $this->bersihkanLama();

            DB::transaction(function () {
                $this->nomor = NomorMemoService::nomorTerbesar();

                $awal = $this->sekarang->copy()->subDays(self::LAMA_HARI)->startOfDay();
                $antrean = [];

                // 1. Rencana harian: surat masuk, memo mandiri, agenda perdin
                for ($d = $awal->copy(); $d->lte($this->sekarang); $d->addDay()) {
                    if ($d->isWeekend()) {
                        continue;
                    }
                    $jumlahSurat = $this->acak([0, 1, 1, 1, 2, 2, 3]);
                    for ($i = 0; $i < $jumlahSurat; $i++) {
                        $antrean[] = ['surat', $this->jam($d, 8, 11)];
                    }
                    $jumlahMemo = $this->acak([0, 1, 1, 1, 2, 2]);
                    for ($i = 0; $i < $jumlahMemo; $i++) {
                        $antrean[] = ['memo', $this->jam($d, 9, 16)];
                    }
                    if (mt_rand(1, 100) <= 38) {
                        $antrean[] = ['agenda', $this->jam($d, 9, 15)];
                    }
                    if (mt_rand(1, 100) <= 45) {
                        $antrean[] = ['memo_lain', $this->jam($d, 9, 16)];
                    }
                }

                usort($antrean, fn($a, $b) => $a[1] <=> $b[1]);

                foreach ($antrean as [$jenis, $waktu]) {
                    if ($waktu->gt($this->sekarang)) {
                        continue;
                    }
                    match ($jenis) {
                        'surat' => $this->buatSurat($waktu),
                        'memo' => $this->buatMemoMkdi($waktu),
                        'memo_lain' => $this->buatMemoUnitLain($waktu),
                        'agenda' => $this->buatAgenda($waktu),
                    };
                }
            });
        } finally {
            Carbon::setTestNow();
        }

        $this->simpanCatatan();

        $s = $this->statistik;
        $this->command?->info('Beres! Simulasi 2 bulan sudah masuk:');
        $this->command?->line(sprintf(
            '  %d surat masuk, %d agenda perdin (+ surat tugas), %d memo mandiri, %d nominatif',
            count($this->dibuat['disposisi_surat']), count($this->dibuat['agendas']),
            count($this->dibuat['memo_entries']), count($this->dibuat['nominatif_entries'])
        ));
        $this->command?->line(sprintf(
            '  Alur memo: %d dikirim, %d input SAKTI, %d SP2D, %d dikembalikan, %d batal, %d pengajuan pengembalian',
            $s['kirim'], $s['sakti'], $s['sp2d'], $s['kembali'], $s['batal'], $s['pengajuan']
        ));
    }

    // ===================================================================
    // Persiapan
    // ===================================================================

    private function siapkanPelaku(): bool
    {
        $this->unit = DB::table('units')->where('kode', 'Biro MKDI')->first();
        if (!$this->unit) {
            $this->command?->error("Unit 'Biro MKDI' belum ada. Jalankan UnitSeeder dulu.");

            return false;
        }

        $users = DB::table('users')->where('unit_id', $this->unit->id)->get();
        $this->tu = $users->firstWhere('role', 'tu_unit');
        $this->es2 = $users->firstWhere('role', 'eselon2');
        // Cadangan bila unit belum punya TU Sekretariat: admin
        $this->keu = DB::table('users')->whereIn('role', ['admin', 'super_admin'])->orderBy('id')->first();
        foreach (\App\Models\User::where('role', 'tu_sekretariat')->orderBy('id')->get() as $tu) {
            foreach ($tu->unitCakupan() ?? [] as $uid) {
                $this->keuUnit[$uid] ??= (object) ['id' => $tu->id, 'name' => $tu->name];
            }
        }
        foreach (DB::table('users')->where('role', 'user')->orderBy('id')->get() as $op) {
            $this->operatorUnit[$op->unit_id] ??= $op;
        }
        if (!isset($this->keuUnit[$this->unit->id])) {
            $this->command?->warn('Belum ada TU Sekretariat untuk Biro MKDI (jalankan UserSeeder). Memo diproses admin.');
        }
        $this->staf = $users->where('role', 'user')->values();
        $this->pegawai = DB::table('pegawai')->orderBy('id')->get();

        if (!$this->tu || !$this->es2 || !$this->keu || $this->staf->count() < 3 || $this->pegawai->isEmpty()) {
            $this->command?->error('Butuh TU Unit, Eselon II, admin, minimal 3 staf di Biro MKDI, dan data pegawai.');

            return false;
        }

        // IKU per unit (tahun berjalan)
        $tahun = $this->sekarang->year;
        DB::table('iku')->join('sasaran_kegiatan as s', 's.id', '=', 'iku.sasaran_id')
            ->where('iku.tahun', $tahun)->get(['iku.id', 's.unit_id'])
            ->each(function ($r) {
                $this->ikuUnit[$r->unit_id][] = $r->id;
            });

        // MAK per unit dari pemetaan anggaran (keg.ro), cadangan: semua MAK aktif
        $semuaMak = DB::table('mak_options')->pluck('mak')->all();
        if (!$semuaMak) {
            $this->command?->warn('Nomor MAK (mak_options) masih kosong. Upload data anggaran / sinkron MAK dulu, simulasi dilewati.');

            return false;
        }
        $idUnit = DB::table('units')->get(['id', 'kode'])->mapWithKeys(fn($u) => [strtolower($u->kode) => $u->id]);
        foreach (DB::table('anggaran_pemetaan')->get() as $p) {
            $unit = $idUnit[strtolower(trim((string) $p->unit))] ?? null;
            if (!$unit) {
                continue;
            }
            $awalan = preg_replace('/^[A-Z]+\./', '', (string) $p->keg_kode) . '.' . $p->ro_kode . (filled($p->komp_kode) ? '.' . $p->komp_kode : '');
            foreach ($semuaMak as $m) {
                if (str_starts_with($m, $awalan)) {
                    $this->makUnit[$unit][] = $m;
                }
            }
        }
        foreach ($this->makUnit as $u => $daftar) {
            $this->makUnit[$u] = array_values(array_unique($daftar));
        }
        $this->makUnit[0] = $semuaMak;

        return true;
    }

    // ===================================================================
    // Surat masuk + disposisi
    // ===================================================================

    private function buatSurat(Carbon $terima): void
    {
        Carbon::setTestNow($terima);
        $t = $this->acak($this->templatSurat());
        $no = count($this->dibuat['disposisi_surat']) + 1;
        $kegiatan = null;
        if (in_array($t['jenis'], ['undangan', 'nota_dinas'], true)) {
            $kegiatan = $this->tambahKerja($terima, mt_rand(2, 9));
        }

        $surat = DisposisiSurat::create([
            'unit_id' => $this->unit->id,
            'nomor_agenda' => 'AG-' . $terima->format('m') . '-' . str_pad((string) $no, 3, '0', STR_PAD_LEFT),
            'nomor_surat' => sprintf($t['nomor'], mt_rand(40, 980), $terima->format('m')) . '/' . $terima->year,
            'tanggal_surat' => $this->tambahKerja($terima, -mt_rand(1, 3))->toDateString(),
            'tanggal_terima' => $terima->toDateString(),
            'asal_surat' => $t['asal'],
            'perihal' => $t['perihal'],
            'isi_ringkas' => $t['isi'],
            'sifat' => $this->acak(['biasa', 'biasa', 'biasa', 'segera', 'segera', 'sangat_segera']),
            'jenis' => $t['jenis'],
            'tanggal_kegiatan' => $kegiatan?->toDateString(),
            'waktu_mulai' => $kegiatan ? $this->acak(['08:30', '09:00', '10:00', '13:00', '13:30']) : null,
            'waktu_selesai' => $kegiatan ? $this->acak(['12:00', '15:00', '16:00']) : null,
            'tempat' => $kegiatan ? $this->acak($this->tempatRapat()) : null,
            'link_daring' => $kegiatan && mt_rand(1, 100) <= 30 ? 'https://zoom.us/j/' . mt_rand(8000000000, 9999999999) : null,
            'link_berkas' => 'https://drive.google.com/file/d/sim-' . $terima->format('Ymd') . '-' . $no . '/view',
            'status' => 'proses',
            'dibuat_oleh' => $this->tu->id,
        ]);
        $this->dibuat['disposisi_surat'][] = $surat->id;

        // Tag IKU oleh Eselon II
        $iku = $this->ikuUnit[$this->unit->id] ?? [];
        $pakaiIku = $iku && mt_rand(1, 100) <= 70;
        $surat->forceFill([
            'iku_id' => $pakaiIku ? $this->acak($iku) : null,
            'non_iku' => !$pakaiIku,
            'iku_oleh' => $this->es2->id,
            'iku_at' => $this->batasi($terima->copy()->addMinutes(mt_rand(30, 180))),
        ])->saveQuietly();

        if ($kegiatan) {
            $this->suratKegiatan[] = ['id' => $surat->id, 'tanggal' => $kegiatan, 'perihal' => $t['perihal'], 'iku' => $surat->iku_id];
        }

        $terakhir = $this->alurDisposisi($surat, $terima, $t);
        // selesai_at surat = saat disposisi terakhir selesai
        Carbon::setTestNow($terakhir ?? $terima);
        $surat->perbaruiStatus();
    }

    private function alurDisposisi(DisposisiSurat $surat, Carbon $terima, array $t): ?Carbon
    {
        $terakhir = null;
        $akar = $this->disposisi($surat->id, null, $this->tu->id, $this->es2->id, [], $terima->copy()->addMinutes(5));

        // Eselon II membaca
        $baca = $terima->copy()->addMinutes(mt_rand(20, 300));
        if (!$this->terjadi($baca)) {
            return null;
        }
        $akar->forceFill(['status' => 'dibaca', 'dibaca_at' => $baca])->saveQuietly();

        // Eselon II meneruskan ke 1-2 staf
        $terus = $baca->copy()->addMinutes(mt_rand(5, 90));
        if (!$this->terjadi($terus) || mt_rand(1, 100) <= 4) {
            return null;
        }
        $akar->forceFill(['status' => 'diteruskan', 'diteruskan_at' => $terus, 'ikut' => mt_rand(1, 100) <= 25])->saveQuietly();

        $penerima = $this->staf->shuffle()->take(mt_rand(1, 100) <= 35 ? 2 : 1);
        $batas = $this->tambahKerja($terima, mt_rand(2, 7));

        foreach ($penerima as $p) {
            $anak = $this->disposisi($surat->id, $akar->id, $this->es2->id, $p->id, $t['instruksi'], $terus, $batas, $t['catatan'] ?? null);

            $dibaca = $terus->copy()->addMinutes(mt_rand(10, 60 * 26));
            if (!$this->terjadi($dibaca)) {
                continue;
            }
            $anak->forceFill(['status' => 'dibaca', 'dibaca_at' => $dibaca])->saveQuietly();

            $selesai = $this->jam($this->tambahKerja($dibaca, mt_rand(0, 6)), 10, 16);
            if (!$this->terjadi($selesai) || mt_rand(1, 100) <= 8) {
                continue;
            }
            $anak->forceFill([
                'status' => 'selesai',
                'selesai_at' => $selesai,
                'selesai_oleh_id' => $p->id,
                'updated_at' => $selesai,
                'laporan' => $this->acak($this->laporan()),
                'laporan_link' => mt_rand(1, 100) <= 40 ? 'https://drive.google.com/file/d/laporan-' . $surat->id . '-' . $p->id . '/view' : null,
            ])->saveQuietly();
            $terakhir = $terakhir && $terakhir->gt($selesai) ? $terakhir : $selesai;

            if (mt_rand(1, 100) <= 30) {
                DB::table('disposisi_feedback')->insert([
                    'surat_id' => $surat->id,
                    'disposisi_id' => $anak->id,
                    'user_id' => $this->es2->id,
                    'isi' => $this->acak(['Terima kasih, sudah sesuai.', 'Oke, lanjutkan koordinasinya ya.', 'Tolong ringkasannya dikirim ke grup juga.', 'Mantap, notulennya saya baca.']),
                    'created_at' => $this->batasi($selesai->copy()->addMinutes(mt_rand(30, 240))),
                    'updated_at' => $this->batasi($selesai->copy()->addMinutes(mt_rand(30, 240))),
                ]);
            }
        }

        return $terakhir;
    }

    private function disposisi(int $surat, ?int $parent, int $dari, int $kepada, array $instruksi, Carbon $waktu, ?Carbon $batas = null, ?string $catatan = null): Disposisi
    {
        $d = new Disposisi();
        $d->forceFill([
            'surat_id' => $surat,
            'parent_id' => $parent,
            'dari_user_id' => $dari,
            'kepada_user_id' => $kepada,
            'instruksi' => $instruksi,
            'catatan' => $catatan,
            'batas_waktu' => $batas?->toDateString(),
            'status' => 'baru',
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ])->saveQuietly();

        return $d;
    }

    // ===================================================================
    // Memo mandiri
    // ===================================================================

    private function buatMemoMkdi(Carbon $waktu): void
    {
        $jenis = $this->acak(['konsumsi', 'konsumsi', 'konsumsi', 'honorarium', 'honorarium', 'atk', 'seminar_kit', 'sewa_ruangan', 'fullday_meeting', 'fullboard_meeting']);
        $pembuat = $this->staf->random();
        $depan = strtolower(strtok((string) $pembuat->name, ' '));
        $pic = $this->pegawai->first(fn($p) => str_starts_with(strtolower($p->nama), $depan)) ?? $this->pegawai->whereNull('role_penandatangan')->random();

        // 45%: kegiatan dari undangan/nota dinas yang tanggalnya dekat
        $surat = collect($this->suratKegiatan)
            ->filter(fn($s) => $s['tanggal']->between($waktu->copy()->subDays(10), $waktu->copy()->addDays(10)))
            ->values();
        $s = $surat->isNotEmpty() && mt_rand(1, 100) <= 45 ? $surat->random() : null;
        $uraian = $s ? $this->uraianDariSurat($jenis, $s['perihal']) : $this->acak($this->uraianMkdi()[$jenis]);

        $iku = $this->ikuUnit[$this->unit->id] ?? [];
        $r = mt_rand(1, 100);
        $ikuId = $s['iku'] ?? null;
        if (!$s) {
            $ikuId = $iku && $r <= 70 ? $this->acak($iku) : null;
        }
        $nonIku = !$ikuId && $r <= 90;

        $id = $this->simpanMemo($this->unit->id, $jenis, $waktu, $uraian, $this->nominal($jenis), [
            'pic_id' => $pic->id ?? null,
            'ppk_id' => $this->pegawai->firstWhere('role_penandatangan', 'PPK')->id ?? null,
            'bendahara_id' => $this->pegawai->firstWhere('role_penandatangan', 'Bendahara')->id ?? null,
            'penanggung_jawab_id' => $this->pegawai->firstWhere('role_penandatangan', 'Penanggung Jawab Kegiatan')->id ?? null,
            'petugas_verifikasi_id' => $this->pegawai->firstWhere('role_penandatangan', 'Petugas Verifikasi')->id ?? null,
            'surat_id' => $s['id'] ?? null,
            'iku_id' => $ikuId,
            'non_iku' => $nonIku,
            'iku_alasan' => $nonIku ? 'Kegiatan dukungan manajemen' : null,
            'perlu_nominatif' => $jenis === 'honorarium',
        ]);

        if ($jenis === 'honorarium') {
            $this->buatNominatif($id, $waktu, $uraian);
        }

        $this->alurMemo('entry-' . $id, $waktu, $pembuat->id);
    }

    private function buatMemoUnitLain(Carbon $waktu): void
    {
        $unitIds = array_values(array_filter(array_keys($this->makUnit), fn($u) => $u && $u !== $this->unit->id));
        if (!$unitIds) {
            return;
        }
        $unitId = $this->acak($unitIds);
        $kode = DB::table('units')->where('id', $unitId)->value('kode');
        $jenis = $this->acak(['konsumsi', 'konsumsi', 'honorarium', 'fullday_meeting', 'fullboard_meeting', 'sewa_ruangan', 'atk']);
        $uraian = $this->acak($this->uraianUmum()[$jenis]) . ' ' . $kode;
        $iku = $this->ikuUnit[$unitId] ?? [];
        $ikuId = $iku && mt_rand(1, 100) <= 65 ? $this->acak($iku) : null;

        $id = $this->simpanMemo($unitId, $jenis, $waktu, $uraian, $this->nominal($jenis), [
            'iku_id' => $ikuId,
            'non_iku' => !$ikuId,
        ]);

        $operator = $this->operatorUnit[$unitId] ?? null;
        $this->alurMemo('entry-' . $id, $waktu, $operator->id ?? $this->keuangan('entry-' . $id)->id);
    }

    private function simpanMemo(int $unitId, string $jenis, Carbon $waktu, string $uraian, int $nominal, array $lain): int
    {
        Carbon::setTestNow($waktu);
        $this->nomor++;
        $id = DB::table('memo_entries')->insertGetId([
            'unit_id' => $unitId,
            'nomor_urut' => $this->nomor,
            'nomor_memo' => "{$this->nomor}.KU.00.00/{$waktu->year}",
            'jenis_memo' => $jenis,
            'tipe_pembayaran' => 'ls',
            'tanggal_memo' => $waktu->toDateString(),
            'uraian_kegiatan' => $uraian,
            'mak' => $this->mak($unitId, $jenis),
            'nominal' => $nominal,
            'status_anggaran' => 'outstanding',
            'is_legacy' => false,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ] + $lain);
        $this->dibuat['memo_entries'][] = $id;
        $this->dibuat['memo_keys'][] = 'entry-' . $id;

        return $id;
    }

    private function buatNominatif(int $memoId, Carbon $waktu, string $uraian): void
    {
        $entry = DB::table('nominatif_entries')->insertGetId([
            'unit_id' => $this->unit->id,
            'memo_entry_id' => $memoId,
            'uraian_kegiatan' => $uraian,
            'tanggal' => $waktu->toDateString(),
            'provinsi' => 'DKI Jakarta',
            'kota' => 'Kota Jakarta Pusat',
            'ppk_id' => $this->pegawai->firstWhere('role_penandatangan', 'PPK')->id ?? null,
            'bendahara_id' => $this->pegawai->firstWhere('role_penandatangan', 'Bendahara')->id ?? null,
            'penanggung_jawab_id' => $this->pegawai->firstWhere('role_penandatangan', 'Penanggung Jawab Kegiatan')->id ?? null,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);
        $this->dibuat['nominatif_entries'][] = $entry;

        $narsum = collect($this->narasumber())->shuffle()->take(mt_rand(1, 3))->values();
        foreach ($narsum as $i => $n) {
            DB::table('nominatif_peserta')->insert([
                'nominatif_entry_id' => $entry,
                'urutan' => $i + 1,
                'nama' => $n[0],
                'instansi' => $n[1],
                'golongan' => $n[2],
                'jabatan' => $n[3],
                'sebagai' => 'Narasumber',
                'honor' => $n[2] === 'IV' ? 1700000 : 1400000,
                'oj' => mt_rand(1, 2),
                'pajak_persen' => $n[2] === 'IV' ? 15 : ($n[2] === '-' ? 6 : 5),
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }

        $total = DB::table('nominatif_peserta')->where('nominatif_entry_id', $entry)->sum(DB::raw('honor * oj'));
        DB::table('memo_entries')->where('id', $memoId)->update(['nominal' => (int) $total]);
    }

    // ===================================================================
    // Agenda perjalanan dinas + surat tugas
    // ===================================================================

    private function buatAgenda(Carbon $waktu): void
    {
        Carbon::setTestNow($waktu);
        $kota = $this->acak($this->kota());
        $lama = $this->acak([2, 3, 3, 3, 4]);
        $mulai = $this->tambahKerja($waktu, mt_rand(3, 8));
        $selesai = $mulai->copy()->addDays($lama - 1);

        $pns = $this->pegawai->where('status_kepegawaian', 'PNS')->whereNotIn('role_penandatangan', ['Bendahara'])->shuffle()->take(mt_rand(1, 2));
        $nonPns = mt_rand(1, 100) <= 70 ? $this->pegawai->where('status_kepegawaian', 'Non PNS')->shuffle()->take(mt_rand(1, 2)) : collect();
        $peserta = $pns->concat($nonPns)->values();

        $surat = collect($this->suratKegiatan)->filter(fn($s) => $s['tanggal']->between($waktu->copy()->subDays(5), $waktu->copy()->addDays(10)))->values();
        $s = $surat->isNotEmpty() && mt_rand(1, 100) <= 40 ? $surat->random() : null;
        $topik = $this->acak($this->topikPerdin());
        $uraian = $topik . ' di ' . $kota[0];

        // Surat tugas
        $kepala = $this->pegawai->firstWhere('role_penandatangan', 'Penanggung Jawab Kegiatan') ?? $this->pegawai->first();
        $noSt = mt_rand(1, 100) <= 15 ? '${nomor_naskah}' : 'B-' . mt_rand(100, 999) . '/SET.M.PANGAN/MKDI/KP.01.01/' . $waktu->format('m') . '/' . $waktu->year;
        $stId = DB::table('surat_tugas')->insertGetId([
            'unit_id' => $this->unit->id,
            'disposisi_surat_id' => $s['id'] ?? null,
            'nomor' => $noSt,
            'tanggal_surat' => $waktu->toDateString(),
            'tempat_ttd' => 'Jakarta',
            'kegiatan' => $uraian,
            'tempat' => $kota[0],
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'dasar' => json_encode([SuratTugasModel::dasarDipa($waktu->year), $s ? 'Surat ' . DB::table('disposisi_surat')->where('id', $s['id'])->value('asal_surat') . ' perihal ' . $s['perihal'] : 'Rencana kerja Biro Manajemen Kinerja, Data dan Informasi Tahun ' . $waktu->year, 'Peraturan Menteri Keuangan tentang Standar Biaya Masukan Tahun Anggaran ' . $waktu->year]),
            'penandatangan_jabatan' => 'Kepala Biro Manajemen Kinerja, Data dan Informasi',
            'penandatangan_nama' => $kepala->nama,
            'penandatangan_pegawai_id' => $kepala->id,
            'dibuat_oleh' => $this->tu->id,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);
        $this->dibuat['surat_tugas'][] = $stId;
        foreach ($peserta as $i => $p) {
            DB::table('surat_tugas_peserta')->insert([
                'surat_tugas_id' => $stId,
                'pegawai_id' => $p->id,
                'nama' => $p->nama,
                'nip' => $p->nip ?? null,
                'golongan' => $p->golongan ?? null,
                'jabatan' => $p->jabatan ?? null,
                'tanggal_mulai' => $mulai->toDateString(),
                'tanggal_selesai' => $selesai->toDateString(),
                'urutan' => $i + 1,
            ]);
        }

        // Biaya per peserta
        $biaya = [];
        foreach ($peserta as $p) {
            $tiket = $this->bulat(mt_rand($kota[1], $kota[1] + 1500000));
            $hotel = ($lama - 1) * $this->bulat(mt_rand(650000, 1100000));
            $biaya[$p->id] = [
                'tiket' => $tiket,
                'hotel' => $hotel,
                'transportasi_darat' => 300000,
                'lama_hari' => $lama,
                'hari_dinas_biasa' => $lama,
                'rate_dinas_biasa' => $kota[2],
                'lumpsum' => $lama * $kota[2],
            ];
        }
        $total = fn($ps) => (int) $ps->sum(fn($p) => $biaya[$p->id]['tiket'] + $biaya[$p->id]['hotel'] + 300000 + $biaya[$p->id]['lumpsum']);

        $nomorPns = $nomorNon = null;
        if ($pns->isNotEmpty()) {
            $this->nomor++;
            $nomorPns = "{$this->nomor}.KU.00.00/{$waktu->year}";
        }
        if ($nonPns->isNotEmpty()) {
            $this->nomor++;
            $nomorNon = "{$this->nomor}.KU.00.00/{$waktu->year}";
        }

        $mak = $this->mak($this->unit->id, 'perdin');
        $parts = explode('.', $mak);
        $iku = $this->ikuUnit[$this->unit->id] ?? [];
        $ikuId = $s['iku'] ?? ($iku && mt_rand(1, 100) <= 75 ? $this->acak($iku) : null);
        $pic = $peserta->first();
        $makRow = DB::table('mak_options')->where('mak', $mak)->first();

        $agendaId = DB::table('agendas')->insertGetId([
            'unit_id' => $this->unit->id,
            'nomor_st' => $noSt,
            'uraian_kegiatan' => $uraian,
            'jenis_perdin' => 'luar_kota',
            'tujuan' => $kota[0],
            'kota_tujuan' => $kota[0],
            'alat_angkut' => 'udara',
            'tipe_pembayaran' => 'ls',
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_selesai' => $selesai->toDateString(),
            'status' => 'approved',
            'komponen_biaya' => json_encode(['tiket', 'hotel', 'transportasi_darat', 'lumpsum']),
            'jenis_uang_harian' => json_encode(['uh_biasa']),
            'tujuan_memo' => 'Pejabat Pembuat Komitmen',
            'perihal_memo' => 'Permintaan Pembayaran Langsung (LS) Perjalanan Dinas',
            'nomor_memo_pns' => $nomorPns,
            'nomor_memo_non_pns' => $nomorNon,
            'uraian_memo_pns' => $nomorPns ? 'Sehubungan dengan perjalanan dinas ASN dalam rangka ' . $uraian : null,
            'uraian_memo_non_pns' => $nomorNon ? 'Sehubungan dengan perjalanan dinas Non ASN dalam rangka ' . $uraian : null,
            'kode_giat' => implode('.', array_slice($parts, 0, 3)),
            'uraian_giat' => $makRow->uraian_giat ?? null,
            'kode_komponen' => $parts[3] ?? null,
            'uraian_komponen' => $makRow->uraian_komponen ?? null,
            'kode_akun_ap' => $parts[4] ?? null,
            'uraian_akun_ap' => $makRow->uraian_akun_ap ?? null,
            'kode_belanja' => $parts[5] ?? null,
            'uraian_belanja' => $makRow->uraian_belanja ?? null,
            'pic_id' => $pic->id,
            'ppk_id' => $this->pegawai->firstWhere('role_penandatangan', 'PPK')->id ?? null,
            'bendahara_id' => $this->pegawai->firstWhere('role_penandatangan', 'Bendahara')->id ?? null,
            'penanggung_jawab_id' => $kepala->id,
            'petugas_verifikasi_id' => $this->pegawai->firstWhere('role_penandatangan', 'Petugas Verifikasi')->id ?? null,
            'mak' => $mak,
            'anggaran_at' => $waktu,
            'dari_memo' => 'Pejabat Pembuat Komitmen ' . $this->unit->nama,
            'nominal_memo_pns' => $pns->isNotEmpty() ? $total($pns) : null,
            'nominal_memo_non_pns' => $nonPns->isNotEmpty() ? $total($nonPns) : null,
            'status_pns' => 'outstanding',
            'status_non_pns' => 'outstanding',
            'is_legacy' => false,
            'surat_id' => $s['id'] ?? null,
            'iku_id' => $ikuId,
            'non_iku' => !$ikuId,
            'surat_tugas_id' => $stId,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);
        $this->dibuat['agendas'][] = $agendaId;

        foreach ($peserta as $p) {
            DB::table('agenda_pegawai')->insert([
                'agenda_id' => $agendaId,
                'pegawai_id' => $p->id,
                'tanggal_mulai' => $mulai->toDateString(),
                'tanggal_selesai' => $selesai->toDateString(),
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ] + $biaya[$p->id]);
        }

        $pembuat = $this->staf->random()->id;
        // Memo perdin biasanya dikirim setelah agenda selesai (pertanggungjawaban LS)
        $mulaiAlur = $this->jam($this->tambahKerja($selesai, mt_rand(1, 3)), 9, 15);
        if ($nomorPns) {
            $this->dibuat['memo_keys'][] = "agenda-{$agendaId}-pns";
            $this->alurMemo("agenda-{$agendaId}-pns", $mulaiAlur, $pembuat, false);
        }
        if ($nomorNon) {
            $this->dibuat['memo_keys'][] = "agenda-{$agendaId}-non_pns";
            $this->alurMemo("agenda-{$agendaId}-non_pns", $mulaiAlur->copy()->addMinutes(mt_rand(5, 40)), $pembuat, false);
        }
    }

    // ===================================================================
    // Alur memo di Keuangan (lewat service asli)
    // ===================================================================

    private function alurMemo(string $key, Carbon $t, int $pembuat, bool $bolehBatal = true): void
    {
        // Diproses TU Sekretariat yang cakupannya meliputi unit memo (Biro: TU-nya sendiri; Asdep: TU Sesdep)
        $keu = $this->keuangan($key);

        // Batal sebelum dikirim
        if ($bolehBatal && mt_rand(1, 100) <= 4) {
            $t = $this->jam($this->tambahKerja($t, mt_rand(1, 4)), 9, 16);
            if ($this->di($t)) {
                MemoTahapService::ubahStatusManual($key, 'batal', null, $this->acak(['Kegiatan dibatalkan pimpinan', 'Kegiatan digabung dengan memo lain', 'Jadwal kegiatan diundur ke tahun depan']), $pembuat);
                $this->statistik['batal']++;
            }

            return;
        }

        // Memo yang baru dibuat beberapa hari terakhir sebagian masih draft di unit
        if ($bolehBatal && $t->gt($this->tambahKerja($this->sekarang, -4)) && mt_rand(1, 100) <= 45) {
            return;
        }

        $percobaan = 0;
        while ($percobaan++ < 3) {
            // 1. Unit kirim ke Keuangan
            $t = $this->jam($this->tambahKerja($t, mt_rand(0, 2)), 9, 16);
            if (!$this->di($t)) {
                return;
            }
            MemoTahapService::kirim($key, $pembuat);
            $this->statistik['kirim']++;
            $this->berkas($key, 'Tim Keuangan', $t->copy()->addMinutes(mt_rand(30, 200)), $keu->name);

            // 2. Verifikasi SPK (K2)
            $t = $this->jam($this->tambahKerja($t, mt_rand(1, 2)), 8, 15);
            if (!$this->di($t)) {
                return;
            }
            if ($percobaan === 1 && mt_rand(1, 100) <= 9) {
                MemoTahapService::verifikasi($key, 'K2', false, $this->acak($this->alasanTolak()), $keu->id);
                $this->statistik['kembali']++;
                $this->berkas($key, 'Unit', $t->copy()->addMinutes(mt_rand(20, 120)), $keu->name);
                $t = $this->tambahKerja($t, mt_rand(1, 3));
                continue;
            }
            MemoTahapService::verifikasi($key, 'K2', true, null, $keu->id);

            // 3. Input SAKTI
            $t = $this->jam($this->tambahKerja($t, mt_rand(1, 3)), 9, 16);
            if (!$this->di($t)) {
                return;
            }
            $dok = mt_rand(1, 100) <= 75 ? 'SPP' : 'SPBY';
            MemoTahapService::inputSakti($key, $t->toDateString(), $keu->id, $dok, str_pad((string) mt_rand(1, 999), 5, '0', STR_PAD_LEFT) . ($dok === 'SPP' ? 'T' : 'B'));
            $this->statistik['sakti']++;

            // Sesekali unit minta memonya dikembalikan
            if ($percobaan === 1 && mt_rand(1, 100) <= 5) {
                $ajukan = $this->jam($this->tambahKerja($t, 1), 9, 11);
                if (!$this->di($ajukan)) {
                    return;
                }
                $pid = MemoPengajuanService::ajukan($key, $this->acak(['Nominal salah input, mau dikoreksi', 'Ada peserta yang batal berangkat', 'MAK-nya keliru, harus pindah akun']), $pembuat);
                $this->statistik['pengajuan']++;
                $putus = $ajukan->copy()->addHours(mt_rand(2, 5));
                if (!$this->di($putus)) {
                    return;
                }
                $setuju = mt_rand(0, 1) === 1;
                MemoPengajuanService::putuskan($pid, $setuju, $setuju ? 'Silakan dikoreksi lalu kirim ulang.' : 'Sudah terlanjur proses SPP, koreksi lewat ralat saja.', $keu->id);
                if ($setuju) {
                    $this->statistik['kembali']++;
                    $this->berkas($key, 'Unit', $putus->copy()->addMinutes(30), $keu->name);
                    $t = $this->tambahKerja($putus, mt_rand(1, 2));
                    continue;
                }
                $t = $putus;
            }

            // 4. Verifikasi PPK (K3)
            $t = $this->jam($this->tambahKerja($t, mt_rand(1, 2)), 8, 15);
            if (!$this->di($t)) {
                return;
            }
            if ($percobaan === 1 && mt_rand(1, 100) <= 5) {
                MemoTahapService::verifikasi($key, 'K3', false, $this->acak($this->alasanTolak()), $keu->id);
                $this->statistik['kembali']++;
                $this->berkas($key, 'Unit', $t->copy()->addMinutes(mt_rand(20, 120)), $keu->name);
                $t = $this->tambahKerja($t, mt_rand(1, 3));
                continue;
            }
            MemoTahapService::verifikasi($key, 'K3', true, null, $keu->id);

            // 5. OTP PPK selesai -> PPSPM
            $t = $this->jam($this->tambahKerja($t, mt_rand(0, 2)), 10, 16);
            if (!$this->di($t)) {
                return;
            }
            MemoTahapService::selesaiOtp($key);
            $this->berkas($key, 'PPSPM', $t->copy()->addMinutes(mt_rand(10, 90)), $keu->name);

            // 6. SP2D terbit
            $t = $this->jam($this->tambahKerja($t, mt_rand(2, 6)), 9, 16);
            if (!$this->di($t)) {
                return;
            }
            MemoTahapService::ubahStatusManual($key, 'sp2d', $t->toDateString(), null, $keu->id);
            $this->statistik['sp2d']++;

            return;
        }
    }

    /** Akun Keuangan (TU Sekretariat) yang memegang unit memo ini; cadangan: admin. */
    private function keuangan(string $key): object
    {
        [$tipe, $id] = \App\Services\MemoStatusService::parse($key);
        $unit = DB::table($tipe === 'entry' ? 'memo_entries' : 'agendas')->where('id', $id)->value('unit_id');

        return $this->keuUnit[$unit] ?? $this->keu;
    }

    private function berkas(string $key, string $posisi, Carbon $waktu, string $oleh): void
    {
        if ($waktu->gt($this->sekarang)) {
            return;
        }
        DB::table('memo_berkas_fisik')->insert([
            'memo_key' => $key,
            'posisi' => $posisi,
            'oleh' => $oleh,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);
    }

    // ===================================================================
    // Bersih-bersih & catatan
    // ===================================================================

    private function bersihkanLama(): void
    {
        if (self::$tanpaCatatan || !Storage::disk('local')->exists(self::CATATAN)) {
            return;
        }
        $c = json_decode(Storage::disk('local')->get(self::CATATAN), true) ?: [];

        DB::transaction(function () use ($c) {
            $keys = $c['memo_keys'] ?? [];
            if ($keys) {
                MemoTahapService::hapusJejak($keys);
                DB::table('memo_berkas_fisik')->whereIn('memo_key', $keys)->delete();
            }
            $surat = $c['disposisi_surat'] ?? [];
            DB::table('disposisi_feedback')->whereIn('surat_id', $surat)->delete();
            DB::table('disposisi')->whereIn('surat_id', $surat)->delete();
            DB::table('disposisi_surat')->whereIn('id', $surat)->delete();

            $nom = $c['nominatif_entries'] ?? [];
            DB::table('nominatif_peserta')->whereIn('nominatif_entry_id', $nom)->delete();
            DB::table('nominatif_items')->whereIn('nominatif_entry_id', $nom)->delete();
            DB::table('nominatif_entries')->whereIn('id', $nom)->delete();

            $ag = $c['agendas'] ?? [];
            DB::table('agenda_pegawai')->whereIn('agenda_id', $ag)->delete();
            DB::table('agendas')->whereIn('id', $ag)->delete();

            $st = $c['surat_tugas'] ?? [];
            DB::table('surat_tugas_peserta')->whereIn('surat_tugas_id', $st)->delete();
            DB::table('surat_tugas')->whereIn('id', $st)->delete();

            DB::table('memo_entries')->whereIn('id', $c['memo_entries'] ?? [])->delete();
        });

        Storage::disk('local')->delete(self::CATATAN);
        $this->command?->line('  Data simulasi sebelumnya sudah dibersihkan dulu.');
    }

    private function simpanCatatan(): void
    {
        if (!self::$tanpaCatatan) {
            Storage::disk('local')->put(self::CATATAN, json_encode($this->dibuat));
        }
    }

    // ===================================================================
    // Bantuan waktu & acak
    // ===================================================================

    /** Pindahkan jam aplikasi ke $t kalau $t sudah lewat; false kalau masih di masa depan. */
    private function di(Carbon $t): bool
    {
        if ($t->gt($this->sekarang)) {
            return false;
        }
        Carbon::setTestNow($t);

        return true;
    }

    private function terjadi(Carbon $t): bool
    {
        return $t->lte($this->sekarang);
    }

    private function batasi(Carbon $t): Carbon
    {
        return $t->gt($this->sekarang) ? $this->sekarang->copy() : $t;
    }

    private function tambahKerja(Carbon $t, int $hari): Carbon
    {
        $h = $t->copy();
        $langkah = $hari >= 0 ? 1 : -1;
        for ($i = 0; $i < abs($hari); $i++) {
            do {
                $h->addDays($langkah);
            } while ($h->isWeekend());
        }
        while ($h->isWeekend()) {
            $h->addDay();
        }

        return $h;
    }

    private function jam(Carbon $hari, int $dari, int $sampai): Carbon
    {
        return $hari->copy()->setTime(mt_rand($dari, $sampai - 1), mt_rand(0, 59), mt_rand(0, 59));
    }

    private function acak(array $pilihan)
    {
        return $pilihan[mt_rand(0, count($pilihan) - 1)];
    }

    private function bulat(int $n): int
    {
        return (int) (round($n / 50000) * 50000);
    }

    private function nominal(string $jenis): int
    {
        [$min, $max] = match ($jenis) {
            'konsumsi' => [1500000, 12000000],
            'honorarium' => [1400000, 6000000],
            'atk' => [2000000, 8000000],
            'seminar_kit' => [3000000, 10000000],
            'sewa_ruangan' => [5000000, 15000000],
            'fullday_meeting' => [12000000, 35000000],
            'fullboard_meeting' => [30000000, 85000000],
            default => [2000000, 10000000],
        };

        return $this->bulat(mt_rand($min, $max));
    }

    private function mak(int $unitId, string $jenis): string
    {
        $akhiran = match ($jenis) {
            'perdin' => ['524111'],
            'honorarium' => ['522151'],
            'fullday_meeting', 'fullboard_meeting' => ['524114', '524113', '521211'],
            'sewa_ruangan' => ['522141', '521211'],
            default => ['521211'],
        };
        foreach ([$this->makUnit[$unitId] ?? [], $this->makUnit[0]] as $daftar) {
            foreach ($akhiran as $a) {
                $cocok = array_values(array_filter($daftar, fn($m) => str_ends_with($m, $a)));
                if ($cocok) {
                    return $this->acak($cocok);
                }
            }
        }

        return $this->acak($this->makUnit[0]);
    }

    private function uraianDariSurat(string $jenis, string $perihal): string
    {
        $topik = preg_replace('/^(Undangan|Permohonan|Nota Dinas|Penyampaian)\s+/i', '', $perihal);

        return match ($jenis) {
            'konsumsi' => 'Konsumsi ' . lcfirst($topik),
            'honorarium' => 'Honorarium narasumber ' . lcfirst($topik),
            'sewa_ruangan' => 'Sewa ruangan ' . lcfirst($topik),
            'fullday_meeting', 'fullboard_meeting' => 'Paket meeting ' . lcfirst($topik),
            default => 'Kebutuhan ' . lcfirst($topik),
        };
    }

    // ===================================================================
    // Bahan cerita
    // ===================================================================

    private function templatSurat(): array
    {
        $tl = ['tindak_lanjuti'];

        return [
            ['jenis' => 'undangan', 'nomor' => 'UND-%d/D.1/TN.01/%s', 'asal' => 'Deputi Bidang Koordinasi Ketersediaan dan Stabilisasi Pangan', 'perihal' => 'Undangan Rapat Koordinasi Neraca Komoditas Pangan Strategis', 'isi' => 'Pembahasan proyeksi neraca beras, jagung, dan kedelai sampai akhir tahun. Mohon menyiapkan data terbaru.', 'instruksi' => ['hadiri', 'siapkan_bahan']],
            ['jenis' => 'undangan', 'nomor' => 'UND-%d/D.2/PP.02/%s', 'asal' => 'Deputi Bidang Koordinasi Usaha Pangan dan Pertanian', 'perihal' => 'Undangan Rapat Penyusunan Laporan Kinerja Triwulan IV', 'isi' => 'Penyelarasan capaian IKU antarunit sebelum laporan kinerja triwulan IV disampaikan.', 'instruksi' => ['hadiri', 'koordinasikan']],
            ['jenis' => 'undangan', 'nomor' => 'B-%d/SES/RN.01/%s', 'asal' => 'Sekretaris Kementerian Koordinator Bidang Pangan', 'perihal' => 'Undangan Rapat Pimpinan Evaluasi Realisasi Anggaran', 'isi' => 'Evaluasi serapan anggaran per unit dan langkah percepatan sampai akhir tahun anggaran.', 'instruksi' => ['hadiri', 'siapkan_bahan']],
            ['jenis' => 'undangan', 'nomor' => 'UND-%d/BPS/DI.03/%s', 'asal' => 'Badan Pusat Statistik', 'perihal' => 'Undangan Forum Satu Data Pangan Nasional', 'isi' => 'Forum walidata dan produsen data membahas standar data harga dan produksi pangan.', 'instruksi' => ['hadiri']],
            ['jenis' => 'undangan', 'nomor' => 'UND-%d/BAPANAS/TI.01/%s', 'asal' => 'Badan Pangan Nasional', 'perihal' => 'Undangan Workshop Integrasi Dashboard Harga Pangan', 'isi' => 'Integrasi API panel harga pangan ke dashboard Kemenko Pangan.', 'instruksi' => ['hadiri', 'koordinasikan']],
            ['jenis' => 'undangan', 'nomor' => 'UND-%d/KEMENPANRB/RB.02/%s', 'asal' => 'Kementerian PANRB', 'perihal' => 'Undangan Sosialisasi Evaluasi SAKIP dan Reformasi Birokrasi', 'isi' => 'Sosialisasi instrumen evaluasi SAKIP tahun berjalan bagi biro perencanaan.', 'instruksi' => ['hadiri', 'pelajari']],
            ['jenis' => 'undangan', 'nomor' => 'UND-%d/D.3/PG.01/%s', 'asal' => 'Deputi Bidang Koordinasi Keamanan Pangan dan Gizi', 'perihal' => 'Undangan Rapat Pemutakhiran Data Program Makan Bergizi', 'isi' => 'Pemutakhiran data sasaran dan realisasi program per provinsi.', 'instruksi' => ['hadiri', 'siapkan_bahan']],
            ['jenis' => 'surat_masuk', 'nomor' => 'B-%d/SDMO/KP.02/%s', 'asal' => 'Biro Sumber Daya Manusia dan Organisasi', 'perihal' => 'Permintaan Data Kebutuhan Pelatihan Pegawai', 'isi' => 'Mohon mengisi formulir analisis kebutuhan pelatihan pegawai paling lambat satu minggu.', 'instruksi' => $tl],
            ['jenis' => 'surat_masuk', 'nomor' => 'B-%d/KBMN/KU.01/%s', 'asal' => 'Biro Keuangan dan BMN', 'perihal' => 'Penyampaian Batas Waktu Pengajuan SPP Akhir Tahun', 'isi' => 'Pengajuan SPP LS dan GUP terakhir diterima paling lambat pertengahan Desember.', 'instruksi' => ['untuk_diketahui', 'edarkan']],
            ['jenis' => 'surat_masuk', 'nomor' => 'B-%d/KBMN/PL.02/%s', 'asal' => 'Biro Keuangan dan BMN', 'perihal' => 'Permintaan Rekonsiliasi Data BMN Semester II', 'isi' => 'Rekonsiliasi data aset dan persediaan unit sebelum penyusunan laporan BMN.', 'instruksi' => $tl],
            ['jenis' => 'surat_masuk', 'nomor' => 'B-%d/HKS/HM.01/%s', 'asal' => 'Biro Hukum, Kerja Sama dan Persidangan', 'perihal' => 'Permintaan Bahan Rapat Kerja dengan Komisi IV DPR', 'isi' => 'Bahan berupa capaian kinerja dan isu strategis pangan untuk rapat kerja.', 'instruksi' => ['siapkan_bahan']],
            ['jenis' => 'surat_masuk', 'nomor' => 'B-%d/ITJ/PW.01/%s', 'asal' => 'Inspektorat', 'perihal' => 'Pemberitahuan Reviu Laporan Kinerja', 'isi' => 'Inspektorat akan melakukan reviu atas laporan kinerja dan dokumen pendukungnya.', 'instruksi' => ['koordinasikan', 'siapkan_bahan']],
            ['jenis' => 'surat_masuk', 'nomor' => 'B-%d/KOMINFO/TI.02/%s', 'asal' => 'Kementerian Komunikasi dan Digital', 'perihal' => 'Penyampaian Hasil Evaluasi SPBE', 'isi' => 'Hasil evaluasi SPBE beserta rekomendasi perbaikan indikator layanan digital.', 'instruksi' => ['pelajari', 'tindak_lanjuti']],
            ['jenis' => 'nota_dinas', 'nomor' => 'ND-%d/SES/PR.01/%s', 'asal' => 'Sekretaris Kementerian Koordinator Bidang Pangan', 'perihal' => 'Nota Dinas Penyusunan Rencana Kerja Tahun Depan', 'isi' => 'Penyusunan renja dan RKA-K/L tahun depan, termasuk usulan IKU unit.', 'instruksi' => ['tindak_lanjuti', 'koordinasikan']],
            ['jenis' => 'nota_dinas', 'nomor' => 'ND-%d/SES/TI.01/%s', 'asal' => 'Sekretaris Kementerian Koordinator Bidang Pangan', 'perihal' => 'Nota Dinas Pengembangan Sistem Informasi Internal', 'isi' => 'Arahan pengembangan aplikasi SPJ, disposisi, dan monitoring kinerja.', 'instruksi' => ['tindak_lanjuti']],
            ['jenis' => 'nota_pimpinan', 'nomor' => 'NP-%d/MENKO/PR.00/%s', 'asal' => 'Menteri Koordinator Bidang Pangan', 'perihal' => 'Arahan Penyiapan Bahan Paparan Capaian Kinerja Akhir Tahun', 'isi' => 'Bahan paparan capaian swasembada pangan dan serapan anggaran untuk rapat terbatas.', 'instruksi' => ['siapkan_bahan', 'koordinasikan']],
        ];
    }

    private function tempatRapat(): array
    {
        return ['Ruang Rapat Lt. 3 Gedung Kemenko Pangan', 'Ruang Rapat Utama Lt. 5', 'Hotel Grand Mercure Harmoni, Jakarta', 'Hotel Aryaduta, Jakarta', 'Ruang Rapat Biro MKDI', 'Kantor BPS, Jl. Dr. Sutomo', 'Daring (Zoom Meeting)'];
    }

    private function laporan(): array
    {
        return [
            'Sudah hadir, notulen dan bahan paparan sudah diunggah ke drive unit.',
            'Data sudah dikirim lewat email ke pengirim surat.',
            'Bahan sudah disiapkan dan diserahkan ke Karo sebelum rapat.',
            'Sudah dikoordinasikan dengan tim terkait, tindak lanjut dicatat di notulen.',
            'Formulir sudah diisi lengkap dan dikirim.',
            'Sudah dipelajari, ringkasan telaahan terlampir.',
            'Sudah diedarkan ke seluruh pegawai lewat grup unit.',
            'Sudah hadir mewakili Karo, hasil rapat disampaikan lisan dan tertulis.',
        ];
    }

    private function alasanTolak(): array
    {
        return [
            'Kuitansi belum ditandatangani PPK',
            'Daftar hadir belum dilampirkan',
            'Nominal di memo beda dengan rincian',
            'NPWP narasumber belum ada',
            'Bukti tiket pesawat belum lengkap',
            'MAK tidak sesuai jenis belanja',
        ];
    }

    private function narasumber(): array
    {
        return [
            ['Dr. Bayu Krisnamurthi', 'Institut Pertanian Bogor', 'IV', 'Guru Besar'],
            ['Dr. Rina Oktaviani', 'Institut Pertanian Bogor', 'IV', 'Dosen'],
            ['Ir. Hendra Gunawan, M.Si.', 'Badan Pusat Statistik', 'IV', 'Direktur Statistik Tanaman Pangan'],
            ['Dian Puspitasari, S.Kom.', 'Kementerian Komunikasi dan Digital', 'III', 'Analis SPBE'],
            ['Agus Salim, M.E.', 'Badan Pangan Nasional', 'III', 'Analis Kebijakan'],
            ['Prof. Dwi Andreas Santosa', 'Institut Pertanian Bogor', 'IV', 'Guru Besar'],
            ['Fajar Nugraha', 'Praktisi Data', '-', 'Konsultan Data'],
            ['Dr. Yeka Hendra Fatika', 'Ombudsman RI', 'IV', 'Anggota'],
        ];
    }

    /** [nama kota, tiket minimal PP, uang harian per hari] */
    private function kota(): array
    {
        return [
            ['Surabaya', 1600000, 410000], ['Medan', 2600000, 370000], ['Makassar', 2800000, 430000],
            ['Yogyakarta', 1400000, 420000], ['Denpasar', 2200000, 480000], ['Semarang', 1300000, 370000],
            ['Pekanbaru', 2300000, 370000], ['Kupang', 3600000, 430000], ['Mataram', 2500000, 440000],
            ['Pontianak', 2100000, 380000], ['Palembang', 1700000, 380000], ['Manado', 3900000, 370000],
        ];
    }

    private function topikPerdin(): array
    {
        return [
            'Monitoring dan evaluasi capaian kinerja program pangan daerah',
            'Koordinasi pemutakhiran data neraca pangan provinsi',
            'Pengumpulan data harga dan stok pangan menjelang Nataru',
            'Verifikasi data realisasi program makan bergizi',
            'Asistensi penyusunan perjanjian kinerja pemerintah daerah',
            'Koordinasi integrasi satu data pangan dengan Bappeda',
        ];
    }

    private function uraianMkdi(): array
    {
        return [
            'konsumsi' => ['Konsumsi rapat penyusunan laporan kinerja triwulan IV', 'Konsumsi rapat koordinasi satu data pangan', 'Konsumsi rapat evaluasi capaian IKU unit', 'Konsumsi rapat pembahasan rencana kerja tahun depan', 'Konsumsi rapat internal pengembangan sistem informasi', 'Konsumsi FGD penyusunan dashboard kinerja pimpinan'],
            'honorarium' => ['Honorarium narasumber FGD tata kelola data pangan', 'Honorarium narasumber workshop penyusunan SAKIP', 'Honorarium narasumber diskusi evaluasi SPBE', 'Honorarium narasumber bimtek analisis data statistik'],
            'atk' => ['Pengadaan ATK kegiatan penyusunan laporan kinerja', 'Pengadaan ATK operasional Biro MKDI', 'Pengadaan bahan cetak laporan tahunan'],
            'seminar_kit' => ['Seminar kit workshop satu data pangan', 'Seminar kit rapat koordinasi perencanaan'],
            'sewa_ruangan' => ['Sewa ruangan rapat koordinasi perencanaan', 'Sewa ruangan workshop evaluasi kinerja'],
            'fullday_meeting' => ['Paket fullday meeting penyusunan renja', 'Paket fullday meeting reviu laporan kinerja', 'Paket fullday meeting penyelarasan data pangan'],
            'fullboard_meeting' => ['Paket fullboard meeting penyusunan laporan kinerja tahunan', 'Paket fullboard meeting finalisasi rencana strategis', 'Paket fullboard meeting konsinyering dashboard pimpinan'],
        ];
    }

    private function uraianUmum(): array
    {
        return [
            'konsumsi' => ['Konsumsi rapat koordinasi', 'Konsumsi rapat teknis', 'Konsumsi rapat evaluasi program'],
            'honorarium' => ['Honorarium narasumber diskusi kebijakan', 'Honorarium narasumber FGD'],
            'atk' => ['Pengadaan ATK kegiatan'],
            'sewa_ruangan' => ['Sewa ruangan rapat koordinasi'],
            'fullday_meeting' => ['Paket fullday meeting koordinasi kebijakan'],
            'fullboard_meeting' => ['Paket fullboard meeting penyusunan rekomendasi kebijakan'],
        ];
    }
}
