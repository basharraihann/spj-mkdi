<?php

namespace App\Http\Controllers;

use App\Models\Pejabat;
use Illuminate\Http\Request;

/**
 * Data Pejabat untuk pilihan Pihak Pertama/Kedua di Perjanjian Kinerja.
 * Nama ditulis TANPA gelar (sesuai format PK).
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
        ]);
    }

    public function store(Request $request)
    {
        Pejabat::create($this->validasi($request));

        return back()->with('success', 'Pejabat berhasil ditambahkan.');
    }

    public function update(Request $request, Pejabat $pejabat)
    {
        $pejabat->update($this->validasi($request));

        return back()->with('success', 'Data pejabat berhasil diperbarui.');
    }

    public function destroy(Pejabat $pejabat)
    {
        // PK lama aman: nama & jabatan di PK disimpan sebagai salinan teks.
        $pejabat->delete();

        return back()->with('success', 'Pejabat berhasil dihapus.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'jabatan' => 'required|string|max:255',
            'urutan' => 'nullable|integer|min:0|max:100000',
        ], [
            'nama.required' => 'Nama pejabat wajib diisi.',
            'jabatan.required' => 'Jabatan wajib diisi.',
        ]);

        return [
            'nama' => trim($data['nama']),
            'jabatan' => trim($data['jabatan']),
            'urutan' => (int) ($data['urutan'] ?? 0),
        ];
    }
}
