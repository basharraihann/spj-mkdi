<?php

namespace App\Services;

use Throwable;

/**
 * Mengambil teks dari berkas PDF (lampiran laporan disposisi).
 * Urutan: smalot/pdfparser (jika terpasang) -> perintah pdftotext (jika ada) -> null.
 * PDF hasil scan (gambar) tidak punya teks dan tidak di-OCR, hasilnya null.
 */
class PdfTeks
{
    public const BATAS = 200000; // karakter

    public static function dari(string $pathAbsolut): ?string
    {
        if (!is_file($pathAbsolut)) {
            return null;
        }

        $teks = self::lewatParser($pathAbsolut) ?? self::lewatPdftotext($pathAbsolut);
        if ($teks === null) {
            return null;
        }

        $teks = preg_replace("/[ \t]+/u", ' ', $teks) ?? $teks;
        $teks = preg_replace("/\n{3,}/", "\n\n", $teks) ?? $teks;
        $teks = trim($teks);

        return $teks === '' ? null : mb_substr($teks, 0, self::BATAS);
    }

    private static function lewatParser(string $path): ?string
    {
        if (!class_exists(\Smalot\PdfParser\Parser::class)) {
            return null;
        }

        try {
            $teks = (new \Smalot\PdfParser\Parser())->parseFile($path)->getText();

            return is_string($teks) && trim($teks) !== '' ? $teks : null;
        } catch (Throwable) {
            return null;
        }
    }

    private static function lewatPdftotext(string $path): ?string
    {
        if (!function_exists('shell_exec') || str_contains((string) ini_get('disable_functions'), 'shell_exec')) {
            return null;
        }

        try {
            $hasil = @shell_exec('pdftotext -layout -enc UTF-8 ' . escapeshellarg($path) . ' - 2>/dev/null');

            return is_string($hasil) && trim($hasil) !== '' ? $hasil : null;
        } catch (Throwable) {
            return null;
        }
    }
}
