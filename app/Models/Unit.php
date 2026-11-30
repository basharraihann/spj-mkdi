<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'kode', 'parent_id', 'jenis', 'urutan', 'path'])]
class Unit extends Model
{
    use HasFactory;

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('urutan')->orderBy('id');
    }

    /** Isi ulang jalur dari induknya. Dipanggil setelah unit dibuat atau dipindah. */
    public function segarkanPath(): void
    {
        $induk = $this->parent_id ? self::find($this->parent_id) : null;
        $this->path = ($induk?->path ?: '/') . $this->id . '/';
        $this->saveQuietly();
    }
}