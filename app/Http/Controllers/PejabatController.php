<?php

namespace App\Http\Controllers;

use App\Models\Pejabat;
use App\Models\Unit;
use Illuminate\Http\Request;

/**
 * Data Pejabat untuk pilihan Pihak Pertama/Kedua di Perjanjian Kinerja.
 * Nama ditulis TANPA gelar (sesuai format PK).
 * Tiap pejabat dihubungkan ke unit (units.id) supaya form PK bisa memilih pejabat lewat unit.
 */
class PejabatController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $daftar = Pejabat::urut()
            ->when($q !== '', fn($query) => $query->where(function ($w) use ($q) {
                $w->where('nama', 'like', "%{$q}%")->orWhere('jabatan', 'like', "%{$q}%");
            }))
            ->get();

        return view('perjanjian-kinerja.pejabat', [
            'daftar' => $daftar,
            'q' => $q,
            'urutanBerikut' => (int) Pejabat::max('urutan') + 1,
            'units' => Unit::orderBy('urutan')->get(['id', 'kode', 'nama', 'jenis', 'parent_id']),
        ]);
    }

    public function store(Request $request)
    {
        Pejabat::create($this->validasi($request));

        return back()->with('success', 'Sip, pejabat baru sudah ditambahkan!');
    }

    public function update(Request $request, Pejabat $pejabat)
    {
        $pejabat->update($this->validasi($request));

        return back()->with('success', 'Sip, data pejabat sudah diperbarui.');
    }

    public function destroy(Pejabat $pejabat)
    {
        // PK lama aman: nama & jabatan di PK disimpan sebagai salinan teks.
        $pejabat->delete();

        return back()->with('success', 'Pejabat sudah dihapus.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'jabatan' => 'required|string|max:255',
            'urutan' => 'nullable|integer|min:0|max:100000',
            'unit_id' => 'nullable|integer|exists:units,id',
        ], [
            'nama.required' => 'Nama pejabat wajib diisi.',
            'jabatan.required' => 'Jabatan wajib diisi.',
            'unit_id.exists' => 'Unit yang dipilih tidak ditemukan.',
        ]);

        $hasil = [
            'nama' => trim($data['nama']),
            'jabatan' => trim($data['jabatan']),
            'urutan' => (int) ($data['urutan'] ?? 0),
        ];

        // Hanya diubah kalau formnya mengirim unit_id. Form lama (tanpa kolom unit)
        // tidak boleh mengosongkan unit yang sudah terhubung.
        if ($request->has('unit_id')) {
            $hasil['unit_id'] = $data['unit_id'] ?? null;
        }

        return $hasil;
    }
}