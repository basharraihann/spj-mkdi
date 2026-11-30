<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SasaranKegiatan extends Model
{
    protected $table = 'sasaran_kegiatan';

    protected $fillable = ['unit_id', 'tahun', 'kode', 'nama', 'urutan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    /** Cache pohon unit (id => parent_id) selama satu request. */
    private static ?array $pohonUnit = null;

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function iku(): HasMany
    {
        return $this->hasMany(Iku::class, 'sasaran_id')->orderBy('urutan')->orderBy('nomor');
    }

    /**
     * Pilihan untuk dropdown: SK aktif beserta IKU aktifnya.
     *
     * @param int|array|null $tahun        satu tahun atau beberapa. Default: tahun ini dan tahun depan
     *                                     (kegiatan awal tahun sering diproses di akhir tahun sebelumnya).
     * @param int|null       $sertakanIku  IKU yang sudah terpasang tetap ditampilkan walau nonaktif / beda tahun / beda unit.
     * @param int|array|null $unitId       batasi ke unit tertentu (units.id). Kalau null, otomatis memakai unit
     *                                     akun yang sedang login beserta seluruh unit di bawahnya
     *                                     (akun tanpa unit, mis. admin, melihat semua).
     * @param bool           $semuaUnit    true = abaikan pembatasan unit (untuk halaman kelola Master IKU).
     */
    public static function pilihan(
        int|array|null $tahun = null,
        ?int $sertakanIku = null,
        int|array|null $unitId = null,
        bool $semuaUnit = false,
    ): Collection {
        $tahun = array_values(array_unique((array) ($tahun ?? [now()->year, now()->year + 1])));

        if ($semuaUnit) {
            $unitIds = null;
        } elseif ($unitId !== null) {
            $unitIds = array_values(array_unique((array) $unitId));
        } else {
            $unitAkun = auth()->user()?->unit_id;
            $unitIds = $unitAkun ? static::unitDenganTurunan((int) $unitAkun) : null;
        }

        return static::query()
            ->with([
                'unit:id,kode,nama',
                'iku' => fn($q) => $q->where(fn($w) => $w->where('aktif', true)->orWhere('id', $sertakanIku)),
            ])
            ->where(fn($w) => $w
                ->where(fn($x) => $x
                    ->whereIn('tahun', $tahun)
                    ->where('aktif', true)
                    ->when($unitIds !== null, fn($q) => $q->whereIn('unit_id', $unitIds)))
                ->orWhereHas('iku', fn($i) => $i->where('id', $sertakanIku)))
            ->orderBy('tahun')
            ->orderBy(Unit::select('urutan')->whereColumn('units.id', 'sasaran_kegiatan.unit_id'))
            ->orderBy('unit_id')
            ->orderBy('urutan')
            ->orderBy('kode')
            ->get()
            ->filter(fn($s) => $s->iku->isNotEmpty())
            ->values();
    }

    /** ID unit tersebut + semua turunannya (Deputi -> Sesdep & Asdep, Setmenko -> Biro, dst.). */
    public static function unitDenganTurunan(int $unitId): array
    {
        self::$pohonUnit ??= DB::table('units')->pluck('parent_id', 'id')->all();

        $hasil = [$unitId];
        $antri = [$unitId];
        while ($antri) {
            $induk = array_shift($antri);
            foreach (self::$pohonUnit as $id => $parent) {
                if ((int) $parent === $induk && !in_array($id, $hasil, true)) {
                    $hasil[] = $id;
                    $antri[] = $id;
                }
            }
        }

        return $hasil;
    }
}