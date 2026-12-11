<?php

namespace App\Http\Controllers;

use App\Models\Iku;
use App\Models\KegiatanAnggaran;
use App\Models\SasaranKegiatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Master Sasaran Kegiatan (SK), IKU, dan Kegiatan & Anggaran per unit per tahun. Hanya admin.
 * Semua bisa diubah langsung di tabel ala dokumen PK (tombol "Ubah tabel" per unit).
 * Kode SK unik per (tahun, unit), nomor IKU unik per sasaran (sesuai index di database).
 */
class IkuController extends Controller
{
    public function index(Request $request)
    {
        $this->izin($request);

        $tahun = (int) $request->query('tahun', \App\Support\TahunAnggaran::aktif());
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

    /**
     * Tambah satu atau beberapa sasaran sekaligus, masing-masing boleh langsung berisi IKU.
     * Field: sasaran[i][kode|nama], sasaran[i][iku][j][nomor|nama|target]. Disimpan dalam satu transaksi.
     */
    public function storeSasaran(Request $request)
    {
        $this->izin($request);
        $tahun = (int) $request->input('tahun');
        $unitId = $request->integer('unit_id') ?: null;

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'sasaran' => ['required', 'array', 'min:1', 'max:20'],
            'sasaran.*.kode' => ['required', 'string', 'max:20', 'distinct:ignore_case'],
            'sasaran.*.nama' => ['required', 'string', 'max:1000'],
            'sasaran.*.iku' => ['nullable', 'array', 'max:50'],
            'sasaran.*.iku.*.nomor' => ['required', 'integer', 'between:1,99'],
            'sasaran.*.iku.*.nama' => ['required', 'string', 'max:1000'],
            'sasaran.*.iku.*.target' => ['nullable', 'string', 'max:50'],
        ], [
            'unit_id.required' => 'Pilih unit kerjanya dulu ya.',
            'sasaran.required' => 'Isi minimal satu sasaran.',
            'sasaran.*.kode.required' => 'Kode sasaran wajib diisi.',
            'sasaran.*.kode.distinct' => 'Kode sasaran tidak boleh sama.',
            'sasaran.*.nama.required' => 'Nama sasaran wajib diisi.',
            'sasaran.*.iku.*.nomor.required' => 'Nomor IKU wajib diisi.',
            'sasaran.*.iku.*.nomor.between' => 'Nomor IKU harus 1 sampai 99.',
            'sasaran.*.iku.*.nama.required' => 'Nama indikator kinerja wajib diisi.',
        ]);

        $daftar = collect($data['sasaran'])->values();

        // Cek yang tidak bisa lewat aturan biasa: kode sudah ada di database, nomor IKU dobel di satu sasaran
        $sudahAda = SasaranKegiatan::where('tahun', $tahun)->where('unit_id', $unitId)
            ->pluck('kode')->map(fn($k) => mb_strtolower($k));
        $salah = [];
        foreach ($daftar as $i => $s) {
            if ($sudahAda->contains(mb_strtolower(trim($s['kode'])))) {
                $salah["sasaran.$i.kode"] = "Kode SK {$s['kode']} sudah ada di unit ini untuk tahun ini.";
            }
            $nomor = collect($s['iku'] ?? [])->pluck('nomor')->map(fn($n) => (int) $n);
            if ($nomor->count() !== $nomor->unique()->count()) {
                $salah["sasaran.$i.iku"] = "Nomor IKU di sasaran {$s['kode']} tidak boleh sama.";
            }
        }
        if ($salah) {
            throw \Illuminate\Validation\ValidationException::withMessages($salah);
        }

        $urutan = (int) SasaranKegiatan::where('tahun', $tahun)->where('unit_id', $unitId)->max('urutan');
        $jumlahIku = 0;

        DB::transaction(function () use ($daftar, $tahun, $unitId, &$urutan, &$jumlahIku) {
            foreach ($daftar as $s) {
                $sasaran = SasaranKegiatan::create([
                    'tahun' => $tahun,
                    'unit_id' => $unitId,
                    'kode' => trim($s['kode']),
                    'nama' => $s['nama'],
                    'urutan' => ++$urutan,
                    'aktif' => true,
                ]);
                foreach ($s['iku'] ?? [] as $r) {
                    Iku::create([
                        'sasaran_id' => $sasaran->id,
                        'tahun' => $tahun,
                        'nomor' => (int) $r['nomor'],
                        'nama' => $r['nama'],
                        'target' => $r['target'] ?? null,
                        'urutan' => (int) $r['nomor'],
                        'aktif' => true,
                    ]);
                    $jumlahIku++;
                }
            }
        });

        $pesan = $daftar->count() . ' sasaran' . ($jumlahIku ? ' dan ' . $jumlahIku . ' IKU' : '') . ' ditambahkan.';

        return $this->kembali($tahun, $pesan, 'success', $unitId);
    }

    public function updateSasaran(Request $request, SasaranKegiatan $sasaran)
    {
        $this->izin($request);

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('sasaran_kegiatan', 'kode')->where('tahun', $sasaran->tahun)->where('unit_id', $sasaran->unit_id)->ignore($sasaran->id)],
            'nama' => ['required', 'string', 'max:1000'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'aktif' => ['required', 'boolean'],
        ], ['kode.unique' => 'Kode SK itu sudah dipakai di unit ini tahun ini. Coba kode lain, ya.']);

        $sasaran->update($data + ['urutan' => $data['urutan'] ?? $sasaran->urutan ?? 0]);

        return $this->kembali($sasaran->tahun, 'Sip, sasaran kegiatan disimpan.', 'success', $sasaran->unit_id);
    }

    public function destroySasaran(Request $request, SasaranKegiatan $sasaran)
    {
        $this->izin($request);

        if ($sasaran->iku()->exists()) {
            return $this->kembali($sasaran->tahun, 'Hapus dulu IKU di dalam sasaran ini, atau nonaktifkan saja.', 'error', $sasaran->unit_id);
        }
        $sasaran->delete();

        return $this->kembali($sasaran->tahun, 'Sasaran kegiatan dihapus.', 'success', $sasaran->unit_id);
    }

    // ---------------------------------------------------------------- IKU

    public function store(Request $request)
    {
        $this->izin($request);

        $sasaran = SasaranKegiatan::findOrFail((int) $request->input('sasaran_id'));

        $data = $request->validate([
            'sasaran_id' => ['required', 'integer'],
            'nomor' => ['required', 'integer', 'between:1,99', Rule::unique('iku', 'nomor')->where('sasaran_id', $sasaran->id)],
            'nama' => ['required', 'string', 'max:1000'],
            'target' => ['nullable', 'string', 'max:50'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], ['nomor.unique' => 'Nomor IKU itu sudah dipakai di sasaran ini. Coba nomor lain, ya.']);

        Iku::create($data + ['tahun' => $sasaran->tahun, 'urutan' => $data['urutan'] ?? $data['nomor'], 'aktif' => true]);

        return $this->kembali($sasaran->tahun, 'IKU ditambahkan.', 'success', $sasaran->unit_id);
    }

    public function update(Request $request, Iku $iku)
    {
        $this->izin($request);

        $data = $request->validate([
            'nomor' => ['required', 'integer', 'between:1,99', Rule::unique('iku', 'nomor')->where('sasaran_id', $iku->sasaran_id)->ignore($iku->id)],
            'nama' => ['required', 'string', 'max:1000'],
            'target' => ['nullable', 'string', 'max:50'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'aktif' => ['required', 'boolean'],
        ], ['nomor.unique' => 'Nomor IKU itu sudah dipakai di sasaran ini. Coba nomor lain, ya.']);

        $iku->update($data + ['urutan' => $data['urutan'] ?? $data['nomor']]);

        return $this->kembali($iku->tahun, 'Sip, IKU disimpan.', 'success', $iku->sasaran?->unit_id);
    }

    public function destroy(Request $request, Iku $iku)
    {
        $this->izin($request);

        $n = DB::table('disposisi_surat')->where('iku_id', $iku->id)->count();
        if ($n > 0) {
            return $this->kembali($iku->tahun, "IKU ini sudah dipakai {$n} surat, tidak bisa dihapus. Nonaktifkan saja.", 'error', $iku->sasaran?->unit_id);
        }
        $unitId = $iku->sasaran?->unit_id;
        $iku->delete();

        return $this->kembali($iku->tahun, 'IKU dihapus.', 'success', $unitId);
    }

    // ---------------------------------------------------------------- Kegiatan & Anggaran

    public function storeKegiatan(Request $request)
    {
        $this->izin($request);

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'uraian' => ['required', 'string', 'max:1000'],
            'anggaran' => ['nullable', 'string', 'max:30'],
        ], ['uraian.required' => 'Uraian kegiatannya diisi dulu, ya.']);

        $urutan = (int) KegiatanAnggaran::where('tahun', $data['tahun'])->where('unit_id', $data['unit_id'])->max('urutan') + 1;

        KegiatanAnggaran::create([
            'tahun' => (int) $data['tahun'],
            'unit_id' => (int) $data['unit_id'],
            'urutan' => $urutan,
            'uraian' => trim($data['uraian']),
            'anggaran' => $this->angka($data['anggaran'] ?? ''),
            'aktif' => true,
        ]);

        return $this->kembali((int) $data['tahun'], 'Kegiatan ditambahkan.', 'success', (int) $data['unit_id']);
    }

    public function updateKegiatan(Request $request, KegiatanAnggaran $kegiatan)
    {
        $this->izin($request);

        $data = $request->validate([
            'uraian' => ['required', 'string', 'max:1000'],
            'anggaran' => ['nullable', 'string', 'max:30'],
            'aktif' => ['required', 'boolean'],
        ], ['uraian.required' => 'Uraian kegiatannya diisi dulu, ya.']);

        $kegiatan->update([
            'uraian' => trim($data['uraian']),
            'anggaran' => $this->angka($data['anggaran'] ?? ''),
            'aktif' => (bool) $data['aktif'],
        ]);

        return $this->kembali($kegiatan->tahun, 'Sip, kegiatan disimpan.', 'success', $kegiatan->unit_id);
    }

    public function destroyKegiatan(Request $request, KegiatanAnggaran $kegiatan)
    {
        $this->izin($request);
        $kegiatan->delete();

        return $this->kembali($kegiatan->tahun, 'Kegiatan dihapus.', 'success', $kegiatan->unit_id);
    }

    /** "Rp1.683.124.000,-" / "1683124000" -> 1683124000 */
    private function angka(string $teks): int
    {
        $teks = preg_replace('/,-?\s*$/', '', trim($teks));

        return (int) preg_replace('/\D/', '', $teks);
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

    /**
     * Balik ke Master IKU, tetap di tahun & filter yang sama. Kalau $unitId diisi,
     * halaman melompat ke unit itu (#unit-ID) dan unit tersebut langsung terbuka.
     */
    private function kembali(int $tahun, string $pesan, string $jenis = 'success', ?int $unitId = null)
    {
        $param = array_filter(['tahun' => $tahun, 'unit' => request('_unit'), 'q' => request('_q')], fn($v) => filled($v));
        $url = route('iku.index', $param) . ($unitId ? '#unit-' . $unitId : '');

        return redirect()->to($url)->with($jenis, $pesan)->with('ikuUbahUnit', $jenis === 'error' ? $unitId : null);
    }
}
