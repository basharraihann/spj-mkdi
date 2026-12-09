<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menu apa saja yang muncul (dan boleh dibuka) untuk tiap role. Diatur super admin di
 * Pengaturan > Menu per Role; menu yang belum pernah diatur memakai aturan bawaan di MENU.
 *
 * Aturan akses (lihat MenuAksesMiddleware dan CheckRole):
 * - Role yang DICABUT dari menu (ada di bawaan, tidak dicentang) tidak bisa membuka semua halaman menu itu.
 * - Role yang DITAMBAHKAN ke menu mendapat hak yang sama dengan role 'acuan' menu itu
 *   (mis. menu Agenda acuannya 'user' = operator unit). Halaman khusus Keuangan/Admin di bawah menu
 *   yang sama tetap mengikuti aturan route masing-masing.
 * - Super admin selalu boleh semua.
 */
class MenuAkses
{
    private const CACHE = 'menu_akses_override';

    /**
     * kunci => [label, kelompok, prefix nama route, role bawaan (null = semua role), role acuan].
     * Urutan dan kelompok sama dengan sidebar (resources/views/layouts/navigation.blade.php).
     */
    public const MENU = [
        'agendas.index' => ['label' => 'Agenda', 'kelompok' => 'SPJ', 'prefix' => ['agendas.'], 'bawaan' => ['user', 'admin', 'super_admin'], 'acuan' => 'user'],
        'surat-tugas.index' => ['label' => 'Surat Tugas', 'kelompok' => 'SPJ', 'prefix' => ['surat-tugas.'], 'bawaan' => ['user', 'tu_unit', 'eselon2', 'admin', 'super_admin'], 'acuan' => 'user'],
        'nominatif.index' => ['label' => 'Nominatif', 'kelompok' => 'SPJ', 'prefix' => ['nominatif.'], 'bawaan' => ['user', 'admin', 'super_admin'], 'acuan' => 'user'],
        'memo.index' => ['label' => 'Memorandum', 'kelompok' => 'SPJ', 'prefix' => ['memo.'], 'bawaan' => ['user', 'admin', 'super_admin'], 'acuan' => 'user'],
        'monitoring.index' => ['label' => 'Monitoring Memo', 'kelompok' => 'SPJ', 'prefix' => ['monitoring.'], 'bawaan' => ['user', 'tu_unit', 'tu_sekretariat', 'admin', 'super_admin'], 'acuan' => 'user'],
        'unduh.index' => ['label' => 'Unduh Massal', 'kelompok' => 'SPJ', 'prefix' => ['unduh.'], 'bawaan' => ['user', 'tu_unit', 'tu_sekretariat', 'admin', 'super_admin'], 'acuan' => 'user'],
        'anggaran.index' => ['label' => 'Realisasi Anggaran', 'kelompok' => 'Anggaran', 'prefix' => ['anggaran.index', 'anggaran.data', 'anggaran.export'], 'bawaan' => null, 'acuan' => 'user'],
        'mak-options.index' => ['label' => 'Nomor MAK', 'kelompok' => 'Anggaran', 'prefix' => ['mak-options.'], 'bawaan' => ['tu_unit', 'tu_sekretariat', 'admin', 'super_admin'], 'acuan' => 'tu_unit'],
        'anggaran.pemetaan' => ['label' => 'Pemetaan Unit', 'kelompok' => 'Anggaran', 'prefix' => ['anggaran.pemetaan'], 'bawaan' => ['admin', 'super_admin'], 'acuan' => 'admin'],
        'disposisi.index' => ['label' => 'Disposisi', 'kelompok' => 'Persuratan', 'prefix' => ['disposisi.'], 'bawaan' => null, 'acuan' => 'tu_unit'],
        'kinerja.index' => ['label' => 'Kinerja', 'kelompok' => 'Kinerja', 'prefix' => ['kinerja.'], 'bawaan' => ['user', 'eselon2', 'tu_sekretariat', 'admin', 'super_admin'], 'acuan' => 'eselon2'],
        'pk.index' => ['label' => 'Perjanjian Kinerja', 'kelompok' => 'Kinerja', 'prefix' => ['pk.'], 'bawaan' => null, 'acuan' => 'user'],
        'iku.index' => ['label' => 'Master IKU', 'kelompok' => 'Kinerja', 'prefix' => ['iku.'], 'bawaan' => ['admin', 'super_admin'], 'acuan' => 'admin'],
        'pegawais.index' => ['label' => 'Pegawai', 'kelompok' => 'Master Data', 'prefix' => ['pegawais.'], 'bawaan' => ['tu_unit', 'tu_sekretariat', 'admin', 'super_admin'], 'acuan' => 'tu_unit'],
        'users.index' => ['label' => 'User Manajemen', 'kelompok' => 'Master Data', 'prefix' => ['users.'], 'bawaan' => ['admin', 'super_admin'], 'acuan' => 'admin'],
    ];

    /** Semua role yang bisa diatur (super admin tidak, selalu boleh). */
    public static function daftarRole(): array
    {
        return collect(User::ROLE_LABELS)->except(User::ROLE_SUPER_ADMIN)->all();
    }

    /** Override tersimpan: [menu_key => roles[]]. */
    public static function override(): array
    {
        return Cache::rememberForever(self::CACHE, function () {
            if (!Schema::hasTable('menu_akses')) {
                return [];
            }
            return DB::table('menu_akses')->get(['menu_key', 'roles'])
                ->mapWithKeys(fn($r) => [$r->menu_key => array_values((array) json_decode($r->roles, true))])
                ->all();
        });
    }

    public static function lupakan(): void
    {
        Cache::forget(self::CACHE);
    }

    /** Role bawaan menu (semua role kalau bawaan null). */
    public static function bawaan(string $kunci): array
    {
        $b = self::MENU[$kunci]['bawaan'] ?? null;

        return $b ?? array_keys(User::ROLE_LABELS);
    }

    /** Role yang boleh melihat menu ini sekarang (override atau bawaan). Super admin selalu termasuk. */
    public static function roles(string $kunci): array
    {
        $roles = self::override()[$kunci] ?? self::bawaan($kunci);

        return array_values(array_unique(array_merge($roles, [User::ROLE_SUPER_ADMIN])));
    }

    public static function boleh(string $kunci, ?string $role): bool
    {
        if (!isset(self::MENU[$kunci])) {
            return true; // menu di luar pengaturan
        }

        return $role === User::ROLE_SUPER_ADMIN || in_array($role, self::roles($kunci), true);
    }

    /** Menu yang membawahi route ini (prefix terpanjang yang cocok). */
    public static function kunciRoute(?string $namaRoute): ?string
    {
        if (!$namaRoute) {
            return null;
        }

        $hasil = null;
        $panjang = 0;
        foreach (self::MENU as $kunci => $m) {
            foreach ($m['prefix'] as $p) {
                $cocok = str_ends_with($p, '.') ? str_starts_with($namaRoute, $p) : ($namaRoute === $p || str_starts_with($namaRoute, $p . '.'));
                if ($cocok && strlen($p) > $panjang) {
                    $hasil = $kunci;
                    $panjang = strlen($p);
                }
            }
        }

        return $hasil;
    }

    /** Role ini dicabut dari menu yang membawahi route (hanya berlaku kalau menu sudah diatur). */
    public static function dicabut(?string $namaRoute, ?string $role): bool
    {
        $kunci = self::kunciRoute($namaRoute);
        if (!$kunci || $role === User::ROLE_SUPER_ADMIN || !array_key_exists($kunci, self::override())) {
            return false;
        }

        return in_array($role, self::bawaan($kunci), true) && !in_array($role, self::roles($kunci), true);
    }

    /**
     * Role asli user yang login. Saat membuka halaman menu yang DITAMBAHKAN untuk rolenya, role user
     * dipinjamkan sementara (hanya di request itu) ke role acuan menu, lihat pinjamRoleAcuan().
     */
    public static function roleAsli(?User $user): ?string
    {
        if (!$user) {
            return null;
        }

        return app()->bound('menu_akses.role_asli') && $user->is(auth()->user()) ? app('menu_akses.role_asli') : $user->role;
    }

    /**
     * Supaya halaman yang dicentang benar-benar bisa dibuka, role yang ditambahkan memakai hak role
     * acuan menu selama request ini (cek isAdmin(), Gate, dsb. di controller ikut lolos).
     * Hanya di memori: kolom role di database tidak berubah (original ikut disamakan, jadi save() aman).
     */
    public static function pinjamRoleAcuan(User $user, ?string $namaRoute): void
    {
        $kunci = self::kunciRoute($namaRoute);
        $acuan = $kunci ? self::MENU[$kunci]['acuan'] : null;
        if (!$acuan || $user->role === $acuan) {
            return;
        }

        if (!app()->bound('menu_akses.role_asli')) {
            app()->instance('menu_akses.role_asli', $user->role);
        }
        $user->setAttribute('role', $acuan);
        $user->syncOriginalAttribute('role');
    }

    /**
     * Role ditambahkan ke menu yang membawahi route, dan route ini boleh dibuka role acuan menu itu.
     * $rolesRoute = role yang diizinkan middleware route (role:...).
     */
    public static function ditambahkan(?string $namaRoute, ?string $role, array $rolesRoute): bool
    {
        $kunci = self::kunciRoute($namaRoute);
        if (!$kunci || !array_key_exists($kunci, self::override())) {
            return false;
        }

        return in_array($role, self::roles($kunci), true)
            && in_array(self::MENU[$kunci]['acuan'], $rolesRoute, true);
    }
}
