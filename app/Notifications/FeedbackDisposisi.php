<?php

namespace App\Notifications;

use App\Models\DisposisiFeedback;
use App\Models\DisposisiSurat;
use Illuminate\Notifications\Notification;

class FeedbackDisposisi extends Notification
{
    public function __construct(
        public DisposisiFeedback $feedback,
        public DisposisiSurat $surat,
        public bool $selesai = false,
    ) {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $nama = $this->feedback->user?->name ?? 'Seseorang';

        // Aturan tab sama dengan DisposisiBaru: pengelola ke Daftar, akun biasa ke Jadwal Pegawai.
        $tab = DisposisiSurat::bolehKelola($notifiable) ? 'daftar' : 'jadwal';

        return [
            'judul' => $this->selesai
                ? "{$nama} menyelesaikan disposisi"
                : "{$nama} memberi feedback",
            'pesan' => $this->surat->perihal ?? 'Surat',
            'surat_id' => $this->surat->id,
            'url' => route('disposisi.index', [
                'tampil' => $tab,
                'buka' => $this->surat->id,
            ], false),
        ];
    }
}
