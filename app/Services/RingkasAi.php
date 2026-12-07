<?php

namespace App\Services;

use App\Models\DisposisiSurat;
use App\Models\KinerjaRingkasan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Ringkasan hasil kegiatan/rapat memakai AI gratis (Google Gemini lewat Google AI Studio).
 * Pasang di .env:  GEMINI_API_KEY=...   (buat di https://aistudio.google.com/apikey, gratis)
 * Opsional:        GEMINI_MODEL=gemini-4-hydrogen
 *                  GEMINI_MODEL_CADANGAN=gemini-3.8-flash,gemini-3.5-flash-lite
 * Cadangan terakhir (khusus teks): Groq -> GROQ_API_KEY=... (https://console.groq.com/keys)
 * Sumber teks: laporan disposisi yang sudah selesai + teks PDF lampiran laporan.
 * Untuk prototipe, isi yang dikirim ke AI dibatasi supaya hemat kuota.
 */
class RingkasAi
{
    private const BATAS_TOTAL = 24000;   // karakter bahan yang dikirim
    private const BATAS_PDF = 2500;      // karakter teks PDF per laporan

    public static function siap(): bool
    {
        return (string) config('services.gemini.key') !== '';
    }

    /** Groq dipakai sebagai cadangan khusus untuk ringkasan teks (tidak untuk baca PDF/foto). */
    public static function siapGroq(): bool
    {
        return (string) config('services.groq.key') !== '';
    }

    /** Buat ringkasan, simpan ke kolom isi. Melempar RuntimeException kalau gagal. */
    public static function ringkas(KinerjaRingkasan $ringkasan): string
    {
        if (!self::siap() && !self::siapGroq()) {
            throw new RuntimeException('API key AI belum dipasang. Isi GEMINI_API_KEY di file .env.');
        }

        $surat = DisposisiSurat::with(['iku', 'disposisi' => fn($q) => $q->with('kepada')])
            ->whereIn('id', $ringkasan->surat_ids ?? [])
            ->get();

        $bahan = self::susunBahan($surat);
        if (trim($bahan) === '') {
            throw new RuntimeException('Belum ada laporan disposisi yang diselesaikan untuk diringkas.');
        }

        $prompt = "Kamu asisten penyusun laporan kinerja instansi pemerintah. Berdasarkan bahan kegiatan dan laporan tindak lanjut di bawah, "
            . "tulis ringkasan dalam bahasa Indonesia baku, ringkas dan faktual (jangan mengarang di luar bahan).\n\n"
            . "Format:\n1. Ringkasan umum (2-4 kalimat).\n2. Poin utama per kegiatan (bullet, sebut tanggal dan hasilnya).\n"
            . "3. Tindak lanjut / catatan penting (jika ada).\n\nBAHAN:\n" . $bahan;

        $teks = self::ringkasTeks($prompt);

        $ringkasan->update(['isi' => $teks]);

        return $teks;
    }

    /**
     * Coba Gemini dulu (termasuk model cadangannya). Kalau tetap gagal dan GROQ_API_KEY terisi,
     * pakai Groq. Kalau semuanya gagal, tampilkan pesan error Gemini yang asli.
     */
    private static function ringkasTeks(string $prompt): string
    {
        return self::tanya([['type' => 'text', 'text' => $prompt]], $prompt);
    }

    /**
     * Pintu umum ke AI (dipakai ringkasan kinerja & baca undangan disposisi).
     * $parts dikirim ke Gemini (boleh berisi PDF/gambar). Kalau Gemini gagal / belum dipasang dan
     * $promptGroq diisi, Groq dipakai sebagai cadangan (Groq hanya menerima teks).
     */
    public static function tanya(array $parts, ?string $promptGroq = null): string
    {
        $galat = null;

        if (self::siap()) {
            try {
                return self::panggil($parts);
            } catch (RuntimeException $e) {
                $galat = $e;
                \Illuminate\Support\Facades\Log::warning('Gemini gagal: ' . mb_substr($e->getMessage(), 0, 200));
            }
        }

        if ($promptGroq !== null && trim($promptGroq) !== '' && self::siapGroq()) {
            try {
                return self::panggilGroq($promptGroq);
            } catch (Throwable $g) {
                \Illuminate\Support\Facades\Log::warning('Groq gagal: ' . mb_substr($g->getMessage(), 0, 200));
            }
        }

        throw $galat ?? new RuntimeException('Layanan AI tidak dapat dihubungi. Coba lagi sebentar.');
    }

    private static function susunBahan(Collection $surat): string
    {
        $out = '';
        foreach ($surat as $s) {
            $tgl = $s->tanggal_kegiatan ?? $s->tanggal_terima;
            $blok = '## ' . $s->perihal . ($tgl ? ' (' . \Illuminate\Support\Carbon::parse($tgl)->translatedFormat('d F Y') . ')' : '') . "\n";
            if ($s->asal_surat) {
                $blok .= 'Asal: ' . $s->asal_surat . "\n";
            }
            if ($s->tempat) {
                $blok .= 'Tempat: ' . $s->tempat . "\n";
            }
            if ($s->iku) {
                $blok .= 'IKU ' . $s->iku->nomor . ': ' . $s->iku->nama . "\n";
            }
            if ($s->isi_ringkas) {
                $blok .= 'Isi surat: ' . Str::limit($s->isi_ringkas, 800) . "\n";
            }

            $laporan = $s->disposisi->where('ikut', 0)->whereNotNull('selesai_at')->unique('laporan');
            foreach ($laporan as $d) {
                $blok .= '- Laporan ' . ($d->kepada->name ?? '-') . ': ' . ($d->laporan ?: '(tanpa teks)') . "\n";
                if ($d->laporan_file_teks ?? null) {
                    $blok .= '  Isi lampiran PDF: ' . Str::limit(preg_replace('/\s+/u', ' ', $d->laporan_file_teks), self::BATAS_PDF) . "\n";
                }
                if ($d->laporan_link ?? null) {
                    $blok .= '  Link dokumen: ' . $d->laporan_link . "\n";
                }
            }
            if ($laporan->isEmpty()) {
                $blok .= "(belum ada laporan selesai)\n";
            }

            if (mb_strlen($out) + mb_strlen($blok) > self::BATAS_TOTAL) {
                $out .= "\n[bahan lainnya dipotong karena terlalu panjang]";
                break;
            }
            $out .= $blok . "\n";
        }

        // Tidak ada satu pun laporan selesai = tidak ada yang layak diringkas
        return str_contains($out, '- Laporan ') ? $out : '';
    }

    /**
     * Baca lampiran laporan (PDF / foto / hasil scan) dan tuliskan sebagai teks laporan tindak lanjut.
     * Gemini membaca isi berkas langsung (termasuk tulisan di gambar / PDF scan).
     */
    public static function dariBerkas(string $pathAbsolut, string $mime): string
    {
        if (!self::siap()) {
            throw new RuntimeException('API key AI belum dipasang. Isi GEMINI_API_KEY di file .env.');
        }
        if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
            throw new RuntimeException('Format ini belum bisa dibaca AI. Gunakan PDF, JPG, atau PNG.');
        }

        $prompt = "Berkas terlampir adalah dokumen hasil tindak lanjut sebuah disposisi (mis. notulen, laporan, daftar hadir, foto kegiatan). "
            . "Transkripsikan isinya selengkap mungkin sebagai LAPORAN TINDAK LANJUT dalam bahasa Indonesia, mempertahankan urutan, angka, nama, dan keputusan penting. "
            . "Tulis rapi sebagai teks biasa tanpa markdown (tanpa tanda # atau **). Jangan mengarang hal yang tidak ada di dokumen.";

        return self::panggil([
            ['type' => 'text', 'text' => $prompt],
            [
                'type' => $mime === 'application/pdf' ? 'document' : 'image',
                'data' => base64_encode((string) file_get_contents($pathAbsolut)),
                'mime_type' => $mime,
            ],
        ]);
    }

    private static function panggil(array $parts): string
    {
        $utama = config('services.gemini.model') ?: 'gemini-4-hydrogen';
        // Model cadangan (dipisah koma) dipakai kalau model utama sibuk (503) / kuotanya habis (429) / tidak ada (404)
        $cadangan = array_filter(array_map('trim', explode(',', (string) config('services.gemini.model_cadangan'))));
        $daftar = array_values(array_unique(array_merge([$utama], $cadangan)));

        // Urutan: GEMINI_CA_BUNDLE (kalau filenya ada) -> storage/app/cacert.pem bawaan project -> bawaan PHP.
        $opsi = [];
        $ca = config('services.gemini.ca_bundle');
        if (!$ca || !is_file($ca)) {
            $ca = is_file(storage_path('app/cacert.pem')) ? storage_path('app/cacert.pem') : null;
        }
        if ($ca) {
            $opsi['verify'] = $ca;
        }

        // Model AI bisa berpikir lama + coba ulang: longgarkan batas waktu PHP (bawaan 30 dtk)
        @set_time_limit(300);

        $res = null;
        $model = $utama;
        foreach ($daftar as $i => $model) {
            $adaBerikut = $i < count($daftar) - 1;

            // Server Google kadang sibuk (503): coba lagi beberapa kali sebelum pindah model
            for ($coba = 1; $coba <= 3; $coba++) {
                try {
                    $res = self::kirim($model, $parts, $opsi);
                } catch (RuntimeException $e) {
                    // Timeout / koneksi gagal: coba model berikutnya kalau ada, kalau tidak lempar errornya
                    if ($adaBerikut) {
                        \Illuminate\Support\Facades\Log::warning('Gemini: model ' . $model . ' gagal (' . mb_substr($e->getMessage(), 0, 120) . '), pindah ke model cadangan');
                        continue 2;
                    }
                    throw $e;
                }

                // 429 = kuota model ini habis, mengulang tidak ada gunanya: langsung ke model berikutnya
                if (!in_array($res->status(), [500, 502, 503, 504], true) || $coba === 3) {
                    break;
                }
                usleep($coba * 2000000); // 2 dtk, 4 dtk
            }

            if (!$res) {
                continue;
            }
            $layak = in_array($res->status(), [404, 429, 500, 502, 503, 504], true);
            if ($res->successful() || !$layak || !$adaBerikut) {
                break;
            }
        }

        \Illuminate\Support\Facades\Log::info('Gemini: model ' . $model . ' status ' . $res->status() . ($res->successful() ? '' : ' body ' . mb_substr($res->body(), 0, 400)));

        if ($res->status() === 429) {
            throw new RuntimeException('Kuota harian AI gratis sudah habis. Coba lagi nanti atau besok.');
        }
        if ($res->status() === 404) {
            throw new RuntimeException('Model AI "' . $model . '" tidak ditemukan. Periksa GEMINI_MODEL di .env, lalu php artisan config:clear.');
        }
        if (in_array($res->status(), [400, 401, 403], true)) {
            throw new RuntimeException('Permintaan ke AI ditolak (' . $res->status() . '): ' . mb_substr((string) data_get($res->json(), 'error.message', 'periksa GEMINI_API_KEY / GEMINI_MODEL'), 0, 200));
        }
        if (in_array($res->status(), [500, 502, 503, 504], true)) {
            throw new RuntimeException('Server AI Google sedang sibuk (kode ' . $res->status() . '), sudah dicoba beberapa kali. Tunggu 1-2 menit lalu coba lagi.');
        }
        if (!$res->successful()) {
            throw new RuntimeException('Layanan AI gagal merespons (kode ' . $res->status() . ').');
        }

        $json = $res->json();
        $teks = '';
        foreach ((array) data_get($json, 'steps', []) as $step) {
            if (($step['type'] ?? '') !== 'model_output') {
                continue;
            }
            foreach ((array) ($step['content'] ?? []) as $isi) {
                if (($isi['type'] ?? '') === 'text') {
                    $teks .= $isi['text'] ?? '';
                }
            }
        }
        $teks = trim($teks !== '' ? $teks : (string) data_get($json, 'output_text', ''));
        if ($teks === '') {
            throw new RuntimeException('AI tidak mengembalikan ringkasan. Coba lagi.');
        }

        return $teks;
    }

    /** Satu panggilan ke Interactions API. Error jaringan diubah jadi RuntimeException yang jelas. */
    private static function kirim(string $model, array $parts, array $opsi): \Illuminate\Http\Client\Response
    {
        try {
            return Http::connectTimeout(15)->timeout(60)
                ->withOptions($opsi)
                ->withHeaders([
                    'x-goog-api-key' => config('services.gemini.key'),
                    'Api-Revision' => (string) config('services.gemini.revision', '2026-05-20'),
                ])
                ->post('https://generativelanguage.googleapis.com/v1beta/interactions', [
                    'model' => $model,
                    'input' => $parts,
                ]);
        } catch (Throwable $e) {
            // Alasan sebenarnya dicatat di storage/logs/laravel.log dan ditampilkan saat APP_DEBUG=true
            \Illuminate\Support\Facades\Log::warning('Gemini gagal dihubungi: ' . $e->getMessage());

            $msg = $e->getMessage();
            $petunjuk = match (true) {
                str_contains($msg, 'cURL error 60'), str_contains($msg, 'cURL error 77'), str_contains($msg, 'SSL certificate')
                    => 'Sertifikat SSL belum terbaca. Pastikan file storage/app/cacert.pem ada, hapus GEMINI_CA_BUNDLE dari .env bila path-nya tidak pasti, lalu php artisan config:clear. (' . mb_substr($msg, 0, 160) . ')',
                str_contains($msg, 'cURL error 6'), str_contains($msg, 'Could not resolve')
                    => 'Server tidak bisa menemukan alamat generativelanguage.googleapis.com. Periksa koneksi internet / DNS.',
                str_contains($msg, 'cURL error 28'), str_contains($msg, 'timed out')
                    => 'Koneksi ke layanan AI timeout. Coba lagi atau periksa koneksi/proxy.',
                default => null,
            };

            throw new RuntimeException(
                $petunjuk
                ?? ('Tidak bisa menghubungi layanan AI.' . (config('app.debug') ? ' Detail: ' . mb_substr($msg, 0, 300) : ' Coba lagi sebentar.'))
            );
        }
    }

    /** Cadangan terakhir untuk ringkasan teks lewat Groq (API kompatibel OpenAI). */
    private static function panggilGroq(string $prompt): string
    {
        $opsi = [];
        $ca = config('services.gemini.ca_bundle');
        if (!$ca || !is_file($ca)) {
            $ca = is_file(storage_path('app/cacert.pem')) ? storage_path('app/cacert.pem') : null;
        }
        if ($ca) {
            $opsi['verify'] = $ca;
        }

        $res = Http::connectTimeout(15)->timeout(60)
            ->withOptions($opsi)
            ->withToken((string) config('services.groq.key'))
            ->post('https://api.groq.com/openai/v1/chat/completions', [
                'model' => config('services.groq.model') ?: 'openai/gpt-oss-20b',
                'messages' => [['role' => 'user', 'content' => $prompt]],
                'temperature' => 0.3,
                // Model gpt-oss "berpikir" dulu; jatah token harus cukup untuk berpikir + jawaban
                'max_completion_tokens' => 4000,
                'reasoning_effort' => 'low',
            ]);

        \Illuminate\Support\Facades\Log::info('Groq: status ' . $res->status() . ($res->successful() ? '' : ' body ' . mb_substr($res->body(), 0, 400)));

        if (!$res->successful()) {
            throw new RuntimeException('Groq gagal merespons (kode ' . $res->status() . ').');
        }

        $teks = trim((string) data_get($res->json(), 'choices.0.message.content', ''));
        if ($teks === '') {
            throw new RuntimeException('Groq tidak mengembalikan ringkasan.');
        }

        return $teks;
    }
}