<?php

namespace App\Services;

use App\Models\Disposisi;
use App\Models\DisposisiSurat;
use Illuminate\Support\Carbon;

/**
 * Beban agenda pegawai pada hari kegiatan sebuah surat.
 * Dipakai form teruskan (Eselon II) untuk menandai penerima yang jamnya bentrok.
 *
 * Aturan bentrok sama dengan JadwalPegawaiController::tandaiBentrok():
 * - hanya kegiatan berjam; tanpa jam selesai dianggap 1 jam
 * - yang sudah selesai tidak dihitung
 * - kegiatan "seharian" (tanpa jam) hanya dihitung sebagai agenda, tidak dianggap bentrok
 */
class BebanAgenda
{
    /**
     * @param  array<int,int>  $userIds
     * @return array<int, array{jumlah:int, bentrok:array<int, array{perihal:string, jam:string}>}>
     *         Hanya berisi pegawai yang punya agenda lain di hari itu.
     */
    public static function untukSurat(DisposisiSurat $surat, array $userIds): array
    {
        if (!$surat->tanggal_kegiatan || empty($userIds)) {
            return [];
        }

        $tgl = Carbon::parse($surat->tanggal_kegiatan)->toDateString();
        $mulai = self::menit($surat->waktu_mulai);
        $akhir = $mulai !== null ? self::akhir($mulai, self::menit($surat->waktu_selesai)) : null;

        $baris = Disposisi::query()
            ->join('disposisi_surat', 'disposisi_surat.id', '=', 'disposisi.surat_id')
            ->whereIn('disposisi.kepada_user_id', $userIds)
            ->whereIn('disposisi.status', Disposisi::TERBUKA)
            ->where('disposisi.surat_id', '!=', $surat->id)
            ->whereDate('disposisi_surat.tanggal_kegiatan', $tgl)
            ->select('disposisi.kepada_user_id', 'disposisi.surat_id', 'disposisi_surat.perihal', 'disposisi_surat.waktu_mulai', 'disposisi_surat.waktu_selesai')
            ->get()
            ->unique(fn($r) => $r->kepada_user_id . '-' . $r->surat_id);

        $hasil = [];
        foreach ($baris as $r) {
            $uid = (int) $r->kepada_user_id;
            $hasil[$uid] ??= ['jumlah' => 0, 'bentrok' => []];
            $hasil[$uid]['jumlah']++;

            $m = self::menit($r->waktu_mulai);
            if ($mulai === null || $m === null) {
                continue;
            }
            $a = self::akhir($m, self::menit($r->waktu_selesai));
            if ($mulai < $a && $m < $akhir) {
                $hasil[$uid]['bentrok'][] = [
                    'perihal' => (string) $r->perihal,
                    'jam' => self::jam($m) . '–' . self::jam($a),
                ];
            }
        }

        return $hasil;
    }

    private static function menit($t): ?int
    {
        if (!$t) {
            return null;
        }
        $p = explode(':', substr((string) $t, 0, 5));

        return ((int) ($p[0] ?? 0)) * 60 + (int) ($p[1] ?? 0);
    }

    private static function akhir(int $mulai, ?int $selesai): int
    {
        return ($selesai !== null && $selesai > $mulai) ? $selesai : $mulai + 60;
    }

    private static function jam(int $menit): string
    {
        return sprintf('%02d:%02d', intdiv($menit, 60) % 24, $menit % 60);
    }
}
