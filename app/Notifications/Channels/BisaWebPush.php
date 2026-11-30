<?php

namespace App\Notifications\Concerns;

use NotificationChannels\WebPush\WebPushMessage;

/**
 * Menyusun pesan push dari toArray() notifikasi lonceng,
 * jadi judul dan url selalu sama dengan yang tampil di lonceng.
 *
 * Isi push sengaja netral karena muncul di lock screen.
 * Kalau mau menampilkan perihal surat, ganti body jadi $d['pesan'].
 */
trait BisaWebPush
{
    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        $d = $this->toArray($notifiable);

        return (new WebPushMessage)
            ->title($d['judul'] ?? 'Notifikasi baru')
            ->icon(asset('icons/icon-192.png'))
            ->badge(asset('icons/icon-192.png'))
            ->body('Ketuk untuk membuka detail.')
            ->data(['url' => $d['url'] ?? '/']);
    }
}