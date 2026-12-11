<?php

namespace App\Http\Controllers\Concerns;

use App\Models\DisposisiSurat;
use App\Models\Iku;
use App\Models\SasaranKegiatan;
use App\Models\SuratTugas;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Dasar kegiatan (surat disposisi) + tag IKU untuk agenda dan memo mandiri.
 * Dipakai AgendaController dan MemoController.
 */
trait MengelolaIku
{
    private function adalahAdminIku(?User $u): bool
    {
        return in_array($u?->role, ['admin', 'super_admin'], true);
    }

    /** Daftar surat yang boleh dipilih sebagai dasar kegiatan (unit sendiri; admin semua). */
    protected function suratPilihan(?int $sertakanId = null): Collection
    {
        $u = auth()->user();

        return DisposisiSurat::query()
            ->when(!$this->adalahAdminIku($u), fn($q) => $q->where('unit_id', $u?->unit_id))
            ->whereNotNull('tanggal_kegiatan')
            ->where(fn($q) => $q
                ->whereDate('tanggal_kegiatan', '>=', now()->subDays(120))
                ->orWhere('id', $sertakanId))
            ->orderByDesc('tanggal_kegiatan')
            ->limit(200)
            ->get(['id', 'nomor_surat', 'perihal', 'tanggal_kegiatan', 'tanggal_selesai', 'tempat', 'iku_id', 'non_iku']);
    }

    /** Daftar surat tugas yang boleh dipilih sebagai dasar agenda (unit sendiri; admin semua). */
    protected function suratTugasPilihan(?int $sertakanId = null): Collection
    {
        return SuratTugas::query()
            ->with(['disposisiSurat:id,iku_id,non_iku', 'peserta:id,surat_tugas_id,pegawai_id'])
            ->where(fn($q) => $q->whereDate('tanggal_mulai', '>=', now()->subDays(120))->orWhere('id', $sertakanId))
            ->orderByDesc('tanggal_mulai')->orderByDesc('id')
            ->limit(200)
            ->get();
    }

    /**
     * Baca dan validasi dasar kegiatan + IKU dari form.
     *
     * @param  int         $tahun             tahun kegiatan (tanggal mulai agenda / tanggal memo)
     * @param  Model|null  $lama              record yang sedang diedit (IKU nonaktif miliknya tetap boleh)
     * @param  bool        $alasanTanpaSurat  true: tanpa surat wajib beralasan (agenda).
     *                                        false: memo mandiri sudah menjadi dasarnya sendiri.
     * @return array{surat_id:?int, iku_id:?int, non_iku:bool, iku_alasan:?string}
     */
    protected function bacaIkuKegiatan(Request $request, int $tahun, ?Model $lama = null, bool $alasanTanpaSurat = true): array
    {
        $user = $request->user();

        // ---- dasar surat tugas (agenda): surat disposisi asalnya ikut terpasang
        $st = null;
        $stDikirim = $request->exists('surat_tugas_id');
        if (filled($request->input('surat_tugas_id'))) {
            $st = SuratTugas::find((int) $request->input('surat_tugas_id')); // dibatasi unit (BelongsToUnit)
            if (!$st) {
                throw ValidationException::withMessages(['surat_tugas_id' => 'Surat tugasnya nggak ketemu.']);
            }
            if (blank($request->input('surat_id')) && $st->disposisi_surat_id) {
                $request->merge(['surat_id' => $st->disposisi_surat_id]);
            }
        }

        // ---- surat dasar (opsional)
        $surat = null;
        if (filled($request->input('surat_id'))) {
            $surat = DisposisiSurat::find((int) $request->input('surat_id'));
            $boleh = $surat && (
                $this->adalahAdminIku($user)
                || (int) $surat->unit_id === (int) $user?->unit_id
                || (int) ($lama?->surat_id) === $surat->id
            );
            if (!$boleh) {
                throw ValidationException::withMessages(['surat_id' => 'Surat disposisinya nggak ketemu.']);
            }
        }
        $hasil = ['surat_id' => $surat?->id];
        if ($stDikirim) {
            $hasil['surat_tugas_id'] = $st?->id;
        }

        // Master IKU tahun itu belum diisi: jangan menghalangi pembuatan agenda/memo.
        if (SasaranKegiatan::pilihan([$tahun], semuaUnit: true)->isEmpty()) {
            return $hasil + ['iku_id' => null, 'non_iku' => false, 'iku_alasan' => null];
        }

        // ---- IKU (wajib: IKU atau Non-IKU)
        $v = trim((string) $request->input('iku', ''));

        // Kegiatan yang berasal dari surat disposisi ber-tag: IKU mengikuti surat dan tidak boleh diubah
        // (form mengunci isiannya; di sini dijaga lagi supaya tidak bisa diakali lewat request manual).
        $tagSurat = $surat ? ($surat->iku_id ? (string) $surat->iku_id : ($surat->non_iku ? 'non' : '')) : '';
        $ikuDariSurat = $tagSurat !== '';
        if ($ikuDariSurat) {
            $v = $tagSurat;
        }

        if ($v === '') {
            throw ValidationException::withMessages(['iku' => 'Pilih IKU buat kegiatan ini dulu, atau Non-IKU kalau di luar IKU.']);
        }

        if ($v === 'non') {
            $ikuId = null;
            $non = true;
        } else {
            $iku = ctype_digit($v) ? Iku::find((int) $v) : null;
            if (!$iku || (!$ikuDariSurat && !$iku->aktif && (int) ($lama?->iku_id) !== $iku->id)) {
                throw ValidationException::withMessages(['iku' => 'IKU yang dipilih nggak valid. Coba pilih ulang, ya.']);
            }
            if (!$ikuDariSurat && (int) $iku->tahun !== $tahun) {
                throw ValidationException::withMessages([
                    'iku' => "IKU {$iku->nomor} adalah IKU tahun {$iku->tahun}, sedangkan kegiatan ini bertahun {$tahun}. Pilih IKU tahun {$tahun}.",
                ]);
            }
            $ikuId = $iku->id;
            $non = false;
        }

        // ---- alasan: wajib bila tanpa surat (agenda) atau IKU berbeda dari tag di surat
        $pilihan = $non ? 'non' : (string) $ikuId;
        $perluAlasan = ($surat || $st) ? ($surat && $tagSurat !== '' && $tagSurat !== $pilihan) : $alasanTanpaSurat;
        $alasan = trim((string) $request->input('iku_alasan', ''));

        if ($perluAlasan && $alasan === '') {
            throw ValidationException::withMessages([
                'iku_alasan' => $surat
                    ? 'Isi alasan: IKU berbeda dari IKU di surat disposisi.'
                    : 'Isi alasan: kegiatan ini tidak berasal dari surat disposisi.'
            ]);
        }

        return $hasil + [
            'iku_id' => $ikuId,
            'non_iku' => $non,
            'iku_alasan' => $perluAlasan ? Str::limit($alasan, 255, '') : null,
        ];
    }
}
