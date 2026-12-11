<?php

namespace App\Http\Controllers;

use App\Support\MenuAkses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Pengaturan menu yang muncul di tiap role (super admin saja). */
class MenuAksesController extends Controller
{
    public function edit()
    {
        $roles = MenuAkses::daftarRole();
        $override = MenuAkses::override();

        $menu = collect(MenuAkses::MENU)->map(fn($m, $kunci) => $m + [
            'kunci' => $kunci,
            'aktif' => MenuAkses::roles($kunci),
            'diubah' => array_key_exists($kunci, $override),
            'bawaanRoles' => MenuAkses::bawaan($kunci),
        ])->groupBy('kelompok');

        return view('menu-akses.edit', compact('roles', 'menu'));
    }

    public function update(Request $request)
    {
        $roles = array_keys(MenuAkses::daftarRole());
        $data = $request->validate([
            'akses' => ['nullable', 'array'],
            'akses.*' => ['array'],
            'akses.*.*' => ['string', 'in:' . implode(',', $roles)],
        ]);
        $akses = $data['akses'] ?? [];

        DB::transaction(function () use ($akses, $request) {
            foreach (array_keys(MenuAkses::MENU) as $kunci) {
                $dipilih = array_values(array_intersect(array_keys(MenuAkses::daftarRole()), $akses[$kunci] ?? []));
                $bawaan = array_values(array_diff(MenuAkses::bawaan($kunci), ['super_admin']));
                sort($dipilih);
                sort($bawaan);

                // Sama dengan bawaan = tidak perlu disimpan (tetap ikut aturan bawaan kalau nanti berubah)
                if ($dipilih === $bawaan) {
                    DB::table('menu_akses')->where('menu_key', $kunci)->delete();
                    continue;
                }

                DB::table('menu_akses')->updateOrInsert(
                    ['menu_key' => $kunci],
                    ['roles' => json_encode($dipilih), 'diubah_oleh' => $request->user()->id, 'updated_at' => now(), 'created_at' => now()]
                );
            }
        });

        MenuAkses::lupakan();

        return redirect()->route('menu-akses.edit')->with('success', 'Sip, pengaturan menu per role sudah disimpan!');
    }

    public function reset()
    {
        DB::table('menu_akses')->delete();
        MenuAkses::lupakan();

        return redirect()->route('menu-akses.edit')->with('success', 'Oke, semua menu balik ke aturan bawaan.');
    }
}
