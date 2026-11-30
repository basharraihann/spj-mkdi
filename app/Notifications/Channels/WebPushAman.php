<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;

/**
 * Pembungkus WebPushChannel: kalau pengiriman push gagal, cukup dilaporkan.
 * Aksi utama (catat surat, teruskan disposisi, dst.) tidak boleh ikut gagal.
 */
class WebPushAman
{
    public function __construct(private WebPushChannel $channel)
    {
    }

    public function send($notifiable, Notification $notification): void
    {
        try {
            $this->channel->send($notifiable, $notification);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}