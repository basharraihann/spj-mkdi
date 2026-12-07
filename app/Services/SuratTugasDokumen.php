<?php

namespace App\Services;

use App\Models\SuratTugas;
use App\Support\Tanggal;

/**
 * Menyiapkan data dokumen Surat Tugas (dipakai PDF, pratinjau live, dan tampilan setelah simpan).
 * Satu bentuk data untuk surat yang sudah tersimpan maupun isian form yang belum disimpan.
 */
class SuratTugasDokumen
{
    public static function dariModel(SuratTugas $st): array
    {
        $st->loadMissing('peserta');

        return self::susun([
            'nomor' => $st->nomor,
            'tanggal_surat' => $st->tanggal_surat,
            'tempat_ttd' => $st->tempat_ttd,
            'kegiatan' => $st->kegiatan,
            'tempat' => $st->tempat,
            'tanggal_mulai' => $st->tanggal_mulai,
            'tanggal_selesai' => $st->tanggal_selesai,
            'dasar' => $st->dasar ?? [],
            'penandatangan_jabatan' => $st->penandatangan_jabatan,
            'penandatangan_nama' => $st->penandatangan_nama,
            'peserta' => $st->peserta->map(fn($p) => [
                'nama' => $p->nama, 'nip' => $p->nip, 'golongan' => $p->golongan, 'jabatan' => $p->jabatan,
                'tanggal_mulai' => $p->tanggal_mulai, 'tanggal_selesai' => $p->tanggal_selesai,
            ])->all(),
        ]);
    }

    /** @param array<string,mixed> $in isian form (boleh belum lengkap) */
    public static function dariInput(array $in): array
    {
        return self::susun($in);
    }

    private static function susun(array $in): array
    {
        $mulai = $in['tanggal_mulai'] ?? null;
        $selesai = $in['tanggal_selesai'] ?? null;
        $rentang = Tanggal::rentang($mulai, $selesai);

        $peserta = [];
        foreach ((array) ($in['peserta'] ?? []) as $p) {
            if (trim((string) ($p['nama'] ?? '')) === '') {
                continue;
            }
            $pm = $p['tanggal_mulai'] ?? null ?: $mulai;
            $ps = ($p['tanggal_mulai'] ?? null) ? ($p['tanggal_selesai'] ?? null) : $selesai;
            $nip = trim((string) ($p['nip'] ?? ''));
            $peserta[] = [
                'nama' => trim((string) $p['nama']),
                'nip' => $nip,
                'golongan' => trim((string) ($p['golongan'] ?? '')) ?: '-',
                'jabatan' => trim((string) ($p['jabatan'] ?? '')),
                'tanggal' => Tanggal::rentang($pm, $ps),
            ];
        }

        $dasar = array_values(array_filter(array_map(fn($d) => trim((string) $d), (array) ($in['dasar'] ?? [])), fn($d) => $d !== ''));

        $tglSurat = $in['tanggal_surat'] ?? null;
        $tahun = $mulai ? (int) \Illuminate\Support\Carbon::parse($mulai)->year : (int) now()->year;

        return [
            'nomor' => trim((string) ($in['nomor'] ?? '')),
            'tempat_ttd' => trim((string) ($in['tempat_ttd'] ?? '')) ?: 'Jakarta',
            'tanggal_surat' => Tanggal::panjang($tglSurat),
            'kegiatan' => trim((string) ($in['kegiatan'] ?? '')),
            'tempat' => trim((string) ($in['tempat'] ?? '')),
            'rentang' => $rentang,
            'tahun' => $tahun,
            'dasar' => $dasar,
            'peserta' => $peserta,
            'tunggal' => count($peserta) === 1,
            'ttd_jabatan' => trim((string) ($in['penandatangan_jabatan'] ?? '')),
            'ttd_nama' => trim((string) ($in['penandatangan_nama'] ?? '')),
        ];
    }
}
