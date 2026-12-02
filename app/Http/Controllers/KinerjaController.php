<?php

namespace App\Http\Controllers;

use App\Models\DisposisiSurat;
use App\Models\KinerjaRingkasan;
use App\Models\SasaranKegiatan;
use App\Services\IkuSerapanService;
use App\Services\RingkasAi;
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
        $ringkasan = collect();
        $suratMap = collect();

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
        } elseif ($tab === 'kegiatan') {
            $daftarSurat = DisposisiSurat::query()
                ->with(['iku.sasaran', 'disposisi' => fn($q) => $q->with('kepada')])
                ->whereRaw('YEAR(COALESCE(tanggal_kegiatan, tanggal_terima)) = ?', [$tahun])
                ->when($batasiUnit, fn($q) => $unitId ? $q->where('unit_id', $unitId) : $q->whereRaw('1 = 0'))
                ->when($request->filled('iku'), fn($q) => $q->where('iku_id', $request->query('iku')))
                ->orderByRaw('COALESCE(tanggal_kegiatan, tanggal_terima) DESC')
                ->get();
        } else { // rapat: daftar ringkasan tersimpan
            $ringkasan = KinerjaRingkasan::with('pembuat')
                ->where('tahun', $tahun)
                ->when($batasiUnit, fn($q) => $unitId ? $q->where('unit_id', $unitId) : $q->whereRaw('1 = 0'))
                ->latest()
                ->get();

            $suratMap = DisposisiSurat::with(['iku.sasaran', 'disposisi' => fn($q) => $q->with('kepada')])
                ->whereIn('id', $ringkasan->flatMap(fn($r) => $r->surat_ids)->unique()->all())
                ->get()->keyBy('id');
        }

        return view('kinerja.index', compact(
            'tahun',
            'tab',
            'tahunList',
            'sasaran',
            'data',
            'sakti',
            'daftarSurat',
            'ringkasan',
            'suratMap',
            'batasiUnit'
        ));
    }

    /** Simpan ringkasan dari kegiatan yang dicentang di tab Kegiatan dan IKU. */
    public function ringkas(Request $request)
    {
        $data = $request->validate([
            'surat_id' => ['required', 'array', 'min:1'],
            'surat_id.*' => ['integer'],
            'judul' => ['nullable', 'string', 'max:150'],
            'tahun' => ['required', 'integer'],
        ]);

        $user = $request->user();
        $batasiUnit = !in_array($user->role, ['admin', 'super_admin'], true);

        // Hanya surat yang boleh dilihat user ini.
        $surat = DisposisiSurat::whereIn('id', $data['surat_id'])
            ->when($batasiUnit, fn($q) => $q->where('unit_id', $user->unit_id))
            ->get();

        abort_if($surat->isEmpty(), 422, 'Tidak ada kegiatan yang valid.');

        $ringkasan = KinerjaRingkasan::create([
            'unit_id' => $user->unit_id,
            'tahun' => $data['tahun'],
            'judul' => $data['judul'] ?: 'Ringkasan ' . now()->translatedFormat('d M Y H:i'),
            'surat_ids' => $surat->pluck('id')->all(),
            'dibuat_oleh' => $user->id,
        ]);

        $pesan = 'Ringkasan dibuat dari ' . $surat->count() . ' kegiatan.';
        $galat = null;

        // Kalau API key AI sudah dipasang, langsung diringkas. Gagal = ringkasan tetap tersimpan, bisa diulang.
        if (RingkasAi::siap()) {
            try {
                RingkasAi::ringkas($ringkasan);
                $pesan .= ' Ringkasan AI sudah terisi.';
            } catch (\RuntimeException $e) {
                $galat = $e->getMessage();
            }
        }

        return redirect()
            ->route('kinerja.index', ['tampil' => 'rapat', 'tahun' => $data['tahun']])
            ->with('status', $pesan)
            ->with('galat', $galat);
    }

    /** Buat / ulangi ringkasan AI untuk satu ringkasan tersimpan. */
    public function ringkasAi(Request $request, KinerjaRingkasan $ringkasan)
    {
        $user = $request->user();
        $admin = in_array($user->role, ['admin', 'super_admin'], true);
        abort_unless($admin || $ringkasan->unit_id === $user->unit_id, 403);

        $rute = redirect()->route('kinerja.index', ['tampil' => 'rapat', 'tahun' => $ringkasan->tahun]);

        try {
            RingkasAi::ringkas($ringkasan);
        } catch (\RuntimeException $e) {
            return $rute->with('galat', $e->getMessage());
        }

        return $rute->with('status', 'Ringkasan AI diperbarui.');
    }

    public function hapus(Request $request, KinerjaRingkasan $ringkasan)
    {
        $user = $request->user();
        $admin = in_array($user->role, ['admin', 'super_admin'], true);
        abort_unless($admin || $ringkasan->unit_id === $user->unit_id, 403);

        $tahun = $ringkasan->tahun;
        $ringkasan->delete();

        return redirect()->route('kinerja.index', ['tampil' => 'rapat', 'tahun' => $tahun]);
    }
}