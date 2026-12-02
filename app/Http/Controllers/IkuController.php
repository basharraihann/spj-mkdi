<?php

namespace App\Http\Controllers;

use App\Models\Iku;
use App\Models\KegiatanAnggaran;
use App\Models\SasaranKegiatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/** Master Sasaran Kegiatan (SK) dan IKU per tahun. Hanya admin. */
class IkuController extends Controller
{
    public function index(Request $request)
    {
        $this->izin($request);

        $tahun = (int) $request->query('tahun', now()->year);
        $tahunList = collect([now()->year, now()->year + 1, $tahun])
            ->merge(SasaranKegiatan::query()->distinct()->pluck('tahun'))
            ->unique()->sortDesc()->values();

        $sasaran = SasaranKegiatan::with('iku')->where('tahun', $tahun)->orderBy('urutan')->orderBy('kode')->get();

        // Berapa surat memakai tiap IKU, plus ringkasan seluruh surat
        $dipakai = DB::table('disposisi_surat')->whereNotNull('iku_id')
            ->selectRaw('iku_id, COUNT(*) AS n')->groupBy('iku_id')->pluck('n', 'iku_id');
        $ringkas = [
            'iku' => (int) $dipakai->sum(),
            'non' => DB::table('disposisi_surat')->where('non_iku', true)->count(),
            'belum' => DB::table('disposisi_surat')->whereNull('iku_id')->where('non_iku', false)->count(),
        ];

        // Master Kegiatan & Anggaran per unit (diisi IkuTahun2026Seeder). Kosong kalau migrasinya belum jalan.
        $kegiatan = Schema::hasTable('kegiatan_anggaran')
            ? KegiatanAnggaran::where('tahun', $tahun)->orderBy('urutan')->orderBy('id')->get()->groupBy('unit_id')
            : collect();

        return view('iku.index', compact('tahun', 'tahunList', 'sasaran', 'dipakai', 'ringkas', 'kegiatan'));
    }

    // ---------------------------------------------------------------- Sasaran Kegiatan

    public function storeSasaran(Request $request)
    {
        $this->izin($request);
        $tahun = (int) $request->input('tahun');

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'kode' => ['required', 'string', 'max:20', Rule::unique('sasaran_kegiatan', 'kode')->where('tahun', $tahun)],
            'nama' => ['required', 'string', 'max:1000'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], ['kode.unique' => 'Kode SK itu sudah ada di tahun ini.']);

        SasaranKegiatan::create($data + ['urutan' => $data['urutan'] ?? 0, 'aktif' => true]);

        return $this->kembali($tahun, 'Sasaran kegiatan ditambahkan.');
    }

    public function updateSasaran(Request $request, SasaranKegiatan $sasaran)
    {
        $this->izin($request);

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('sasaran_kegiatan', 'kode')->where('tahun', $sasaran->tahun)->ignore($sasaran->id)],
            'nama' => ['required', 'string', 'max:1000'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'aktif' => ['required', 'boolean'],
        ], ['kode.unique' => 'Kode SK itu sudah ada di tahun ini.']);

        $sasaran->update($data + ['urutan' => $data['urutan'] ?? 0]);

        return $this->kembali($sasaran->tahun, 'Sasaran kegiatan disimpan.');
    }

    public function destroySasaran(Request $request, SasaranKegiatan $sasaran)
    {
        $this->izin($request);

        if ($sasaran->iku()->exists()) {
            return $this->kembali($sasaran->tahun, 'Hapus dulu IKU di dalam sasaran ini, atau nonaktifkan saja.', 'error');
        }
        $sasaran->delete();

        return $this->kembali($sasaran->tahun, 'Sasaran kegiatan dihapus.');
    }

    // ---------------------------------------------------------------- IKU

    public function store(Request $request)
    {
        $this->izin($request);

        $sasaran = SasaranKegiatan::findOrFail((int) $request->input('sasaran_id'));

        $data = $request->validate([
            'sasaran_id' => ['required', 'integer'],
            'nomor' => ['required', 'integer', 'between:1,99', Rule::unique('iku', 'nomor')->where('tahun', $sasaran->tahun)],
            'nama' => ['required', 'string', 'max:1000'],
            'target' => ['nullable', 'string', 'max:50'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], ['nomor.unique' => 'Nomor IKU itu sudah dipakai di tahun ini.']);

        Iku::create($data + ['tahun' => $sasaran->tahun, 'urutan' => $data['urutan'] ?? $data['nomor'], 'aktif' => true]);

        return $this->kembali($sasaran->tahun, 'IKU ditambahkan.');
    }

    public function update(Request $request, Iku $iku)
    {
        $this->izin($request);

        $data = $request->validate([
            'nomor' => ['required', 'integer', 'between:1,99', Rule::unique('iku', 'nomor')->where('tahun', $iku->tahun)->ignore($iku->id)],
            'nama' => ['required', 'string', 'max:1000'],
            'target' => ['nullable', 'string', 'max:50'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'aktif' => ['required', 'boolean'],
        ], ['nomor.unique' => 'Nomor IKU itu sudah dipakai di tahun ini.']);

        $iku->update($data + ['urutan' => $data['urutan'] ?? $data['nomor']]);

        return $this->kembali($iku->tahun, 'IKU disimpan.');
    }

    public function destroy(Request $request, Iku $iku)
    {
        $this->izin($request);

        $n = DB::table('disposisi_surat')->where('iku_id', $iku->id)->count();
        if ($n > 0) {
            return $this->kembali($iku->tahun, "IKU ini sudah dipakai {$n} surat, tidak bisa dihapus. Nonaktifkan saja.", 'error');
        }
        $iku->delete();

        return $this->kembali($iku->tahun, 'IKU dihapus.');
    }

    /** Salin SK + IKU dari tahun sebelumnya ke tahun ini (hanya kalau tahun tujuan masih kosong). */
    public function salin(Request $request)
    {
        $this->izin($request);
        $tahun = (int) $request->validate(['tahun' => ['required', 'integer', 'between:2021,2100']])['tahun'];

        if (SasaranKegiatan::where('tahun', $tahun)->exists()) {
            return $this->kembali($tahun, "Tahun {$tahun} sudah ada isinya, tidak disalin.", 'error');
        }

        $asal = SasaranKegiatan::with('iku')->where('tahun', $tahun - 1)->get();
        if ($asal->isEmpty()) {
            return $this->kembali($tahun, 'Tahun ' . ($tahun - 1) . ' belum punya data untuk disalin.', 'error');
        }

        DB::transaction(function () use ($asal, $tahun) {
            foreach ($asal as $s) {
                $baru = SasaranKegiatan::create(['tahun' => $tahun, 'kode' => $s->kode, 'nama' => $s->nama, 'urutan' => $s->urutan, 'aktif' => true]);
                foreach ($s->iku as $i) {
                    $baru->iku()->create(['tahun' => $tahun, 'nomor' => $i->nomor, 'nama' => $i->nama, 'target' => $i->target, 'urutan' => $i->urutan, 'aktif' => true]);
                }
            }
        });

        return $this->kembali($tahun, 'Disalin dari tahun ' . ($tahun - 1) . '. Periksa nama dan target, lalu sesuaikan.');
    }

    // ---------------------------------------------------------------- bantu

    private function izin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Hanya admin yang boleh mengelola master IKU.');
    }

    private function kembali(int $tahun, string $pesan, string $jenis = 'success')
    {
        return redirect()->route('iku.index', ['tahun' => $tahun])->with($jenis, $pesan);
    }
}
