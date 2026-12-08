<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NominatifItem extends Model
{
    protected $table = 'nominatif_items';

    protected $fillable = [
        'nominatif_entry_id',
        'urutan',
        'uraian',
        'harga',
        'jumlah',
        'satuan',
        'harga_termasuk_ppn',
        'ppn_persen',
        'pph22_persen',
        'pph23_persen',
    ];

    protected $casts = [
        'harga' => 'integer',
        'jumlah' => 'float',
        'harga_termasuk_ppn' => 'boolean',
        'ppn_persen' => 'float',
        'pph22_persen' => 'float',
        'pph23_persen' => 'float',
    ];

    public function entry()
    {
        return $this->belongsTo(NominatifEntry::class, 'nominatif_entry_id');
    }

    // Rumus di bawah sama persis dengan form & preview (customForm di custom-form.blade.php),
    // supaya angka yang tersimpan/di PDF sama dengan yang terlihat waktu edit.

    // Nominal harga x jumlah, apa adanya (belum dipisah DPP/PPN)
    public function getNominalAttribute(): int
    {
        return (int) round($this->harga * $this->jumlah);
    }

    // DPP: harga di luar PPN = nominal; sudah termasuk PPN = nominal / (1 + PPN%)
    public function getDppAttribute(): int
    {
        if ($this->harga_termasuk_ppn && $this->ppn_persen > 0) {
            return (int) round($this->nominal / (1 + $this->ppn_persen / 100));
        }

        return $this->nominal;
    }

    public function getPpnAttribute(): int
    {
        if ($this->harga_termasuk_ppn && $this->ppn_persen > 0) {
            return $this->nominal - $this->dpp;
        }

        return (int) round($this->dpp * $this->ppn_persen / 100);
    }

    // PPh selalu dari DPP
    public function getPph22Attribute(): int
    {
        return (int) round($this->dpp * $this->pph22_persen / 100);
    }

    public function getPph23Attribute(): int
    {
        return (int) round($this->dpp * $this->pph23_persen / 100);
    }

    // Sub Total = DPP + PPN (nilai tagihan termasuk PPN)
    public function getSubtotalAttribute(): int
    {
        return $this->dpp + $this->ppn;
    }

    // Harga satuan termasuk PPN, untuk kolom Harga di PDF
    public function getHargaBrutoAttribute(): int
    {
        return $this->jumlah > 0 ? (int) round($this->subtotal / $this->jumlah) : 0;
    }

    // Total = Sub Total - PPN - PPh 22 - PPh 23
    public function getTotalAttribute(): int
    {
        return $this->subtotal - $this->ppn - $this->pph22 - $this->pph23;
    }
}
