<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Master kegiatan & anggaran (pagu) per unit per tahun, sumber tabel kegiatan di Perjanjian Kinerja. */
class KegiatanAnggaran extends Model
{
    protected $table = 'kegiatan_anggaran';

    protected $fillable = ['tahun', 'unit_id', 'urutan', 'uraian', 'anggaran', 'aktif'];

    protected $casts = ['aktif' => 'boolean', 'anggaran' => 'integer'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }
}
