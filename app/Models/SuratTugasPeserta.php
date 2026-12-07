<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratTugasPeserta extends Model
{
    public $timestamps = false;

    protected $table = 'surat_tugas_peserta';

    protected $fillable = ['surat_tugas_id', 'pegawai_id', 'nama', 'nip', 'golongan', 'jabatan', 'tanggal_mulai', 'tanggal_selesai', 'urutan'];

    protected $casts = ['tanggal_mulai' => 'date', 'tanggal_selesai' => 'date'];

    public function surat(): BelongsTo
    {
        return $this->belongsTo(SuratTugas::class, 'surat_tugas_id');
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }
}
