<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class SasaranKegiatan extends Model
{
    protected $table = 'sasaran_kegiatan';

    protected $fillable = ['tahun', 'kode', 'nama', 'urutan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function iku(): HasMany
    {
        return $this->hasMany(Iku::class, 'sasaran_id')->orderBy('urutan')->orderBy('nomor');
    }

    /**
     * Pilihan untuk dropdown: SK aktif di tahun itu beserta IKU aktifnya.
     * $sertakanIku: IKU yang sudah terpasang di surat tetap ditampilkan walau sudah nonaktif / beda tahun.
     */
    public static function pilihan(?int $tahun = null, ?int $sertakanIku = null): Collection
    {
        $tahun ??= now()->year;

        return static::query()
            ->with(['iku' => fn($q) => $q->where(fn($w) => $w->where('aktif', true)->orWhere('id', $sertakanIku))])
            ->where(fn($w) => $w
                ->where(fn($x) => $x->where('tahun', $tahun)->where('aktif', true))
                ->orWhereHas('iku', fn($i) => $i->where('id', $sertakanIku)))
            ->orderBy('tahun', 'desc')->orderBy('urutan')->orderBy('kode')
            ->get()
            ->filter(fn($s) => $s->iku->isNotEmpty())
            ->values();
    }
}
