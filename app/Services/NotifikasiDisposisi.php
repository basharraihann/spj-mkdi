<?php

namespace App\Services;

use App\Models\Disposisi;
use App\Models\DisposisiFeedback;
use App\Models\DisposisiSurat;
use App\Models\User;
use App\Notifications\DisposisiDibatalkan;
use App\Notifications\DisposisiSelesai;
use App\Notifications\FeedbackDisposisi;
use App\Notifications\SuratBerubah;
use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Satu pintu untuk semua notifikasi lonceng modul Disposisi.
 *
 * Notifikasi "DisposisiBaru" tetap dikirim dari DisposisiController::kirim()
 * karena terikat pembuatan baris disposisinya.
 *
 * Aksi utama tidak boleh ikut error kalau pengiriman notifikasi gagal.
 */
class NotifikasiDisposisi
{
    /** Feedback dari seseorang: semua yang terlibat di surat, kecuali penulisnya. */
    public static function feedback(DisposisiSurat $surat, DisposisiFeedback $feedback, User $penulis, bool $selesai): void
    {
        $ids = $surat->disposisi()->get(['dari_user_id', 'kepada_user_id'])
            ->flatMap(fn($d) => [$d->dari_user_id, $d->kepada_user_id])
            ->push($surat->dibuat_oleh);

        $feedback->setRelation('user', $penulis); // hindari query berulang per penerima

        self::kirim($ids, $penulis, new FeedbackDisposisi($feedback, $surat, $selesai));
    }

    /** Disposisi diselesaikan lewat laporan: kabari pengirim disposisi dan pembuat surat. */
    public static function selesai(Disposisi $d, User $penulis): void
    {
        $d->loadMissing(['surat', 'kepada']);

        self::kirim(
            collect([$d->dari_user_id, $d->surat?->dibuat_oleh]),
            $penulis,
            new DisposisiSelesai($d)
        );
    }

    /** Disposisi ditarik: kabari penerimanya. Panggil SEBELUM baris disposisi dihapus. */
    public static function dibatalkan(Disposisi $d, DisposisiSurat $surat, User $oleh): void
    {
        self::kirim(collect([$d->kepada_user_id]), $oleh, new DisposisiDibatalkan($surat, $oleh));
    }

    /**
     * Data surat / jadwal berubah: kabari penerima yang disposisinya masih terbuka + pembuat surat.
     *
     * @param string[] $berubah nama kolom yang berubah
     */
    public static function suratBerubah(DisposisiSurat $surat, User $pengubah, array $berubah): void
    {
        $ids = $surat->disposisi()
            ->whereIn('status', Disposisi::TERBUKA)
            ->pluck('kepada_user_id')
            ->push($surat->dibuat_oleh);

        self::kirim($ids, $pengubah, new SuratBerubah($surat, $pengubah, $berubah));
    }

    /** Saring penerima (kosong, duplikat, diri sendiri) lalu kirim; error hanya dilaporkan. */
    private static function kirim(Collection $ids, User $pelaku, BaseNotification $notifikasi): void
    {
        $ids = $ids->filter()->unique()
            ->reject(fn($id) => (int) $id === (int) $pelaku->id);

        if ($ids->isEmpty()) {
            return;
        }

        try {
            Notification::send(User::whereIn('id', $ids)->get(), $notifikasi);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
