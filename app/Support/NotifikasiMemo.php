<?php

namespace App\Support;

use App\Models\Agenda;
use App\Models\MemoEntry;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\MemoMasuk;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Kabari TU Sekretariat yang membawahi unit memo saat memo dikirim (lonceng + notifikasi HP).
 * Penerima = akun TU Sekretariat yang cakupan unitnya (User::unitCakupan) memuat unit memo,
 * mis. memo Asdep 2 Deputi 2 -> TU Sekretariat di Sesdep Deputi 2.
 */
class NotifikasiMemo
{
    /** Dimatikan sementara oleh seeder simulasi supaya lonceng tidak dibanjiri data contoh. */
    public static bool $nonaktif = false;

    public static function dikirim(string $memoKey, ?int $pengirimId = null): void
    {
        if (self::$nonaktif) {
            return;
        }

        try {
            $info = self::info($memoKey);
            if (!$info) {
                return;
            }

            $penerima = User::query()
                ->where('role', User::ROLE_TU_SEKRETARIAT)
                ->when($pengirimId, fn($q) => $q->whereKeyNot($pengirimId))
                ->get()
                ->filter(fn(User $u) => in_array((int) $info['unit_id'], $u->unitCakupan() ?? [], true));

            if ($penerima->isEmpty()) {
                return;
            }

            $info['pengirim'] = $pengirimId ? User::whereKey($pengirimId)->value('name') : null;
            Notification::send($penerima, new MemoMasuk($info));
        } catch (\Throwable $e) {
            // Notifikasi gagal tidak boleh membatalkan pengiriman memo
            Log::warning('Notifikasi memo masuk gagal: ' . $e->getMessage(), ['memo' => $memoKey]);
        }
    }

    /** @return array{key:string, unit_id:int, nomor:?string, kegiatan:?string, unit:?string}|null */
    private static function info(string $memoKey): ?array
    {
        if (preg_match('/^entry-(\d+)$/', $memoKey, $m)) {
            $e = MemoEntry::withoutGlobalScopes()->find($m[1]);
            if (!$e) {
                return null;
            }

            return self::bentuk($memoKey, (int) $e->unit_id, $e->nomor_memo, $e->uraian_kegiatan);
        }

        if (preg_match('/^agenda-(\d+)-(pns|non_pns)$/', $memoKey, $m)) {
            $a = Agenda::withoutGlobalScopes()->find($m[1]);
            if (!$a) {
                return null;
            }
            $nomor = $m[2] === 'pns' ? $a->nomor_memo_pns : $a->nomor_memo_non_pns;

            return self::bentuk($memoKey, (int) $a->unit_id, $nomor, $a->uraian_kegiatan);
        }

        return null;
    }

    private static function bentuk(string $key, int $unitId, ?string $nomor, ?string $kegiatan): array
    {
        $unit = Unit::find($unitId);

        return [
            'key' => $key,
            'unit_id' => $unitId,
            'nomor' => $nomor,
            'kegiatan' => $kegiatan,
            'unit' => $unit?->nama ?? $unit?->kode,
        ];
    }
}
