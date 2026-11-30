<?php

namespace App\Notifications;

use App\Models\DisposisiSurat;
use App\Models\User;
use App\Notifications\Channels\WebPushAman;
use App\Notifications\Concerns\BisaWebPush;
use Illuminate\Notifications\Notification;

class DisposisiDibatalkan extends Notification
{
    use BisaWebPush;

    public function __construct(
        public DisposisiSurat $surat,
        public User $oleh,
    ) {
    }

    public function via($notifiable): array
    {
        return ['database', WebPushAman::class];
    }

    public function toArray($notifiable): array
    {
        $tab = DisposisiSurat::bolehKelola($notifiable) ? 'daftar' : 'jadwal';

        return [
            'tipe' => 'batal',
            'judul' => "{$this->oleh->name} membatalkan disposisi",
            'pesan' => $this->surat->perihal ?? 'Surat',
            'surat_id' => $this->surat->id,
            // tanpa 'buka': penerima sudah tidak terlibat, jadi tidak bisa membuka detail
            'url' => route('disposisi.index', ['tampil' => $tab], false),
        ];
    }
}