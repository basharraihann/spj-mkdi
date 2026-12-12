<?php

namespace App\Support;

/**
 * Tahun anggaran (TA) yang dipilih saat login, disimpan di session.
 * Halaman daftar (agenda, memo, monitoring, disposisi, surat tugas, kinerja, IKU, realisasi anggaran)
 * memakai tahun ini sebagai penyaring / nilai bawaan. Bisa diganti dari menu navigasi.
 */
class TahunAnggaran
{
    public const KUNCI = 'tahun_anggaran';

    public static function aktif(): int
    {
        $tahun = (int) session(self::KUNCI, 0);

        return self::sah($tahun) ? $tahun : (int) now()->year;
    }

    /**
     * Tanggal acuan untuk halaman berbasis tanggal (kalender, jadwal pegawai, matriks):
     * - TA = tahun berjalan  -> hari ini;
     * - TA sudah lewat       -> 1 Desember TA itu (akhir tahun, data paling lengkap);
     * - TA tahun depan       -> 1 Januari TA itu.
     */
    public static function tanggalAcuan(): \Carbon\Carbon
    {
        $ta = self::aktif();
        $kini = now();

        if ($ta === (int) $kini->year) {
            return $kini->copy()->startOfDay();
        }

        return \Carbon\Carbon::create($ta, $ta < $kini->year ? 12 : 1, 1)->startOfDay();
    }

    /** Parameter alamat yang menyimpan tanggal/tahun; dibuang saat tahun anggaran diganti. */
    public const PARAM_TANGGAL = ['tahun', 'tanggal', 'dari', 'sampai', 'bulan', 'start', 'end', 'minggu', 'hari'];

    public static function set(int $tahun): void
    {
        if (self::sah($tahun)) {
            session([self::KUNCI => $tahun]);
        }
    }

    /** Pilihan tahun: 3 tahun ke belakang sampai tahun depan, terbaru dulu. */
    public static function pilihan(): array
    {
        $kini = (int) now()->year;

        return range($kini + 1, $kini - 3);
    }

    public static function sah(int $tahun): bool
    {
        return in_array($tahun, self::pilihan(), true);
    }
}
