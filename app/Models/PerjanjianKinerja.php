<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Perjanjian Kinerja (PK).
 *
 * sasaran  = [{kode: "SP.1", uraian: "...", indikator: [{uraian: "...", target: "WTP"}]}]
 * kegiatan = [{uraian: "...", anggaran: 1683124000}]
 *
 * Non-admin hanya melihat PK unitnya sendiri (BelongsToUnit).
 */
class PerjanjianKinerja extends Model
{
    use BelongsToUnit;

    protected $table = 'perjanjian_kinerja';

    protected $fillable = [
        'unit_id',
        'tahun',
        'judul_jabatan',
        'pihak1_pejabat_id',
        'pihak1_nama',
        'pihak1_jabatan',
        'pihak2_pejabat_id',
        'pihak2_nama',
        'pihak2_jabatan',
        'tempat',
        'tanggal',
        'sasaran',
        'kegiatan',
        'dibuat_oleh',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'sasaran' => 'array',
        'kegiatan' => 'array',
    ];

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function jumlahIndikator(): int
    {
        return (int) collect($this->sasaran ?? [])->sum(fn($s) => count($s['indikator'] ?? []));
    }

    public function totalAnggaran(): int
    {
        return (int) collect($this->kegiatan ?? [])->sum(fn($k) => (int) ($k['anggaran'] ?? 0));
    }

    /** "Rp1.683.124.000,-" (format seperti dokumen PK resmi). */
    public static function rupiah(int|float|null $n): string
    {
        return 'Rp' . number_format((float) ($n ?? 0), 0, ',', '.') . ',-';
    }

    /**
     * Baris tanggal tanda tangan.
     * "Januari 2026"   -> tempat + jarak kosong untuk tanggal yang diisi tangan.
     * "2 Januari 2026" -> ditulis apa adanya.
     */
    public function tanggalKosong(): bool
    {
        return !preg_match('/^\s*\d/', (string) $this->tanggal);
    }

    /** Nama file PDF, mis. "PK-2026-Sekretaris-Kementerian-Koordinator-Bidang-Pangan.pdf". */
    public function namaFile(): string
    {
        $slug = preg_replace('/[^A-Za-z0-9]+/', '-', (string) $this->judul_jabatan);

        return 'PK-' . $this->tahun . '-' . trim($slug, '-') . '.pdf';
    }
}
