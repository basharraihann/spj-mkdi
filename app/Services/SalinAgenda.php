<?php

namespace App\Services;

use App\Models\Disposisi;
use App\Models\DisposisiSurat;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Teks agenda siap tempel ke WhatsApp (tombol "Salin agenda" untuk TU di tab Daftar Disposisi).
 *
 * Isinya: surat yang punya tanggal kegiatan di rentang tanggal yang dipilih, dikelompokkan per hari,
 * lengkap dengan jam, tempat, link rapat, penyelenggara, siapa yang hadir, instruksi, dan catatan.
 * Format pakai *tebal* dan _miring_ ala WhatsApp.
 */
class SalinAgenda
{
    /**
     * @param  bool  $unitSaja  true = hanya surat milik unit akun ini atau yang didisposisikan ke pegawai unit ini
     * @return array{teks: string, jumlah: int}
     */
    public static function buat(User $user, Carbon $dari, Carbon $sampai, bool $unitSaja = true): array
    {
        $surat = DisposisiSurat::query()
            ->with(['unit', 'disposisi.kepada'])
            ->whereNotNull('tanggal_kegiatan')
            ->whereDate('tanggal_kegiatan', '<=', $sampai->toDateString())
            ->whereRaw('DATE(COALESCE(tanggal_selesai, tanggal_kegiatan)) >= ?', [$dari->toDateString()])
            ->when($unitSaja && $user->unit_id, fn($q) => $q->where(function ($w) use ($user) {
                $w->where('unit_id', $user->unit_id)
                    ->orWhereHas('disposisi.kepada', fn($k) => $k->where('unit_id', $user->unit_id));
            }))
            ->orderBy('tanggal_kegiatan')
            ->orderByRaw('waktu_mulai IS NULL')
            ->orderBy('waktu_mulai')
            ->orderBy('id')
            ->get();

        $judulRentang = $dari->isSameDay($sampai)
            ? $dari->copy()->locale('id')->translatedFormat('l, j F Y')
            : \App\Support\Tanggal::rentang($dari, $sampai);

        $baris = ['*AGENDA KEGIATAN*'];
        if ($unitSaja && $user->unit?->nama) {
            $baris[] = '*' . $user->unit->nama . '*';
        }
        $baris[] = '_' . $judulRentang . '_';

        if ($surat->isEmpty()) {
            $baris[] = '';
            $baris[] = 'Belum ada agenda di tanggal ini.';

            return ['teks' => implode("\n", $baris), 'jumlah' => 0];
        }

        // Kelompok per hari. Kegiatan beberapa hari muncul di tiap hari yang masuk rentang.
        $perHari = [];
        foreach ($surat as $s) {
            $mulai = Carbon::parse($s->tanggal_kegiatan)->startOfDay();
            $akhir = Carbon::parse($s->tanggal_selesai ?? $s->tanggal_kegiatan)->startOfDay();
            $hari = $mulai->max($dari->copy()->startOfDay());
            $batas = $akhir->min($sampai->copy()->startOfDay());
            for ($h = $hari->copy(); $h->lte($batas); $h->addDay()) {
                $perHari[$h->toDateString()][] = $s;
            }
        }
        ksort($perHari);

        $satuHari = count($perHari) === 1 && $dari->isSameDay($sampai);

        foreach ($perHari as $tgl => $daftar) {
            $baris[] = '';
            if (!$satuHari) {
                $baris[] = '📅 *' . Carbon::parse($tgl)->locale('id')->translatedFormat('l, j F Y') . '*';
            }
            foreach (array_values($daftar) as $i => $s) {
                if ($i > 0) {
                    $baris[] = '';
                }
                array_push($baris, ...self::item($s, $i + 1));
            }
        }

        return ['teks' => implode("\n", $baris), 'jumlah' => $surat->count()];
    }

    /** Baris-baris untuk satu surat. */
    private static function item(DisposisiSurat $s, int $no): array
    {
        $b = [];
        $b[] = "*{$no}. " . self::rapikan($s->perihal) . '*';

        if ($s->tanggal_selesai && !Carbon::parse($s->tanggal_selesai)->isSameDay(Carbon::parse($s->tanggal_kegiatan))) {
            $b[] = '🗓️ ' . $s->rentang_label;
        }
        $b[] = '🕘 ' . ($s->waktu_label ? str_replace(' - ', '–', $s->waktu_label) . ' WIB' : 'Waktu menyusul');

        $tempat = trim((string) $s->tempat);
        $link = trim((string) ($s->link_daring ?? ''));
        if ($link === '' && preg_match('~https?://\S+~i', $tempat, $m)) {
            $link = $m[0];
            $tempat = trim(str_replace($m[0], '', $tempat));
        }
        if ($tempat !== '') {
            $b[] = '📍 ' . self::rapikan($tempat);
        } elseif ($link !== '') {
            $b[] = '📍 Daring';
        }
        if ($link !== '') {
            $b[] = '🔗 ' . $link;
        }
        if (filled($s->asal_surat)) {
            $b[] = '🏢 Penyelenggara: ' . self::rapikan($s->asal_surat);
        }

        // Yang hadir: penerima akhir (bukan yang hanya meneruskan) + Eselon II yang ikut
        $pekerja = $s->disposisi->where('status', '!=', 'diteruskan');
        $ikut = $s->disposisi->filter(fn($d) => (bool) ($d->ikut ?? false));
        $nama = $ikut->concat($pekerja)->pluck('kepada.name')->filter()->unique()->values();
        $b[] = '👥 Hadir: ' . ($nama->isNotEmpty() ? $nama->implode(', ') : 'menunggu disposisi');

        $instruksi = $pekerja->flatMap(fn($d) => (array) ($d->instruksi ?? []))
            ->map(fn($k) => Disposisi::INSTRUKSI[$k] ?? null)->filter()->unique()->values();
        if ($instruksi->isNotEmpty()) {
            $b[] = '📝 ' . $instruksi->implode(', ');
        }

        $catatan = $s->disposisi->pluck('catatan')->map(fn($c) => trim((string) $c))->filter()->last();
        if ($catatan) {
            $b[] = '💬 _' . self::rapikan($catatan) . '_';
        }

        $nomor = collect([$s->nomor_surat ? 'No. ' . $s->nomor_surat : null])->filter()->implode('');
        if ($nomor !== '') {
            $b[] = '📄 ' . $nomor;
        }

        return $b;
    }

    /** Satu baris, tanpa spasi ganda, dan tanpa karakter format WA yang bikin teks berantakan. */
    private static function rapikan(?string $t): string
    {
        $t = preg_replace('/\s+/u', ' ', trim((string) $t));

        return str_replace(['*', '_', '~'], ['', ' ', '-'], $t);
    }
}
