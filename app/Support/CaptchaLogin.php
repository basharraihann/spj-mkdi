<?php

namespace App\Support;

use Illuminate\Http\Response;

/**
 * Captcha gambar sederhana untuk form login, dibuat sendiri dengan GD
 * (tanpa layanan luar, jadi tetap jalan di jaringan kantor tanpa internet).
 *
 * - Kode 5 karakter tanpa huruf/angka yang mirip (0/O, 1/I/L, 5/S, 2/Z, 8/B).
 * - Yang disimpan di sesi hanya hash-nya; kode hanya berlaku untuk satu kali percobaan login.
 * - Sesi menyimpan 2 kode terakhir: halaman login mengambil satu gambar cadangan di latar belakang,
 *   jadi tombol "ganti kode" bisa langsung menukar gambar tanpa menunggu server.
 */
class CaptchaLogin
{
    public const KUNCI = 'captcha_login';

    private const HURUF = 'ACDEFGHJKMNPQRTUVWXY34679';

    private const PANJANG = 5;

    /** Gambar PNG captcha baru (sekaligus menyimpan kodenya di sesi). */
    public static function gambar(): Response
    {
        $kode = '';
        for ($i = 0; $i < self::PANJANG; $i++) {
            $kode .= self::HURUF[random_int(0, strlen(self::HURUF) - 1)];
        }
        $daftar = (array) session(self::KUNCI, []);
        $daftar[] = hash('sha256', $kode);
        session()->put(self::KUNCI, array_slice($daftar, -2));

        // Digambar kecil dengan font bawaan GD lalu diperbesar (tanpa file font tambahan)
        $kecilW = 100;
        $kecilH = 26;
        $kecil = imagecreatetruecolor($kecilW, $kecilH);
        imagefill($kecil, 0, 0, imagecolorallocate($kecil, 241, 245, 249));

        $x = 8;
        for ($i = 0; $i < self::PANJANG; $i++) {
            $warna = imagecolorallocate($kecil, random_int(20, 70), random_int(40, 90), random_int(110, 170));
            imagestring($kecil, 5, $x, random_int(2, 9), $kode[$i], $warna);
            $x += random_int(16, 19);
        }

        $skala = 2;
        $w = $kecilW * $skala;
        $h = $kecilH * $skala;
        $img = imagecreatetruecolor($w, $h);
        imagecopyresampled($img, $kecil, 0, 0, 0, 0, $w, $h, $kecilW, $kecilH);
        imagedestroy($kecil);

        // Garis dan titik pengganggu supaya tidak mudah dibaca mesin
        for ($i = 0; $i < 5; $i++) {
            $c = imagecolorallocatealpha($img, random_int(90, 160), random_int(110, 170), random_int(170, 220), 50);
            imagesetthickness($img, random_int(1, 2));
            imageline($img, random_int(0, intdiv($w, 3)), random_int(0, $h), random_int(intdiv($w * 2, 3), $w), random_int(0, $h), $c);
        }
        for ($i = 0; $i < 220; $i++) {
            $c = imagecolorallocatealpha($img, random_int(80, 200), random_int(80, 200), random_int(120, 230), 60);
            imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), $c);
        }

        ob_start();
        imagepng($img);
        imagedestroy($img);
        $png = ob_get_clean();

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    /** Cocokkan isian pengguna (huruf besar/kecil sama saja). Kode langsung hangus setelah dicek. */
    public static function cocok(?string $isian): bool
    {
        $daftar = (array) session()->pull(self::KUNCI, []);
        $isian = strtoupper(preg_replace('/\s+/', '', (string) $isian));
        if ($isian === '') {
            return false;
        }

        $cocok = false;
        foreach ($daftar as $hash) {
            $cocok = (is_string($hash) && hash_equals($hash, hash('sha256', $isian))) || $cocok;
        }

        return $cocok;
    }
}
