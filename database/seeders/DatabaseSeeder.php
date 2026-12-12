<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Administrator',
                'username' => 'admin',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
            ]
        );

        $this->call([
            UnitSeeder::class,            // 1. harus pertama: dipakai seeder lain
            UserSeeder::class,            // 2. user terhubung ke unit
            PegawaiSeeder::class,
            PejabatSeeder::class,         // butuh units
            AnggaranPemetaanSeeder::class,
            IkuTahun2026Seeder::class,    // butuh units (sasaran + IKU per unit)
            KabupatenKotaSeeder::class,
            PengRiilRateSeeder::class,
            SbmFlatRateSeeder::class,
            SbmRateSeeder::class,

            // Data contoh pemakaian (butuh MAK di mak_options; dilewati otomatis kalau belum ada)
            DisposisiSeeder::class,         // surat contoh Biro MKDI (nomor agenda CONTOH-)
            SimulasiDuaBulanSeeder::class,  // simulasi 2 bulan pemakaian, dicatat di storage/app/private/seed-simulasi.json
        ]);
    }
}