<?php

namespace App\Http\Controllers;

use App\Models\SasaranKegiatan;
use App\Services\IkuSerapanService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Laporan serapan anggaran per IKU. Akses diatur di route. */
class IkuLaporanController extends Controller
{
    public function index(Request $request)
    {
        $tahun = (int) $request->query('tahun', now()->year);

        $tahunList = collect([now()->year, now()->year + 1, $tahun])
            ->merge(SasaranKegiatan::query()->distinct()->pluck('tahun'))
            ->unique()->sortDesc()->values();

        $sasaran = SasaranKegiatan::with('iku')->where('tahun', $tahun)->orderBy('urutan')->orderBy('kode')->get();
        $data = IkuSerapanService::untukTahun($tahun);

        // Pembanding: realisasi SAKTI dari upload aktif (kalau per tanggalnya di tahun yang sama).
        // Hanya informasi: SAKTI mencatat semua belanja, termasuk yang tidak lewat aplikasi ini.
        $up = DB::table('anggaran_uploads')->where('is_active', 1)->orderByDesc('id')->first();
        $sakti = ($up && $up->per_tanggal && Carbon::parse($up->per_tanggal)->year === $tahun)
            ? ['realisasi' => (int) $up->total_realisasi, 'per_tanggal' => Carbon::parse($up->per_tanggal)]
            : null;

        return view('iku.laporan', compact('tahun', 'tahunList', 'sasaran', 'data', 'sakti'));
    }
}
