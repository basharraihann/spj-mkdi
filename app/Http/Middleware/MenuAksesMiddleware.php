<?php

namespace App\Http\Middleware;

use App\Support\MenuAkses;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak halaman yang menunya sudah dicabut super admin untuk role user ini
 * (Pengaturan > Menu per Role). Berlaku juga untuk route tanpa middleware role.
 */
class MenuAksesMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && MenuAkses::dicabut($request->route()?->getName(), $user->role)) {
            abort(403, 'Menu ini belum dibuka buat role kamu. Kabari admin kalau butuh akses, ya.');
        }

        return $next($request);
    }
}
