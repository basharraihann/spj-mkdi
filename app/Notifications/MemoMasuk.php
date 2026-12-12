<?php

namespace App\Notifications;

use App\Notifications\Channels\WebPushAman;
use App\Notifications\Concerns\BisaWebPush;
use Illuminate\Notifications\Notification;

/** Kabar ke TU Sekretariat: ada memo baru yang dikirim unit ke dia (tahap "dikirim", menunggu verifikasi). */
class MemoMasuk extends Notification
{
    use BisaWebPush;

    /**
     * @param  array{key:string, nomor:?string, kegiatan:?string, unit:?string, pengirim:?string}  $memo
     */
    public function __construct(public array $memo)
    {
    }

    public function via($notifiable): array
    {
        return ['database', WebPushAman::class];
    }

    public function toArray($notifiable): array
    {
        $nomor = $this->memo['nomor'] ?: 'Memo tanpa nomor';
        $bagian = array_filter([
            $this->memo['unit'] ?? null,
            \Illuminate\Support\Str::limit((string) ($this->memo['kegiatan'] ?? ''), 80),
        ]);

        return [
            'judul' => 'Memo baru masuk: ' . $nomor,
            'pesan' => implode(' · ', $bagian) ?: 'Menunggu verifikasi',
            'memo_key' => $this->memo['key'],
            'url' => route('monitoring.index', ['cari' => $this->memo['nomor'] ?: null], false),
        ];
    }
}
