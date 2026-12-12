<?php

namespace App\Http\Controllers;

use App\Models\KegiatanAnggaran;
use App\Models\Pejabat;
use App\Models\PerjanjianKinerja;
use App\Models\PerjanjianKinerjaLog;
use App\Models\SasaranKegiatan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Perjanjian Kinerja (menu Persuratan).
 *
 * - Template surat (paragraf, PIHAK PERTAMA/KEDUA, kop) tetap, yang diisi hanya:
 *   tahun, judul jabatan, nama & jabatan pihak 1/2 (pilih dari Data Pejabat atau ketik manual),
 *   tempat/tanggal, dan tabel lampiran (sasaran -> indikator -> target, kegiatan -> anggaran).
 * - Tabel lampiran dikirim dari form sebagai JSON (sasaran_json, kegiatan_json).
 * - PDF dibuka di browser.
 * - Tiap buat / ubah / hapus dicatat di log (PerjanjianKinerjaLog), tampil lewat tombol Log di daftar.
 * - Di form, memilih unit mengisi Pihak Pertama (pejabat unit), Pihak Kedua (pejabat atasan),
 *   dan Master IKU unit tersebut. Dropdown unit hanya pembantu isian, tidak ikut disimpan.
 */
class PerjanjianKinerjaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        // Bawaan: tahun anggaran dari login. ?tahun= (kosong) tetap bisa menampilkan semua tahun.
        $tahun = $request->has('tahun') ? $request->query('tahun') : \App\Support\TahunAnggaran::aktif();

        $daftar = PerjanjianKinerja::query()
            ->with('unit')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('judul_jabatan', 'like', "%{$q}%")
                        ->orWhere('pihak1_nama', 'like', "%{$q}%")
                        ->orWhere('pihak2_nama', 'like', "%{$q}%");
                });
            })
            ->when($tahun, fn($query) => $query->where('tahun', (int) $tahun))
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        // Log aktivitas: per PK (tombol Log di tiap baris) + 50 aktivitas terakhir (tombol Log aktivitas).
        $logPerPk = collect();
        $logTerbaru = collect();
        if (Schema::hasTable('perjanjian_kinerja_log')) {
            $logPerPk = PerjanjianKinerjaLog::with('user:id,name')
                ->whereIn('perjanjian_kinerja_id', $daftar->pluck('id'))
                ->latest('id')->get()
                ->groupBy('perjanjian_kinerja_id')
                ->map(fn($rows) => $rows->take(30)->map(fn($l) => $this->barisLog($l))->values());
            $logTerbaru = PerjanjianKinerjaLog::with('user:id,name')->latest('id')->limit(50)->get()
                ->map(fn($l) => $this->barisLog($l))->values();
        }

        $daftarTahun = PerjanjianKinerja::query()
            ->select('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun');

        return view('perjanjian-kinerja.index', [
            'daftar' => $daftar,
            'daftarTahun' => $daftarTahun,
            'q' => $q,
            'tahun' => $tahun,
            'jumlahPejabat' => Pejabat::count(),
            'logPerPk' => $logPerPk,
            'logTerbaru' => $logTerbaru,
        ]);
    }

    public function create()
    {
        // Bawaan: tahun anggaran yang sedang aktif (dipilih saat login / dari sidebar)
        $tahun = \App\Support\TahunAnggaran::aktif();

        $pk = new PerjanjianKinerja([
            'tahun' => $tahun,
            'tempat' => 'Jakarta',
            'tanggal' => 'Januari ' . $tahun,
            'sasaran' => [
                ['kode' => 'SP.1', 'uraian' => '', 'indikator' => [['uraian' => '', 'target' => '']]],
            ],
            'kegiatan' => [
                ['uraian' => '', 'anggaran' => 0],
            ],
        ]);

        return view('perjanjian-kinerja.create', $this->dataForm($pk, route('pk.store'), 'POST', 'Simpan Perjanjian Kinerja'));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $data['dibuat_oleh'] = $request->user()->id;
        // Non-admin: unit_id diisi otomatis oleh BelongsToUnit. Admin: pakai unit akunnya (boleh null).
        $data['unit_id'] = $request->user()->unit_id;

        $pk = PerjanjianKinerja::create($data);
        PerjanjianKinerjaLog::catat($pk, 'dibuat');

        return redirect()->route('pk.edit', $pk)->with('success', 'Sip, Perjanjian Kinerja sudah tersimpan!');
    }

    public function edit(PerjanjianKinerja $pk)
    {
        return view('perjanjian-kinerja.edit', $this->dataForm($pk, route('pk.update', $pk), 'PUT', 'Simpan Perubahan'));
    }

    public function update(Request $request, PerjanjianKinerja $pk)
    {
        $pk->fill($this->validasi($request));
        $berubah = $this->bagianBerubah($pk);
        $pk->save();

        if ($berubah) {
            PerjanjianKinerjaLog::catat($pk, 'diubah', $berubah);
        }

        return redirect()->route('pk.edit', $pk)->with('success', 'Sip, Perjanjian Kinerja sudah diperbarui.');
    }

    public function destroy(PerjanjianKinerja $pk)
    {
        PerjanjianKinerjaLog::catat($pk, 'dihapus');
        $pk->delete();

        return redirect()->route('pk.index')->with('success', 'Perjanjian Kinerja sudah dihapus.');
    }

    /** Lihat PDF di browser. */
    public function pdf(PerjanjianKinerja $pk)
    {
        return $this->buatPdf($pk)->stream($pk->namaFile());
    }

    // ================================================================ helper

    /** Nama bagian (bahasa manusia) yang berubah, dari atribut yang dirty. */
    private function bagianBerubah(PerjanjianKinerja $pk): array
    {
        $label = [
            'tahun' => 'Tahun',
            'judul_jabatan' => 'Jabatan pada judul',
            'pihak1_pejabat_id' => 'Pihak Pertama',
            'pihak1_nama' => 'Pihak Pertama',
            'pihak1_jabatan' => 'Pihak Pertama',
            'pihak2_pejabat_id' => 'Pihak Kedua',
            'pihak2_nama' => 'Pihak Kedua',
            'pihak2_jabatan' => 'Pihak Kedua',
            'tempat' => 'Tempat & tanggal',
            'tanggal' => 'Tempat & tanggal',
            'sasaran' => 'Tabel sasaran & indikator',
            'kegiatan' => 'Tabel kegiatan & anggaran',
        ];

        $hasil = [];
        foreach (array_keys($pk->getDirty()) as $kolom) {
            // Kolom JSON: bandingkan isinya, bukan teks JSON-nya
            if (in_array($kolom, ['sasaran', 'kegiatan'], true)
                && json_encode($pk->getOriginal($kolom)) === json_encode($pk->getAttribute($kolom))) {
                continue;
            }
            if (isset($label[$kolom])) {
                $hasil[] = $label[$kolom];
            }
        }

        return array_values(array_unique($hasil));
    }

    private function barisLog(PerjanjianKinerjaLog $l): array
    {
        return [
            'aksi' => $l->aksi,
            'aksi_label' => PerjanjianKinerjaLog::AKSI[$l->aksi] ?? ucfirst($l->aksi),
            'judul' => $l->judul,
            'oleh' => $l->user?->name ?? 'Sistem',
            'waktu' => $l->created_at?->timezone(config('app.timezone'))->locale('id')->translatedFormat('d M Y, H:i'),
            'perubahan' => $l->perubahan ?? [],
        ];
    }

    private function buatPdf(PerjanjianKinerja $pk)
    {
        return Pdf::loadView('pdf.perjanjian-kinerja', ['pk' => $pk])->setPaper('a4', 'portrait');
    }

    private function dataForm(PerjanjianKinerja $pk, string $action, string $method, string $submitLabel): array
    {
        return [
            'pk' => $pk,
            // unit_id dipakai form untuk memilih Pihak Pertama/Kedua berdasarkan unit.
            'pejabatList' => Pejabat::urut()->get(['id', 'nama', 'jabatan', 'unit_id']),
            'ikuMaster' => $this->ikuMaster(),
            'kegiatanMaster' => $this->kegiatanMaster(),
            'action' => $action,
            'method' => $method,
            'submitLabel' => $submitLabel,
        ];
    }

    /**
     * Isi Master IKU (menu Master IKU) per tahun, dalam bentuk tabel sasaran PK:
     * [2026 => [{unit_id: 3, kode: "SK.1", uraian: "...", indikator: [{uraian, target}]}]]
     * Dipakai form: setelah unit dipilih, sasaran milik unit itu (unit_id) yang diambil.
     * Hanya SK & IKU yang aktif.
     * Aman kalau migrasi IKU belum dijalankan (hasilnya kosong, tombol tidak muncul).
     */
    private function ikuMaster(): array
    {
        if (!Schema::hasTable('sasaran_kegiatan') || !Schema::hasTable('iku')) {
            return [];
        }

        return SasaranKegiatan::query()
            ->with(['iku' => fn($q) => $q->where('aktif', true)])
            ->where('aktif', true)
            ->orderByDesc('tahun')->orderBy('urutan')->orderBy('kode')
            ->get()
            ->filter(fn($s) => $s->iku->isNotEmpty())
            ->groupBy('tahun')
            ->map(fn($daftar) => $daftar->map(fn($s) => [
                'unit_id' => $s->unit_id,
                'kode' => $s->kode,
                'uraian' => $s->nama,
                'indikator' => $s->iku->map(fn($i) => [
                    'uraian' => $i->nama,
                    'target' => (string) $i->target,
                ])->values()->all(),
            ])->values()->all())
            ->all();
    }

    /**
     * Master Kegiatan & Anggaran per tahun (diisi IkuTahun2026Seeder), untuk tombol "Ambil" di form:
     * [2026 => [{unit_id: 3, uraian: "...", anggaran: 1683124000}]]
     * Hanya yang aktif. Aman kalau migrasi kegiatan_anggaran belum dijalankan (hasilnya kosong).
     */
    private function kegiatanMaster(): array
    {
        if (!Schema::hasTable('kegiatan_anggaran')) {
            return [];
        }

        return KegiatanAnggaran::query()
            ->where('aktif', true)
            ->orderByDesc('tahun')->orderBy('urutan')->orderBy('id')
            ->get()
            ->groupBy('tahun')
            ->map(fn($daftar) => $daftar->map(fn($k) => [
                'unit_id' => $k->unit_id,
                'uraian' => $k->uraian,
                'anggaran' => (int) $k->anggaran,
            ])->values()->all())
            ->all();
    }

    private function validasi(Request $request): array
    {
        $request->merge([
            'sasaran' => $this->rapikanSasaran(json_decode((string) $request->input('sasaran_json'), true)),
            'kegiatan' => $this->rapikanKegiatan(json_decode((string) $request->input('kegiatan_json'), true)),
        ]);

        $data = Validator::make($request->all(), [
            'tahun' => 'required|integer|min:2000|max:2100',
            'judul_jabatan' => 'required|string|max:255',
            'pihak1_pejabat_id' => 'nullable|integer|exists:pejabat,id',
            'pihak1_nama' => 'required|string|max:255',
            'pihak1_jabatan' => 'required|string|max:255',
            'pihak2_pejabat_id' => 'nullable|integer|exists:pejabat,id',
            'pihak2_nama' => 'required|string|max:255',
            'pihak2_jabatan' => 'required|string|max:255',
            'tempat' => 'required|string|max:100',
            'tanggal' => 'nullable|string|max:100',
            'sasaran' => 'required|array|min:1',
            'sasaran.*.kode' => 'nullable|string|max:20',
            'sasaran.*.uraian' => 'required|string|max:1000',
            'sasaran.*.indikator' => 'required|array|min:1',
            'sasaran.*.indikator.*.uraian' => 'required|string|max:1000',
            'sasaran.*.indikator.*.target' => 'nullable|string|max:100',
            'kegiatan' => 'array',
            'kegiatan.*.uraian' => 'required|string|max:1000',
            'kegiatan.*.anggaran' => 'integer|min:0',
        ], [
            'pihak1_nama.required' => 'Nama Pihak Pertama wajib diisi.',
            'pihak1_jabatan.required' => 'Jabatan Pihak Pertama wajib diisi.',
            'pihak2_nama.required' => 'Nama Pihak Kedua wajib diisi.',
            'pihak2_jabatan.required' => 'Jabatan Pihak Kedua wajib diisi.',
            'judul_jabatan.required' => 'Jabatan pada judul wajib diisi.',
            'sasaran.required' => 'Tambahkan minimal satu sasaran program.',
            'sasaran.min' => 'Tambahkan minimal satu sasaran program.',
            'sasaran.*.uraian.required' => 'Uraian sasaran program wajib diisi.',
            'sasaran.*.indikator.required' => 'Tiap sasaran program butuh minimal satu indikator kinerja.',
            'sasaran.*.indikator.min' => 'Tiap sasaran program butuh minimal satu indikator kinerja.',
            'sasaran.*.indikator.*.uraian.required' => 'Uraian indikator kinerja wajib diisi.',
            'kegiatan.*.uraian.required' => 'Uraian kegiatan wajib diisi.',
        ])->validate();

        return [
            'tahun' => (int) $data['tahun'],
            'judul_jabatan' => trim($data['judul_jabatan']),
            'pihak1_pejabat_id' => $data['pihak1_pejabat_id'] ?? null,
            'pihak1_nama' => trim($data['pihak1_nama']),
            'pihak1_jabatan' => trim($data['pihak1_jabatan']),
            'pihak2_pejabat_id' => $data['pihak2_pejabat_id'] ?? null,
            'pihak2_nama' => trim($data['pihak2_nama']),
            'pihak2_jabatan' => trim($data['pihak2_jabatan']),
            'tempat' => trim($data['tempat']),
            'tanggal' => isset($data['tanggal']) ? trim($data['tanggal']) : null,
            'sasaran' => $data['sasaran'],
            'kegiatan' => $data['kegiatan'] ?? [],
        ];
    }

    /** Ambil hanya kunci yang dikenal + trim teks. Baris yang benar-benar kosong dibuang. */
    private function rapikanSasaran($sasaran): array
    {
        if (!is_array($sasaran)) {
            return [];
        }

        $hasil = [];
        foreach ($sasaran as $s) {
            if (!is_array($s)) {
                continue;
            }

            $indikator = [];
            foreach ((array) ($s['indikator'] ?? []) as $ind) {
                if (!is_array($ind)) {
                    continue;
                }
                $u = trim((string) ($ind['uraian'] ?? ''));
                $t = trim((string) ($ind['target'] ?? ''));
                if ($u === '' && $t === '') {
                    continue;
                }
                $indikator[] = ['uraian' => $u, 'target' => $t];
            }

            $kode = trim((string) ($s['kode'] ?? ''));
            $uraian = trim((string) ($s['uraian'] ?? ''));
            if ($kode === '' && $uraian === '' && !$indikator) {
                continue;
            }

            $hasil[] = ['kode' => $kode, 'uraian' => $uraian, 'indikator' => $indikator];
        }

        return $hasil;
    }

    private function rapikanKegiatan($kegiatan): array
    {
        if (!is_array($kegiatan)) {
            return [];
        }

        $hasil = [];
        foreach ($kegiatan as $k) {
            if (!is_array($k)) {
                continue;
            }
            $u = trim((string) ($k['uraian'] ?? ''));
            $a = (int) preg_replace('/\D/', '', (string) ($k['anggaran'] ?? ''));
            if ($u === '' && $a === 0) {
                continue;
            }
            $hasil[] = ['uraian' => $u, 'anggaran' => $a];
        }

        return $hasil;
    }
}