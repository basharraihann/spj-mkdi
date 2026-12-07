<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUnit;
use App\Support\Tanggal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Surat Tugas. Satu peserta = template perorangan; lebih dari satu = template dengan lampiran daftar peserta.
 * Non-admin hanya melihat surat tugas unitnya sendiri (BelongsToUnit).
 */
class SuratTugas extends Model
{
    use BelongsToUnit;

    protected $table = 'surat_tugas';

    /** Baris dasar pertama (bisa diubah di form). */
    public const DASAR_DIPA = 'Daftar Isian Pelaksanaan Anggaran (DIPA) Satuan Kerja Kementerian Koordinator Bidang Pangan Tahun %TAHUN% Nomor: SP DIPA-131.01-1.694775/%TAHUN% tanggal 1 Desember %TAHUN_LALU%;';

    protected $fillable = [
        'unit_id', 'disposisi_surat_id', 'nomor', 'tanggal_surat', 'tempat_ttd', 'kegiatan', 'tempat',
        'tanggal_mulai', 'tanggal_selesai', 'dasar', 'penandatangan_jabatan', 'penandatangan_nama', 'penandatangan_pegawai_id', 'dibuat_oleh',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'dasar' => 'array',
    ];

    public function peserta(): HasMany
    {
        return $this->hasMany(SuratTugasPeserta::class)->orderBy('urutan')->orderBy('id');
    }

    public function disposisiSurat(): BelongsTo
    {
        return $this->belongsTo(DisposisiSurat::class, 'disposisi_surat_id')->withoutGlobalScopes();
    }

    public function penandatangan(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'penandatangan_pegawai_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function getRentangLabelAttribute(): string
    {
        return Tanggal::rentang($this->tanggal_mulai, $this->tanggal_selesai);
    }

    public function namaFile(): string
    {
        return 'Surat Tugas ' . preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $this->nomor) . '.pdf';
    }

    /** Teks dasar DIPA bawaan untuk tahun tertentu. */
    public static function dasarDipa(int $tahun): string
    {
        return strtr(self::DASAR_DIPA, ['%TAHUN_LALU%' => $tahun - 1, '%TAHUN%' => $tahun]);
    }

    /** Kalimat dasar dari surat disposisi (surat undangan / permintaan). */
    public static function dasarDariDisposisi(DisposisiSurat $s): string
    {
        $tgl = $s->tanggal_surat ? ' tanggal ' . Tanggal::panjang($s->tanggal_surat) : '';

        return 'Surat dari ' . trim((string) $s->asal_surat) . ', Nomor ' . trim((string) $s->nomor_surat) . $tgl
            . ' perihal ' . trim((string) $s->perihal) . '.';
    }
}
