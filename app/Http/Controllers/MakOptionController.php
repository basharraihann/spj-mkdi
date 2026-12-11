<?php

namespace App\Http\Controllers;

use App\Models\AnggaranUpload;
use App\Models\MakOption;
use App\Services\MakSyncService;
use App\Support\TahunAnggaran;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MakOptionController extends Controller
{
    /**
     * Nomor MAK dibaca dari FA Detail (Realisasi Anggaran) yang diunggah, jadi ikut tahun anggaran aktif:
     * - TA yang sama dengan isi mak_options (hasil sinkron upload terakhir): tampilkan mak_options apa adanya.
     * - TA lain yang punya upload FA: susun dari upload TA itu (hanya tampil, mak_options tidak diubah).
     * - TA tanpa upload: kosong.
     */
    public function index(Request $request)
    {
        $ta = TahunAnggaran::aktif();
        $tahunTersimpan = (int) substr((string) MakOption::where('sumber', 'fa')->max('per_tanggal'), 0, 4);

        $upload = AnggaranUpload::whereYear('per_tanggal', $ta)->orderByDesc('is_active')->latest('id')->first();

        if ($tahunTersimpan === $ta || ($tahunTersimpan === 0 && $ta === (int) now()->year)) {
            $makOptions = MakOption::orderBy('mak')->get();
        } elseif ($upload) {
            $makOptions = app(MakSyncService::class)->daftarDariUpload($upload);
        } else {
            $makOptions = collect();
        }

        // Kelompokkan per prefix (semua segmen kode MAK kecuali kode belanja di akhir)
        $grouped = $makOptions->groupBy(fn($item) => Str::beforeLast($item->mak, '.'));

        return view('mak-options.index', [
            'grouped' => $grouped,
            'total' => $makOptions->count(),
            'ta' => $ta,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);
        MakOption::create($validated);

        return back()->with('success', 'Sip, nomor MAK sudah ditambahkan!');
    }

    public function update(Request $request, MakOption $makOption)
    {
        $validated = $this->validated($request);
        $makOption->update($validated);

        return back()->with('success', 'Sip, nomor MAK sudah diperbarui.');
    }

    public function destroy(MakOption $makOption)
    {
        $makOption->delete();

        return back()->with('success', 'Nomor MAK sudah dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'mak' => 'required|string|max:255',
            'uraian_giat' => 'nullable|string|max:255',
            'uraian_komponen' => 'nullable|string|max:255',
            'uraian_akun_ap' => 'nullable|string|max:255',
            'uraian_belanja' => 'nullable|string|max:255',
        ]);
    }
}