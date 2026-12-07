<?php

namespace App\Services;

use App\Models\DisposisiSurat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Baca surat / undangan (PDF, JPG, PNG) dengan AI lalu kembalikan isian form disposisi.
 *
 * - Gemini membaca berkasnya langsung (termasuk PDF hasil scan dan foto surat).
 * - Kalau Gemini gagal / belum dipasang dan berkasnya PDF berteks, teks PDF dikirim ke Groq sebagai cadangan.
 * - Jawaban AI TIDAK dipercaya mentah-mentah: setiap kolom dinormalisasi & divalidasi di sini,
 *   yang meragukan dibuang (dibiarkan kosong supaya diisi manual).
 * - Berkas tidak disimpan; hanya dibaca untuk mengisi form.
 */
class BacaUndangan
{
    public const MIME = ['application/pdf', 'image/jpeg', 'image/png'];

    /** Jenis dokumen yang boleh ditebak AI (sesuai pilihan yang tampil di form). */
    private const JENIS = ['surat_masuk', 'nota_dinas'];

    private const BATAS_TEKS_GROQ = 15000; // karakter teks PDF yang dikirim ke Groq

    /** Panjang maksimum tiap kolom, mengikuti aturan validasi di DisposisiController. */
    private const PANJANG = [
        'nomor_surat' => 150,
        'asal_surat' => 255,
        'perihal' => 2000,
        'isi_ringkas' => 5000,
        'lampiran' => 150,
        'tempat' => 255,
    ];

    public static function siap(): bool
    {
        return RingkasAi::siap() || RingkasAi::siapGroq();
    }

    /**
     * @return array<string, string> kolom form => nilai (hanya kolom yang berhasil dibaca)
     *
     * @throws RuntimeException dengan pesan yang ramah untuk ditampilkan ke pengguna
     */
    public static function baca(string $pathAbsolut, string $mime): array
    {
        if (!self::siap()) {
            throw new RuntimeException('Fitur baca otomatis belum aktif karena API key AI belum dipasang. Isi manual dulu, ya.');
        }
        if (!in_array($mime, self::MIME, true)) {
            throw new RuntimeException('Format ini belum bisa dibaca AI. Pakai PDF, JPG, atau PNG, ya.');
        }

        $prompt = self::prompt();

        // Teks PDF untuk cadangan Groq (Groq tidak bisa membaca berkas / gambar)
        $promptGroq = null;
        if ($mime === 'application/pdf') {
            $teks = trim((string) PdfTeks::dari($pathAbsolut));
            if (mb_strlen($teks) >= 80) {
                $promptGroq = $prompt . "\n\nTEKS SURAT:\n" . mb_substr($teks, 0, self::BATAS_TEKS_GROQ);
            }
        }

        if (!RingkasAi::siap() && $promptGroq === null) {
            throw new RuntimeException('Surat ini berupa gambar/scan, dan AI yang bisa membacanya (Gemini) belum dipasang. Isi manual dulu, ya.');
        }

        $jawaban = RingkasAi::tanya([
            ['type' => 'text', 'text' => $prompt],
            [
                'type' => $mime === 'application/pdf' ? 'document' : 'image',
                'data' => base64_encode((string) file_get_contents($pathAbsolut)),
                'mime_type' => $mime,
            ],
        ], $promptGroq);

        $mentah = self::uraiJson($jawaban);
        if ($mentah === null) {
            Log::warning('BacaUndangan: jawaban AI bukan JSON: ' . mb_substr($jawaban, 0, 300));
            throw new RuntimeException('AI-nya agak bingung baca surat ini. Coba upload ulang, atau isi manual aja.');
        }

        return self::normalisasi($mentah);
    }

    private static function prompt(): string
    {
        $hariIni = now()->toDateString();

        return <<<TXT
Kamu membantu staf Tata Usaha instansi pemerintah mencatat surat masuk (biasanya undangan rapat/kegiatan).
Baca surat terlampir, lalu kembalikan HANYA satu objek JSON (tanpa markdown, tanpa penjelasan) dengan kunci berikut.
Isi null kalau informasinya tidak tertulis jelas di surat. JANGAN menebak atau mengarang.

{
  "nomor_surat": "nomor surat persis seperti tertulis",
  "asal_surat": "instansi/unit pengirim surat (nama lengkap, bukan nama orang penanda tangan kecuali tidak ada instansinya)",
  "tanggal_surat": "YYYY-MM-DD, tanggal surat dibuat",
  "perihal": "isi baris 'Hal'/'Perihal' surat",
  "isi_ringkas": "ringkasan 2-4 kalimat bahasa Indonesia: maksud surat, agenda/acara, siapa yang diminta hadir, dan hal penting lain (mis. konfirmasi kehadiran, narahubung, Meeting ID & passcode, dress code). Teks biasa tanpa markdown.",
  "sifat": "biasa | segera | sangat_segera | rahasia (sesuai baris 'Sifat' di surat; null kalau tidak tertulis)",
  "lampiran": "isi baris 'Lampiran' (mis. '1 berkas'); null kalau '-' atau tidak ada",
  "jenis": "surat_masuk | nota_dinas (nota_dinas hanya kalau dokumennya berjudul Nota Dinas)",
  "tanggal_kegiatan": "YYYY-MM-DD, hari pertama acara",
  "tanggal_selesai": "YYYY-MM-DD, hari terakhir acara kalau lebih dari sehari; null kalau sehari",
  "waktu_mulai": "HH:MM format 24 jam WIB",
  "waktu_selesai": "HH:MM format 24 jam WIB; null kalau tertulis 'selesai' atau tidak ada",
  "tempat": "lokasi acara singkat (gedung, ruang, kota). Kalau daring tulis 'Daring (Zoom)' atau sejenisnya; kalau hybrid sebut keduanya",
  "link_daring": "URL Zoom/Meet/Teams lengkap diawali https://; null kalau tidak ada",
  "batas_waktu": "YYYY-MM-DD, hanya kalau surat menyebut tenggat (mis. batas konfirmasi/pengiriman data)"
}

Catatan:
- Hari ini {$hariIni}. Kalau tahun tidak ditulis di tanggal acara, pakai tahun dari tanggal surat.
- Kalau jam memakai WITA/WIT, ubah ke WIB (WITA -1 jam, WIT -2 jam) dan sebutkan jam aslinya di isi_ringkas.
- Kalau ada beberapa sesi/hari dengan jam berbeda, pakai jam sesi pertama dan jelaskan sisanya di isi_ringkas.
TXT;
    }

    /** Ambil objek JSON dari jawaban AI (kadang dibungkus ```json ... ``` atau ada teks pembuka). */
    public static function uraiJson(string $teks): ?array
    {
        $teks = trim($teks);
        $teks = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $teks) ?? $teks;

        $awal = strpos($teks, '{');
        $akhir = strrpos($teks, '}');
        if ($awal === false || $akhir === false || $akhir <= $awal) {
            return null;
        }

        $data = json_decode(substr($teks, $awal, $akhir - $awal + 1), true);

        return is_array($data) ? $data : null;
    }

    /**
     * Rapikan & saring jawaban AI supaya aman dimasukkan ke form.
     *
     * @return array<string, string>
     */
    public static function normalisasi(array $m): array
    {
        $hasil = [];

        foreach (self::PANJANG as $kolom => $maks) {
            $nilai = self::teks($m[$kolom] ?? null, $kolom === 'isi_ringkas');
            if ($nilai !== null) {
                $hasil[$kolom] = mb_substr($nilai, 0, $maks);
            }
        }

        foreach (['tanggal_surat', 'tanggal_kegiatan', 'tanggal_selesai', 'batas_waktu'] as $kolom) {
            if ($t = self::tanggal($m[$kolom] ?? null)) {
                $hasil[$kolom] = $t;
            }
        }

        // Rentang kegiatan: selesai harus setelah mulai; sehari saja = kosong
        if (isset($hasil['tanggal_selesai']) && (!isset($hasil['tanggal_kegiatan']) || $hasil['tanggal_selesai'] <= $hasil['tanggal_kegiatan'])) {
            unset($hasil['tanggal_selesai']);
        }

        // Jam hanya berarti kalau ada tanggal kegiatan (sama seperti saat disimpan)
        if (isset($hasil['tanggal_kegiatan'])) {
            foreach (['waktu_mulai', 'waktu_selesai'] as $kolom) {
                if ($w = self::waktu($m[$kolom] ?? null)) {
                    $hasil[$kolom] = $w;
                }
            }
            if (isset($hasil['waktu_mulai'], $hasil['waktu_selesai']) && $hasil['waktu_selesai'] <= $hasil['waktu_mulai']) {
                unset($hasil['waktu_selesai']);
            }
            if (!isset($hasil['waktu_mulai'])) {
                unset($hasil['waktu_selesai']);
            }
        }

        $link = self::teks($m['link_daring'] ?? null);
        if ($link && mb_strlen($link) <= 500 && preg_match('#^https?://#i', $link) && filter_var($link, FILTER_VALIDATE_URL)) {
            $hasil['link_daring'] = $link;
        }

        $sifat = strtolower(str_replace([' ', '-'], '_', (string) self::teks($m['sifat'] ?? null)));
        if (array_key_exists($sifat, DisposisiSurat::SIFAT)) {
            $hasil['sifat'] = $sifat;
        }

        $jenis = strtolower((string) self::teks($m['jenis'] ?? null));
        if (in_array($jenis, self::JENIS, true)) {
            $hasil['jenis'] = $jenis;
        }

        return $hasil;
    }

    private static function teks(mixed $v, bool $multiBaris = false): ?string
    {
        if (!is_scalar($v)) {
            return null;
        }
        $v = strip_tags((string) $v);
        $v = $multiBaris
            ? trim(preg_replace("/[ \t]+/u", ' ', preg_replace("/\n{3,}/", "\n\n", str_replace("\r", '', $v)) ?? $v) ?? $v)
            : trim(preg_replace('/\s+/u', ' ', $v) ?? $v);

        if ($v === '' || in_array(mb_strtolower($v), ['-', 'null', 'none', 'n/a', 'tidak ada', 'tidak tertulis'], true)) {
            return null;
        }

        return $v;
    }

    private static function tanggal(mixed $v): ?string
    {
        $v = self::teks($v);
        if (!$v || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $p) || !checkdate((int) $p[2], (int) $p[3], (int) $p[1])) {
            return null;
        }
        $tahun = (int) $p[1];
        if ($tahun < 2000 || $tahun > (int) Carbon::now()->year + 5) {
            return null;
        }

        return $v;
    }

    private static function waktu(mixed $v): ?string
    {
        $v = self::teks($v);
        if (!$v || !preg_match('/^([01]?\d|2[0-3])[:.]([0-5]\d)$/', $v, $p)) {
            return null;
        }

        return sprintf('%02d:%02d', (int) $p[1], (int) $p[2]);
    }
}
