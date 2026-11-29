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
     * Pilihan untuk dropdown: SK aktif beserta IKU aktifnya.
     *
     * @param int|array|null $tahun        satu tahun atau beberapa. Default: tahun ini dan tahun depan
     *                                     (kegiatan awal tahun sering diproses di akhir tahun sebelumnya).
     * @param int|null       $sertakanIku  IKU yang sudah terpasang tetap ditampilkan walau nonaktif / beda tahun.
     */
    public static function pilihan(int|array|null $tahun = null, ?int $sertakanIku = null): Collection
    {
        $tahun = array_values(array_unique((array) ($tahun ?? [now()->year, now()->year + 1])));

        return static::query()
            ->with(['iku' => fn($q) => $q->where(fn($w) => $w->where('aktif', true)->orWhere('id', $sertakanIku))])
            ->where(fn($w) => $w
                ->where(fn($x) => $x->whereIn('tahun', $tahun)->where('aktif', true))
                ->orWhereHas('iku', fn($i) => $i->where('id', $sertakanIku)))
            ->orderBy('tahun')->orderBy('urutan')->orderBy('kode')
            ->get()
            ->filter(fn($s) => $s->iku->isNotEmpty())
            ->values();
    }
}