<?php

namespace App\Support;

use App\Models\Agenda;
use App\Models\MemoEntry;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Cek apakah memo ({memo} = entry-12, agenda-3-pns, agenda-3-non_pns) ada di cakupan unit akun yang login.
 *
 * Memakai global scope 'unit' (BelongsToUnit), jadi aturannya satu sumber dengan daftar memo:
 * - Admin / Super Admin: semua unit.
 * - TU Sekretariat: unitnya beserta unit di bawahnya. Kalau unitnya berjenis Sesdep (atau ditandai
 *   sekretariat), cakupannya naik ke induknya, yaitu seluruh unit di kedeputian itu.
 * - Role lain: unitnya sendiri.
 * Lihat User::unitCakupan().
 */
class MemoAkses
{
    /** 404 kalau memo tidak ada atau di luar cakupan unit. */
    public static function pastikan(string $memo): void
    {
        if (preg_match('/^entry-(\d+)$/', $memo, $m)) {
            MemoEntry::findOrFail($m[1]);

            return;
        }

        if (preg_match('/^agenda-(\d+)-(pns|non_pns)$/', $memo, $m)) {
            $agenda = Agenda::findOrFail($m[1]);
            $nomor = $m[2] === 'pns' ? $agenda->nomor_memo_pns : $agenda->nomor_memo_non_pns;
            abort_if(blank($nomor), 404);

            return;
        }

        abort(404);
    }

    public static function boleh(string $memo): bool
    {
        try {
            self::pastikan($memo);

            return true;
        } catch (ModelNotFoundException | \Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return false;
        }
    }
}
