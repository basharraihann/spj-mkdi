<?php

namespace App\Notifications\Concerns;

use App\Models\DisposisiSurat;
use Illuminate\Support\Carbon;
use NotificationChannels\WebPush\WebPushMessage;

trait BisaWebPush
{
    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        $d = $this->toArray($notifiable);
        $id = $d['surat_id'] ?? null;
        $surat = $id ? DisposisiSurat::find($id) : null;
        $batal = ($d['tipe'] ?? '') === 'batal';

        $jadwal = collect([
            $surat?->tanggal_kegiatan
            ? Carbon::parse($surat->tanggal_kegiatan)->locale('id')->translatedFormat('l, j M')
            : null,
            $surat?->waktu_mulai ? Carbon::parse($surat->waktu_mulai)->format('H.i') : null,
            $surat?->tempat,
        ])->filter()->implode(' • ');

        $isi = collect([
            $d['pesan'] ?? null,
            $surat?->asal_surat ? 'Dari: ' . $surat->asal_surat : null,
            $jadwal,
        ])->filter()->implode("\n");

        return (new WebPushMessage)
            ->title($d['judul'] ?? 'Notifikasi baru')
            ->body($isi ?: 'Ketuk untuk membuka detail.')
            ->icon(asset('icons/icon-192.png'))
            ->badge(asset('icons/badge-96.png'))
            ->tag('surat-' . ($id ?? 'umum'))
            ->renotify()
            ->action($batal ? 'Lihat daftar' : 'Buka surat', 'buka')
            ->data(['url' => $d['url'] ?? '/']);
    }
}