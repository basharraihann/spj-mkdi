<?php

namespace App\Http\Controllers;

use App\Models\DisposisiSurat;
use App\Models\SasaranKegiatan;
use App\Services\IkuSerapanService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Halaman Kinerja: IKU dan Anggaran, Ringkasan Rapat, Kegiatan dan IKU. */
class KinerjaController extends Controller
{
    private const TAB = ['iku', 'rapat', 'kegiatan'];

    public function index(Request $request)
    {
        $tahun = (int) $request->query('tahun', now()->year);
        $tab = in_array($request->query('tampil'), self::TAB, true) ? $request->query('tampil') : 'iku';

        $user = $request->user();
        // Admin dan super admin melihat semua unit; selain itu dibatasi ke unit sendiri.
        $batasiUnit = !($user && in_array($user->role, ['admin', 'super_admin'], true));
        $unitId = $user->unit_id ?? null;

        $tahunList = collect([now()->year, now()->year + 1, $tahun])
            ->merge(SasaranKegiatan::query()->distinct()->pluck('tahun'))
            ->unique()->sortDesc()->values();

        $sasaran = SasaranKegiatan::with('iku')
            ->where('tahun', $tahun)
            ->when($batasiUnit, fn($q) => $unitId ? $q->where('unit_id', $unitId) : $q->whereRaw('1 = 0'))
            ->orderBy('urutan')->orderBy('kode')
            ->get();

        $data = null;
        $sakti = null;
        $daftarSurat = collect();

        if ($tab === 'iku') {
            $idIku = $sasaran->flatMap(fn($s) => $s->iku)->pluck('id')->all();
            $data = IkuSerapanService::untukTahun($tahun);

            if ($batasiUnit) {
                $per = collect($data['per'])->only($idIku);
                $data['per'] = $per->all();
                $data['total_realisasi'] = (int) $per->sum('realisasi');
                $data['total_proses'] = (int) $per->sum('proses');
            } else {
                $up = DB::table('anggaran_uploads')->where('is_active', 1)->orderByDesc('id')->first();
                $sakti = ($up && $up->per_tanggal && Carbon::parse($up->per_tanggal)->year === $tahun)
                    ? ['realisasi' => (int) $up->total_realisasi, 'per_tanggal' => Carbon::parse($up->per_tanggal)]
                    : null;
            }
        } else {
            $daftarSurat = DisposisiSurat::query()
                ->with(['iku.sasaran', 'disposisi' => fn($q) => $q->with('kepada')])
                ->whereRaw('YEAR(COALESCE(tanggal_kegiatan, tanggal_terima)) = ?', [$tahun])
                ->when($batasiUnit, fn($q) => $unitId ? $q->where('unit_id', $unitId) : $q->whereRaw('1 = 0'))
                // Tab Rapat: hanya surat yang sudah ada laporannya.
                ->when($tab === 'rapat', fn($q) => $q->whereHas('disposisi', fn($d) => $d->whereNotNull('laporan')))
                // Filter per IKU (tab Kegiatan).
                ->when($request->filled('iku'), fn($q) => $q->where('iku_id', $request->query('iku')))
                ->orderByRaw('COALESCE(tanggal_kegiatan, tanggal_terima) DESC')
                ->get();
        }

        return view('kinerja.index', compact('tahun', 'tab', 'tahunList', 'sasaran', 'data', 'sakti', 'daftarSurat', 'batasiUnit'));
    }
}