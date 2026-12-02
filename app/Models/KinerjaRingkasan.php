<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KinerjaRingkasan extends Model
{
    protected $table = 'kinerja_ringkasan';

    protected $fillable = ['unit_id', 'tahun', 'judul', 'surat_ids', 'isi', 'dibuat_oleh'];

    protected $casts = ['surat_ids' => 'array'];

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}