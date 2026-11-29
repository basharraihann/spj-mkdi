<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Iku extends Model
{
    protected $table = 'iku';

    protected $fillable = ['sasaran_id', 'tahun', 'nomor', 'nama', 'target', 'urutan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function sasaran(): BelongsTo
    {
        return $this->belongsTo(SasaranKegiatan::class, 'sasaran_id');
    }

    public function getLabelAttribute(): string
    {
        return 'IKU ' . $this->nomor;
    }
}
