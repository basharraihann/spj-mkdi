<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu tujuan ("leg") dalam sebuah agenda — satu ST bisa ke lebih dari satu daerah.
 *
 * Tabel ini hanya terisi kalau agenda punya 2+ tujuan. Untuk agenda satu tujuan,
 * Agenda::daftarTujuan() membuat leg "virtual" (tidak disimpan) dari kolom di `agendas`,
 * jadi kode yang membaca tujuan cukup satu jalur.
 */
class AgendaTujuan extends Model
{
    protected $table = 'agenda_tujuan';

    protected $guarded = [];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function agenda()
    {
        return $this->belongsTo(Agenda::class);
    }

    /**
     * Peserta yang ikut tujuan ini. Pivot menyimpan uang harian (hari x rate) khusus tujuan ini,
     * karena rate SBM bisa beda antar provinsi.
     */
    public function pegawai()
    {
        return $this->belongsToMany(Pegawai::class, 'agenda_tujuan_pegawai', 'agenda_tujuan_id', 'pegawai_id')
            ->withPivot([
                'hari_dinas_biasa',
                'rate_dinas_biasa',
                'hari_biasa_60',
                'rate_biasa_60',
                'hari_fullday',
                'rate_fullday',
                'hari_fullboard',
                'rate_fullboard',
                'lumpsum',
            ])->withTimestamps();
    }

    public function lamaHari(): int
    {
        return (int) $this->tanggal_mulai->copy()->startOfDay()
            ->diffInDays($this->tanggal_selesai->copy()->startOfDay()) + 1;
    }

    /** "Kab/Kota, Provinsi" — sama dengan teks tujuan di nominatif. */
    public function label(): string
    {
        return trim(collect([$this->kota_tujuan, $this->tujuan])->filter()->implode(', '));
    }

    /** Nama pendek untuk teks gabungan: kab/kota kalau ada, kalau tidak provinsi. */
    public function namaSingkat(): string
    {
        return (string) ($this->kota_tujuan ?: $this->tujuan);
    }
}
