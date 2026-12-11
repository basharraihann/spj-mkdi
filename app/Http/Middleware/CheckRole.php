<?php

namespace App\Http\Middleware;

use App\Support\MenuAkses;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Pakai di route: ->middleware('role:admin') atau ->middleware('role:user,admin')
     * Pengaturan Menu per Role (super admin) bisa menambah atau mencabut akses; lihat App\Support\MenuAkses.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $namaRoute = $request->route()?->getName();

        $bawaan = $user && in_array($user->role, $roles, true);
        $ditambahkan = $user && !$bawaan && MenuAkses::ditambahkan($namaRoute, $user->role, $roles);

        abort_unless($bawaan || $ditambahkan, 403, 'Halaman ini belum dibuka buat kamu. Kabari admin kalau butuh akses, ya.');

        // Role dicentang super admin untuk menu ini: pakai hak role acuan menu selama request ini,
        // supaya cek di dalam halaman (isAdmin, Gate, dll.) tidak menolak lagi.
        if ($ditambahkan) {
            MenuAkses::pinjamRoleAcuan($user, $namaRoute);
        }

        return $next($request);
    }
}
