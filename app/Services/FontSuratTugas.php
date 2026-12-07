<?php

namespace App\Services;

use Dompdf\Dompdf;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Font Bookman Old Style & Arial untuk Surat Tugas (PDF dan pratinjau).
 *
 * - siapkan(): salin TTF dari folder font sistem (C:\Windows\Fonts di Laragon) ke public/fonts,
 *   supaya pratinjau di browser bisa memuatnya lewat URL.
 * - daftarkan(): daftarkan TTF itu ke DomPDF secara manual, satu per satu, dengan pengaman.
 *   Folder cache DomPDF (storage/fonts) dibuat dulu bila belum ada (penyebab error 500 "fopen ... .ufm").
 *   Font yang gagal didaftarkan dilewati saja; PDF otomatis memakai DejaVu Serif/Sans sebagai cadangan,
 *   jadi PDF tidak pernah gagal gara-gara font.
 */
class FontSuratTugas
{
    /** [keluarga, file, tebal, miring] */
    public const FILE = [
        ['Bookman Old Style', 'BOOKOS.TTF', 'normal', 'normal'],
        ['Bookman Old Style', 'BOOKOSB.TTF', 'bold', 'normal'],
        ['Bookman Old Style', 'BOOKOSI.TTF', 'normal', 'italic'],
        ['Bookman Old Style', 'BOOKOSBI.TTF', 'bold', 'italic'],
        ['Arial', 'arial.ttf', 'normal', 'normal'],
        ['Arial', 'arialbd.ttf', 'bold', 'normal'],
    ];

    /** Font yang file TTF-nya tersedia di public/fonts. */
    public static function tersedia(): array
    {
        return array_values(array_filter(self::FILE, fn($f) => is_file(public_path('fonts/' . $f[1]))));
    }

    /** Salin TTF yang belum ada dari folder font sistem ke public/fonts. Tidak pernah melempar error. */
    public static function siapkan(): void
    {
        try {
            $tujuan = public_path('fonts');
            $kurang = array_filter(array_column(self::FILE, 1), fn($f) => !is_file($tujuan . '/' . $f));
            if (!$kurang) {
                return;
            }

            $sumber = array_unique(array_filter([
                getenv('WINDIR') ? rtrim(getenv('WINDIR'), '\\/') . '/Fonts' : null,
                'C:/Windows/Fonts',
                '/usr/share/fonts/truetype/msttcorefonts',
                '/usr/share/fonts/truetype/bookman',
                '/usr/local/share/fonts',
            ]));

            foreach ($kurang as $f) {
                foreach ($sumber as $dir) {
                    // Nama file di Windows tidak peka huruf besar/kecil, di Linux peka: coba beberapa variasi.
                    foreach (array_unique([$f, strtolower($f), strtoupper($f)]) as $nama) {
                        $asal = $dir . '/' . $nama;
                        if (@is_file($asal)) {
                            if (!is_dir($tujuan)) {
                                @mkdir($tujuan, 0755, true);
                            }
                            @copy($asal, $tujuan . '/' . $f);
                            continue 3;
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            Log::warning('Font surat tugas: gagal menyalin font sistem. ' . $e->getMessage());
        }
    }

    /**
     * Daftarkan font ke DomPDF. Mengembalikan daftar keluarga font yang berhasil (mis. ['Bookman Old Style', 'Arial']).
     * Keluarga yang tidak lengkap/gagal tidak dipakai di template (jatuh ke DejaVu).
     */
    public static function daftarkan(Dompdf $dompdf): array
    {
        $opsi = $dompdf->getOptions();
        foreach (array_unique([$opsi->getFontDir(), $opsi->getFontCache()]) as $dir) {
            if ($dir && !is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (!$dir || !is_dir($dir) || !is_writable($dir)) {
                Log::warning("Font surat tugas: folder cache font DomPDF tidak bisa ditulis ({$dir}), pakai font cadangan.");

                return [];
            }
        }

        $metrics = $dompdf->getFontMetrics();
        $berhasil = [];
        $gagal = [];

        foreach (self::tersedia() as [$fam, $file, $weight, $style]) {
            $path = public_path('fonts/' . $file);
            set_error_handler(fn($no, $pesan) => throw new \ErrorException($pesan, 0, $no));
            try {
                $ok = $metrics->registerFont(['family' => $fam, 'weight' => $weight, 'style' => $style], $path);
            } catch (Throwable $e) {
                $ok = false;
                Log::warning("Font surat tugas: {$file} gagal didaftarkan ke DomPDF. " . $e->getMessage());
            } finally {
                restore_error_handler();
            }
            $ok ? $berhasil[$fam] = true : $gagal[$fam] = true;
        }

        // Pakai keluarga font hanya bila semua gayanya berhasil (biar tidak campur aduk dengan DejaVu).
        return array_keys(array_diff_key($berhasil, $gagal));
    }
}
