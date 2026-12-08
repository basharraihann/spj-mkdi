<?php

namespace App\Support;

/**
 * Satu sumber warna untuk semua status / titik (dot) di aplikasi.
 *
 * Tujuannya: satu status = satu warna di mana pun tampilnya
 * (Memorandum, Monitoring Memo, Realisasi Anggaran, Dashboard, Unduh Massal, Kinerja, dst).
 * Kalau mau ganti warna, ganti di sini saja.
 *
 * Tiap entri:
 *   label  teks tampilan
 *   dot    kelas titik kecil (bg-*)
 *   badge  kelas badge/pill (bg + text + border)
 *   teks   kelas warna teks
 *   hex    warna untuk chart (Chart.js) / SVG
 *
 * Pakai di Blade:
 *   <x-status-dot kelompok="status" kunci="outstanding" />
 *   <x-status-badge kelompok="status" kunci="sakti" />
 *   {{ \App\Support\Warna::dot('tahap', $tahap) }}
 *   @json(\App\Support\Warna::hexMap('anggaran'))
 *
 * Catatan Tailwind: folder app/Support ikut dipindai (tailwind.config.js), jadi kelas di sini ikut ter-build.
 */
class Warna
{
    public const PETA = [
        // Status anggaran memo: outstanding -> SAKTI -> SP2D (+ batal)
        'status' => [
            'outstanding' => ['label' => 'Outstanding', 'dot' => 'bg-amber-500', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200', 'teks' => 'text-amber-700', 'hex' => '#f59e0b'],
            'sakti' => ['label' => 'SAKTI', 'dot' => 'bg-blue-500', 'badge' => 'bg-blue-50 text-blue-700 border-blue-200', 'teks' => 'text-blue-700', 'hex' => '#3b82f6'],
            'sp2d' => ['label' => 'SP2D', 'dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'teks' => 'text-emerald-700', 'hex' => '#10b981'],
            'batal' => ['label' => 'Batal', 'dot' => 'bg-gray-400', 'badge' => 'bg-gray-100 text-gray-500 border-gray-200', 'teks' => 'text-gray-500', 'hex' => '#9ca3af'],
        ],

        // Tahap alur memo. Tahap yang "senama" dengan status memakai warna status yang sama
        // (sakti = biru, sp2d = hijau), dikembalikan = merah.
        'tahap' => [
            'draft' => ['label' => 'Draft', 'dot' => 'bg-gray-400', 'badge' => 'bg-gray-100 text-gray-600 border-gray-200', 'teks' => 'text-gray-600', 'hex' => '#9ca3af'],
            'dikirim' => ['label' => 'Dikirim, menunggu K2', 'dot' => 'bg-sky-500', 'badge' => 'bg-sky-50 text-sky-700 border-sky-200', 'teks' => 'text-sky-700', 'hex' => '#0ea5e9'],
            'lolos_spk' => ['label' => 'Lolos K2, menunggu SAKTI', 'dot' => 'bg-indigo-500', 'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200', 'teks' => 'text-indigo-700', 'hex' => '#6366f1'],
            'sakti' => ['label' => 'SAKTI, menunggu K3', 'dot' => 'bg-blue-500', 'badge' => 'bg-blue-50 text-blue-700 border-blue-200', 'teks' => 'text-blue-700', 'hex' => '#3b82f6'],
            'otp_ppk' => ['label' => 'OTP PPK', 'dot' => 'bg-violet-500', 'badge' => 'bg-violet-50 text-violet-700 border-violet-200', 'teks' => 'text-violet-700', 'hex' => '#8b5cf6'],
            'ppspm' => ['label' => 'PPSPM', 'dot' => 'bg-teal-500', 'badge' => 'bg-teal-50 text-teal-700 border-teal-200', 'teks' => 'text-teal-700', 'hex' => '#14b8a6'],
            'sp2d' => ['label' => 'SP2D', 'dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'teks' => 'text-emerald-700', 'hex' => '#10b981'],
            'dikembalikan' => ['label' => 'Dikembalikan', 'dot' => 'bg-red-500', 'badge' => 'bg-red-50 text-red-700 border-red-200', 'teks' => 'text-red-600', 'hex' => '#ef4444'],
        ],

        // Angka anggaran (Realisasi Anggaran, Dashboard serapan, chart Eselon II, Kinerja)
        'anggaran' => [
            'pagu' => ['label' => 'Pagu', 'dot' => 'bg-slate-400', 'badge' => 'bg-slate-100 text-slate-700 border-slate-200', 'teks' => 'text-slate-800', 'hex' => '#94a3b8'],
            'realisasi' => ['label' => 'Realisasi', 'dot' => 'bg-indigo-500', 'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200', 'teks' => 'text-indigo-700', 'hex' => '#6366f1'],
            'sisa' => ['label' => 'Sisa', 'dot' => 'bg-slate-300', 'badge' => 'bg-slate-50 text-slate-600 border-slate-200', 'teks' => 'text-slate-600', 'hex' => '#cbd5e1'],
            'outstanding' => ['label' => 'Outstanding', 'dot' => 'bg-amber-500', 'badge' => 'bg-amber-50 text-amber-700 border-amber-200', 'teks' => 'text-amber-700', 'hex' => '#f59e0b'],
            'sisa_efektif' => ['label' => 'Sisa Efektif', 'dot' => 'bg-teal-500', 'badge' => 'bg-teal-50 text-teal-700 border-teal-200', 'teks' => 'text-teal-700', 'hex' => '#14b8a6'],
        ],

        // Kelompok peserta / jenis memo perjalanan dinas
        'pegawai' => [
            'pns' => ['label' => 'PNS', 'dot' => 'bg-blue-500', 'badge' => 'bg-blue-50 text-blue-700 border-blue-200', 'teks' => 'text-blue-700', 'hex' => '#3b82f6'],
            'non_pns' => ['label' => 'Non PNS', 'dot' => 'bg-orange-500', 'badge' => 'bg-orange-50 text-orange-700 border-orange-200', 'teks' => 'text-orange-700', 'hex' => '#f97316'],
        ],

        // Posisi berkas fisik memo (warna PPSPM = tahap PPSPM)
        'berkas' => [
            'Tim Keuangan' => ['label' => 'Tim Keuangan', 'dot' => 'bg-blue-500', 'badge' => 'bg-blue-50 text-blue-700 border-blue-200', 'teks' => 'text-blue-700', 'hex' => '#3b82f6'],
            'PPSPM' => ['label' => 'PPSPM', 'dot' => 'bg-teal-500', 'badge' => 'bg-teal-50 text-teal-700 border-teal-200', 'teks' => 'text-teal-700', 'hex' => '#14b8a6'],
            'Unit' => ['label' => 'Unit', 'dot' => 'bg-gray-400', 'badge' => 'bg-gray-50 text-gray-700 border-gray-200', 'teks' => 'text-gray-700', 'hex' => '#9ca3af'],
            '' => ['label' => 'Belum diatur', 'dot' => 'bg-gray-300', 'badge' => 'bg-gray-50 text-gray-400 border-gray-200', 'teks' => 'text-gray-400', 'hex' => '#d1d5db'],
        ],

        // Jenis dokumen pencairan (diisi saat Input SAKTI)
        'dokumen' => [
            'spp' => ['label' => 'SPP', 'dot' => 'bg-sky-500', 'badge' => 'bg-sky-50 text-sky-700 border-sky-200', 'teks' => 'text-sky-700', 'hex' => '#0ea5e9'],
            'spby' => ['label' => 'SPBy', 'dot' => 'bg-slate-500', 'badge' => 'bg-slate-100 text-slate-700 border-slate-300', 'teks' => 'text-slate-700', 'hex' => '#64748b'],
        ],

        // Disposisi surat
        'disposisi' => [
            'proses' => ['label' => 'Proses', 'dot' => 'bg-blue-500', 'badge' => 'bg-blue-50 text-blue-700 border-blue-200 ring-blue-200', 'teks' => 'text-blue-700', 'hex' => '#3b82f6'],
            'selesai' => ['label' => 'Selesai', 'dot' => 'bg-emerald-500', 'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200 ring-emerald-200', 'teks' => 'text-emerald-700', 'hex' => '#10b981'],
            'terlambat' => ['label' => 'Terlambat', 'dot' => 'bg-red-500', 'badge' => 'bg-red-50 text-red-700 border-red-200 ring-red-200', 'teks' => 'text-red-600', 'hex' => '#ef4444'],
        ],
    ];

    /** Bawaan kalau kunci tidak dikenal. */
    private const BAWAAN = ['label' => '', 'dot' => 'bg-gray-400', 'badge' => 'bg-gray-100 text-gray-600 border-gray-200', 'teks' => 'text-gray-600', 'hex' => '#9ca3af'];

    /** Kunci yang sering ditulis beda: "Non PNS", "non-pns", "SAKTI", dll. */
    public static function normal(string $kelompok, ?string $kunci): string
    {
        $k = (string) $kunci;
        if ($kelompok === 'berkas') {
            return $k;
        }
        $k = strtolower(trim($k));
        $k = str_replace([' ', '-'], '_', $k);

        return match ($k) {
            'nonpns', 'non_asn', 'nonasn' => 'non_pns',
            'asn' => 'pns',
            'sisaefektif', 'efektif' => 'sisa_efektif',
            'real' => 'realisasi',
            'out' => 'outstanding',
            default => $k,
        };
    }

    public static function data(string $kelompok, ?string $kunci): array
    {
        $peta = self::PETA[$kelompok] ?? [];
        $kunci = self::normal($kelompok, $kunci);

        return ($peta[$kunci] ?? null) ?? (self::BAWAAN + ['label' => (string) $kunci]);
    }

    public static function dot(string $kelompok, ?string $kunci): string
    {
        return self::data($kelompok, $kunci)['dot'];
    }

    public static function badge(string $kelompok, ?string $kunci): string
    {
        return self::data($kelompok, $kunci)['badge'];
    }

    public static function teks(string $kelompok, ?string $kunci): string
    {
        return self::data($kelompok, $kunci)['teks'];
    }

    public static function hex(string $kelompok, ?string $kunci): string
    {
        return self::data($kelompok, $kunci)['hex'];
    }

    public static function label(string $kelompok, ?string $kunci): string
    {
        return self::data($kelompok, $kunci)['label'];
    }

    /** ['outstanding' => '#f59e0b', ...] untuk chart JS. */
    public static function hexMap(string $kelompok): array
    {
        return array_map(fn($d) => $d['hex'], self::PETA[$kelompok] ?? []);
    }

    /** ['outstanding' => 'Outstanding', ...] */
    public static function labelMap(string $kelompok): array
    {
        return array_map(fn($d) => $d['label'], self::PETA[$kelompok] ?? []);
    }
}
