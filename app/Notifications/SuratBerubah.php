<?php

namespace App\Notifications;

use App\Models\DisposisiSurat;
use App\Models\User;
use App\Notifications\Channels\WebPushAman;
use App\Notifications\Concerns\BisaWebPush;
use Illuminate\Notifications\Notification;

class SuratBerubah extends Notification
{
    use BisaWebPush;

    public const LABEL = [
        'nomor_surat' => 'nomor surat',
        'asal_surat' => 'asal surat',
        'perihal' => 'perihal',
        'isi_ringkas' => 'isi ringkas',
        'sifat' => 'sifat',
        'tanggal_kegiatan' => 'tanggal',
        'tanggal_selesai' => 'tanggal selesai',
        'waktu_mulai' => 'jam mulai',
        'waktu_selesai' => 'jam selesai',
        'tempat' => 'tempat',
        'jenis' => 'jenis',
        'link_daring' => 'link daring',
        'link_berkas' => 'link berkas',
    ];

    /** @param string[] $berubah nama kolom yang berubah */
    public function __construct(
        public DisposisiSurat $surat,
        public User $oleh,
        public array $berubah,
    ) {
    }

    public function via($notifiable): array
    {
        return ['database', WebPushAman::class];
    }

    public function toArray($notifiable): array
    {
        $tab = DisposisiSurat::bolehKelola($notifiable) ? 'daftar' : 'jadwal';

        $label = collect($this->berubah)
            ->map(fn($k) => self::LABEL[$k] ?? $k)
            ->unique()->values();

        return [
            'tipe' => 'rapat',
            'judul' => 'Jadwal/isi surat diubah',
            'pesan' => ($this->surat->perihal ?? 'Surat') . ' • diubah: ' . $label->implode(', '),
            'surat_id' => $this->surat->id,
            'url' => route('disposisi.index', ['tampil' => $tab, 'buka' => $this->surat->id], false),
        ];
    }
}