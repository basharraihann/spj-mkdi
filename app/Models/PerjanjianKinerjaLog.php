<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris log Perjanjian Kinerja (dibuat / diubah / dihapus).
 * Non-admin hanya melihat log unitnya sendiri (BelongsToUnit), sama seperti PK-nya.
 */
class PerjanjianKinerjaLog extends Model
{
    use BelongsToUnit;

    protected $table = 'perjanjian_kinerja_log';

    protected $fillable = ['perjanjian_kinerja_id', 'unit_id', 'user_id', 'aksi', 'judul', 'perubahan'];

    protected $casts = ['perubahan' => 'array'];

    public const AKSI = [
        'dibuat' => 'Membuat',
        'diubah' => 'Mengubah',
        'dihapus' => 'Menghapus',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Catat satu aktivitas. Diam-diam dilewati kalau migrasinya belum dijalankan. */
    public static function catat(PerjanjianKinerja $pk, string $aksi, array $perubahan = []): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('perjanjian_kinerja_log')) {
            return;
        }

        $log = new static([
            'perjanjian_kinerja_id' => $pk->id,
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'judul' => 'PK ' . $pk->tahun . ' · ' . $pk->judul_jabatan,
            'perubahan' => $perubahan ?: null,
        ]);
        // unit log = unit PK (bukan unit akun admin yang mengubah)
        $log->unit_id = $pk->unit_id;
        $log->saveQuietly();
    }
}
