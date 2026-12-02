<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;

/**
 * Pembungkus WebPushChannel: kalau pengiriman push gagal, cukup dilaporkan.
 * Aksi utama (catat surat, teruskan disposisi, dst.) tidak boleh ikut gagal.
 *
 * WebPushChannel dibuat di dalam try (bukan lewat constructor) supaya masalah paket
 * (provider belum ter-discover, kunci VAPID kosong, dll.) juga tidak menggagalkan aksi utama.
 */
class WebPushAman
{
    public function send($notifiable, Notification $notification): void
    {
        try {
            app(WebPushChannel::class)->send($notifiable, $notification);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
