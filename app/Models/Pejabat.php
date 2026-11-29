<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Data pejabat (nama tanpa gelar + jabatan) untuk pilihan Pihak Pertama/Kedua
 * di Perjanjian Kinerja. Data global, tidak dibatasi unit.
 */
class Pejabat extends Model
{
    protected $table = 'pejabat';

    protected $fillable = [
        'nama',
        'jabatan',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function scopeUrut($query)
    {
        return $query->orderBy('urutan')->orderBy('id');
    }
}
