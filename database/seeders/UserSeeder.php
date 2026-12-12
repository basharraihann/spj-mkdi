<?php

namespace Database\Seeders;

use App\Models\Pegawai;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Akun aplikasi.
 *
 * 1. Akun Biro MKDI (pegawai asli). Role disamakan dengan yang dipakai sehari-hari:
 *    Achmad = Eselon II, Haura = TU Unit, Hana = TU Sekretariat, sisanya staf. Akun terhubung ke data pegawai lewat nama.
 * 2. Akun contoh per unit untuk mencoba cakupan unit (lihat User::unitCakupan()):
 *    - keu.mkdi           : TU Sekretariat Biro MKDI (dibuat hanya kalau Biro MKDI belum punya).
 *    - keu.sesdep1 .. 4   : TU Sekretariat di Sesdep D1-D4, memproses memo seluruh unit di kedeputiannya.
 *    - op.<kode unit>     : operator (staf) tiap Biro lain, Sesdep, Asdep, dan Inspektorat.
 *
 * Aman dijalankan ulang: akun yang sudah ada hanya dilengkapi (nama, pegawai), role, unit, dan
 * password-nya tidak ditimpa. Password akun baru: "password".
 * GANTI sebelum dipakai di production.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $mkdi = Unit::where('kode', 'Biro MKDI')->first();

        if (!$mkdi) {
            $this->command?->warn("Unit 'Biro MKDI' tidak ditemukan. Jalankan UnitSeeder dulu.");

            return;
        }

        // ---------- 1. Akun Biro MKDI
        $akunMkdi = [
            ['username' => 'admin', 'name' => 'Administrator', 'role' => User::ROLE_ADMIN],
            ['username' => 'achmad', 'name' => 'Achmad Murman', 'role' => User::ROLE_ESELON2],
            ['username' => 'susanto', 'name' => 'Susanto', 'role' => User::ROLE_USER],
            ['username' => 'didik', 'name' => 'Didik Syaiful Bachri', 'role' => User::ROLE_USER],
            ['username' => 'tria', 'name' => 'Tria Hatmanto', 'role' => User::ROLE_USER],
            ['username' => 'don', 'name' => 'Don Bapkas Nisnoni', 'role' => User::ROLE_USER],
            ['username' => 'abby', 'name' => 'Abby Maulana Putra', 'role' => User::ROLE_USER],
            ['username' => 'albi', 'name' => 'Albi Erlangga Aryatama', 'role' => User::ROLE_USER],
            ['username' => 'deaz', 'name' => 'Deaz Setyo Nugroho', 'role' => User::ROLE_USER],
            ['username' => 'sudarno', 'name' => 'Sudarno', 'role' => User::ROLE_USER],
            ['username' => 'haura', 'name' => 'Haura Sahla Yumna Hanifah', 'role' => User::ROLE_TU_UNIT],
            ['username' => 'risna', 'name' => 'Risna Farlina', 'role' => User::ROLE_USER],
            ['username' => 'bashar', 'name' => 'Bashar Raihan Alghifari', 'role' => User::ROLE_USER],
            ['username' => 'hana', 'name' => 'Hana Isnaini Hasniah', 'role' => User::ROLE_TU_SEKRETARIAT],
            ['username' => 'najwa', 'name' => 'Najwa Kania Ash Shidiq', 'role' => User::ROLE_USER],
        ];

        // TU Sekretariat contoh hanya kalau Biro MKDI belum punya (misalnya hana sudah dijadikan TU Sekretariat)
        $sudahAda = collect($akunMkdi)->contains('role', User::ROLE_TU_SEKRETARIAT)
            || User::where('unit_id', $mkdi->id)->where('role', User::ROLE_TU_SEKRETARIAT)->where('username', '!=', 'keu.mkdi')->exists();
        if (!$sudahAda) {
            $akunMkdi[] = ['username' => 'keu.mkdi', 'name' => 'Keuangan Biro MKDI', 'role' => User::ROLE_TU_SEKRETARIAT];
        }

        // ---------- 2. Akun contoh unit lain
        $akunUnit = [];
        foreach (Unit::whereIn('jenis', ['biro', 'sesdep', 'asdep', 'inspektorat'])->orderBy('id')->get() as $u) {
            if ($u->id === $mkdi->id) {
                continue;
            }
            $slug = strtolower(preg_replace('/[^A-Za-z0-9]+/', '', $u->kode));
            $akunUnit[] = ['username' => 'op.' . $slug, 'name' => 'Operator ' . $u->kode, 'role' => User::ROLE_USER, 'unit_id' => $u->id];

            if ($u->jenis === 'sesdep' && preg_match('/D(\d+)$/', $u->kode, $m)) {
                $akunUnit[] = ['username' => 'keu.sesdep' . $m[1], 'name' => 'Keuangan ' . $u->kode, 'role' => User::ROLE_TU_SEKRETARIAT, 'unit_id' => $u->id];
            }
        }

        $pegawai = Pegawai::pluck('id', 'nama');

        DB::transaction(function () use ($akunMkdi, $akunUnit, $mkdi, $password, $pegawai) {
            foreach ($akunMkdi as $u) {
                $this->simpan($u + ['unit_id' => $mkdi->id], $password, $pegawai[$u['name']] ?? null);
            }
            foreach ($akunUnit as $u) {
                $this->simpan($u, $password, null);
            }
        });

        $this->command?->info('Akun siap: ' . (count($akunMkdi) + count($akunUnit)) . ' akun (password: password).');
    }

    private function simpan(array $u, string $password, ?int $pegawaiId): void
    {
        $user = User::firstOrNew(['username' => $u['username']]);
        // Akun yang sudah ada: role & unit tidak ditimpa (mungkin sudah diatur admin lewat User Manajemen).
        $user->forceFill([
            'name' => $u['name'],
            'email' => $user->email ?: $u['username'] . '@example.com',
            'role' => $user->exists ? $user->role : $u['role'],
            'unit_id' => $user->exists ? $user->unit_id : $u['unit_id'],
            'pegawai_id' => $pegawaiId ?? $user->pegawai_id,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);
        // Password hanya diisi untuk akun baru, supaya password yang sudah diganti tidak tertimpa.
        if (!$user->exists) {
            $user->password = $password;
        }
        $user->save();
    }
}
