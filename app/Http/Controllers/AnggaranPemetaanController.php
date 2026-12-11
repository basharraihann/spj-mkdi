<?php

namespace App\Http\Controllers;

use App\Models\AnggaranItem;
use App\Models\AnggaranPemetaan;
use App\Models\AnggaranUpload;
use App\Services\AnggaranImportService;
use App\Services\AnggaranPemetaanExcel;
use App\Services\AnggaranUnitResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Pemetaan RO -> Unit. Khusus admin. Hanya lihat + unduh template + unggah template (tanpa CRUD manual).
 */
class AnggaranPemetaanController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        // Semua aturan ditampilkan (tanpa paginasi); pengelompokan per unit dilakukan di view.
        $rules = AnggaranPemetaan::query()
            ->when($q !== '', fn($x) => $x->where(function ($w) use ($q) {
                $w->where('ro_kode', 'like', "%$q%")
                    ->orWhere('keg_kode', 'like', "%$q%")
                    ->orWhere('komp_kode', 'like', "%$q%")
                    ->orWhere('sub_kode', 'like', "%$q%")
                    ->orWhere('unit', 'like', "%$q%")
                    ->orWhere('induk', 'like', "%$q%");
            }))
            // Urut per induk: D1, D2, D3, D4 dulu, lalu biro/lainnya. Di dalam induk:
            // Asdep 1..5, Sesdep, lalu aturan yang langsung ke Deputi (unit = induk).
            ->orderByRaw("CASE WHEN COALESCE(NULLIF(induk, ''), unit) LIKE 'D_' THEN 0 ELSE 1 END")
            ->orderByRaw("COALESCE(NULLIF(induk, ''), unit)")
            ->orderByRaw("CASE WHEN unit = COALESCE(NULLIF(induk, ''), unit) THEN 1 ELSE 0 END")
            ->orderBy('unit')->orderBy('keg_kode')->orderBy('ro_kode')->orderBy('komp_kode')->orderBy('sub_kode')
            ->get();

        $units = AnggaranPemetaan::query()->distinct()->orderBy('unit')->pluck('unit');
        $induks = AnggaranPemetaan::query()->whereNotNull('induk')->where('induk', '!=', '')->distinct()->orderBy('induk')->pluck('induk');

        // RO yang dipecah per subkomponen / komponen (dilihat dari aturan yang sudah ada)
        $all = AnggaranPemetaan::all(['ro_kode', 'komp_kode', 'sub_kode']);
        $norm = fn($v) => strtoupper(trim((string) $v));
        $subRos = $all->filter(fn($m) => $m->sub_kode !== '')->map(fn($m) => $norm($m->ro_kode))->unique()->all();
        $kompRos = $all->filter(fn($m) => $m->sub_kode === '' && $m->komp_kode !== '')->map(fn($m) => $norm($m->ro_kode))->unique()->all();
        $level = function ($r) use ($norm, $subRos, $kompRos) {
            $ro = $norm($r->ro_kode);
            if (in_array($ro, $subRos) && $norm($r->sub_kode) !== '')
                return 'sub';
            if (in_array($ro, $kompRos) && $norm($r->komp_kode) !== '')
                return 'komp';
            return null;
        };

        // Kode di upload aktif: yang belum punya pemetaan ($unmapped) dan
        // seluruh kode per unit untuk ditampilkan (Program, RO, Komponen, SubKomponen) ($coverage)
        $unmapped = collect();
        $coverage = collect();
        $upload = AnggaranUpload::where('is_active', true)->first();
        if ($upload) {
            $resolver = new AnggaranUnitResolver(); // baca pemetaan terbaru

            // Kode unik di upload aktif, masing-masing di-resolve ke unitnya
            $coverage = AnggaranItem::where('anggaran_upload_id', $upload->id)
                ->select('keg_kode', 'ro_kode', 'komp_kode', 'sub_kode')
                ->distinct()
                ->get()
                ->map(function ($row) use ($resolver) {
                    $u = $resolver->resolve($row);
                    $row->unit = $u['unit'];
                    $row->induk = $u['induk'];
                    return $row;
                })
                ->reject(fn($row) => $row->unit === AnggaranUnitResolver::BELUM)
                ->values();

            $unmapped = AnggaranItem::where('anggaran_upload_id', $upload->id)
                ->selectRaw('keg_kode, ro_kode, ro_uraian, komp_kode, sub_kode, SUM(pagu) as pagu')
                ->groupBy('keg_kode', 'ro_kode', 'ro_uraian', 'komp_kode', 'sub_kode')
                ->get()
                ->filter(fn($r) => $resolver->resolve($r)['unit'] === AnggaranUnitResolver::BELUM)
                ->groupBy(function ($r) use ($level) {
                    $k = $r->keg_kode . '|' . $r->ro_kode;
                    return match ($level($r)) {
                        'sub' => $k . '|' . $r->sub_kode,
                        'komp' => $k . '|' . $r->komp_kode,
                        default => $k,
                    };
                })
                ->map(function ($g) use ($level) {
                    $f = $g->first();
                    $lv = $level($f);
                    return (object) [
                        'keg_kode' => $f->keg_kode,
                        'ro_kode' => $f->ro_kode,
                        'ro_uraian' => $f->ro_uraian,
                        'level' => $lv,
                        'komp_kode' => $lv ? $f->komp_kode : null,
                        'sub_kode' => $lv === 'sub' ? $f->sub_kode : null,
                        'pagu' => $g->sum('pagu'),
                        'n' => $g->count(),
                    ];
                })
                ->values();
        }

        return view('anggaran.pemetaan', compact('rules', 'units', 'induks', 'unmapped', 'coverage', 'q', 'upload'));
    }

    /**
     * Unduh template Excel dari FA Detail yang aktif. Dibaca dari file FA aslinya (kalau tersimpan) supaya
     * Kegiatan / RO / Komponen / SubKomponen pasti lengkap; kalau file tidak ada, dari data item di database.
     */
    public function template(AnggaranImportService $importer)
    {
        $upload = AnggaranUpload::where('is_active', true)->first()
            ?? AnggaranUpload::orderByDesc('id')->first();
        $item = [];

        if ($upload && $upload->file_path && Storage::disk('local')->exists($upload->file_path)) {
            try {
                $item = $importer->bacaTanpaSimpan(Storage::disk('local')->path($upload->file_path));
            } catch (Throwable $e) {
                Log::warning('Template pemetaan: baca file FA gagal, pakai data database. ' . $e->getMessage());
            }
        }

        if (!$item && $upload) {
            $item = AnggaranItem::where('anggaran_upload_id', $upload->id)
                ->select('keg_kode', 'ro_kode', 'komp_kode', 'sub_kode')
                ->distinct()
                ->orderBy('keg_kode')->orderBy('ro_kode')->orderBy('komp_kode')->orderBy('sub_kode')
                ->get()->all();
        }

        return $this->kirimTemplate($item);
    }

    private function kirimTemplate(iterable $item)
    {
        $xls = (new AnggaranPemetaanExcel())->buatTemplate($item);
        $tmp = tempnam(sys_get_temp_dir(), 'pemetaan');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($xls))->save($tmp);

        return response()->download($tmp, 'Template-Pemetaan-Unit-' . now()->format('Ymd') . '.xlsx')->deleteFileAfterSend(true);
    }

    /** Terapkan file template yang sudah diedit. Perubahan pemetaan hanya lewat jalur ini. */
    public function upload(Request $request, AnggaranPemetaanExcel $excel)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
            'mode' => ['required', 'in:ganti,tambah'],
        ], [
            'file.required' => 'Pilih file template (.xlsx) dulu.',
            'file.mimes' => 'File harus berformat .xlsx (pakai template dari tombol Unduh template).',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $r = $excel->terapkan($request->file('file')->getRealPath(), $request->input('mode') === 'ganti');
        } catch (RuntimeException $e) {
            return back()->with('galat_pemetaan', $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Upload pemetaan gagal: ' . $e->getMessage());
            return back()->with('galat_pemetaan', 'File-nya nggak kebaca. Pakai template yang disediakan dan simpan sebagai .xlsx, ya.');
        }

        $pesan = "Sip, pemetaan sudah diperbarui: {$r['baru']} aturan baru, {$r['diubah']} diubah, {$r['sama']} tidak berubah";
        if ($r['dihapus']) {
            $pesan .= ", {$r['dihapus']} dihapus";
        }
        $pesan .= '.';
        if ($r['dilewati']) {
            $pesan .= " {$r['dilewati']} baris tanpa Unit Kerja dilewati.";
        }

        return back()->with('status', $pesan);
    }
}
