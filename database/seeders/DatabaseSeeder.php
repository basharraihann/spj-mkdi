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
            AnggaranPemetaanSeeder::class,
            IkuTahun2026Seeder::class,
            KabupatenKotaSeeder::class,
            PegawaiSeeder::class,
            PejabatSeeder::class,
            PengRiilRateSeeder::class,
            SbmFlatRateSeeder::class,
            SbmRateSeeder::class,
            UnitSeeder::class,
            UserSeeder::class,
        ]);
    }
}