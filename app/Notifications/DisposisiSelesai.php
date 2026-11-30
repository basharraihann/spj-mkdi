<?php

namespace App\Notifications;

use App\Models\Disposisi;
use App\Models\DisposisiSurat;
use App\Notifications\Channels\WebPushAman;
use App\Notifications\Concerns\BisaWebPush;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class DisposisiSelesai extends Notification
{
    use BisaWebPush;

    public function __construct(public Disposisi $disposisi)
    {
    }

    public function via($notifiable): array
    {
        return ['database', WebPushAman::class];
    }

    public function toArray($notifiable): array
    {
        $nama = $this->disposisi->kepada?->name ?? 'Penerima';
        $tab = DisposisiSurat::bolehKelola($notifiable) ? 'daftar' : 'jadwal';

        return [
            'tipe' => 'selesai',
            'judul' => "{$nama} menyelesaikan disposisi",
            'pesan' => Str::limit($this->disposisi->laporan ?: ($this->disposisi->surat?->perihal ?? 'Surat'), 80),
            'surat_id' => $this->disposisi->surat_id,
            'url' => route('disposisi.index', ['tampil' => $tab, 'buka' => $this->disposisi->surat_id], false),
        ];
    }
}