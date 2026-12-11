<?php

namespace App\Http\Controllers;

use App\Models\DisposisiSurat;
use App\Models\Pegawai;
use App\Models\SuratTugas;
use App\Models\User;
use App\Services\FontSuratTugas;
use App\Services\SuratTugasDokumen;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Surat Tugas (menu Persuratan).
 *
 * - Dasar kegiatan diambil dari surat disposisi (kegiatan, tanggal, tempat, dan baris "Dasar" otomatis terisi).
 * - Peserta dipilih dari data pegawai. 1 peserta = template perorangan, lebih dari 1 = template dengan lampiran.
 * - Pratinjau live digambar di browser dari isian form (resources/views/surat-tugas/_pratinjau), tanpa request ke server.
 *   Route pratinjau (render template PDF dari server) tetap ada untuk pembanding.
 */
class SuratTugasController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $daftar = SuratTugas::query()
            ->with(['unit', 'peserta'])
            ->when($q !== '', fn($w) => $w->where(fn($x) => $x
                ->where('nomor', 'like', "%{$q}%")
                ->orWhere('kegiatan', 'like', "%{$q}%")
                ->orWhereHas('peserta', fn($p) => $p->where('nama', 'like', "%{$q}%"))))
            ->whereYear('tanggal_surat', \App\Support\TahunAnggaran::aktif()) // tahun anggaran dari login
            ->orderByDesc('tanggal_surat')->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('surat-tugas.index', compact('daftar', 'q'));
    }

    public function create(Request $request)
    {
        $st = new SuratTugas([
            'tempat_ttd' => 'Jakarta',
            'tanggal_surat' => now()->toDateString(),
        ]);
        $this->isiBawaan($st, $request->user());

        // Dibuka dari halaman disposisi: ?surat=ID langsung terisi
        $awal = $request->integer('surat') ?: null;

        return view('surat-tugas.create', $this->dataForm($st, $request->user(), $awal, [], route('surat-tugas.store'), 'POST', 'Simpan Surat Tugas'));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);

        $st = DB::transaction(function () use ($data, $request) {
            $st = SuratTugas::create($this->kolom($data) + ['dibuat_oleh' => $request->user()->id]);
            $this->simpanPeserta($st, $data['peserta']);

            return $st;
        });

        return redirect()->route('surat-tugas.index')->with('success', 'Sip, surat tugas sudah tersimpan!');
    }

    public function edit(Request $request, SuratTugas $suratTugas)
    {
        $suratTugas->load('peserta.pegawai');

        return view('surat-tugas.edit', $this->dataForm(
            $suratTugas,
            $request->user(),
            $suratTugas->disposisi_surat_id,
            $suratTugas->peserta->map(fn($p) => [
                'pegawai_id' => $p->pegawai_id, 'nama' => $p->nama, 'nip' => $p->nip, 'golongan' => $p->golongan,
                'jabatan' => $p->jabatan, 'status' => $this->statusPegawai($p->pegawai?->status_kepegawaian),
                'tanggal_mulai' => $p->tanggal_mulai?->toDateString(), 'tanggal_selesai' => $p->tanggal_selesai?->toDateString(),
            ])->all(),
            route('surat-tugas.update', $suratTugas),
            'PUT',
            'Simpan Perubahan'
        ));
    }

    public function update(Request $request, SuratTugas $suratTugas)
    {
        $data = $this->validasi($request);

        DB::transaction(function () use ($suratTugas, $data) {
            $suratTugas->update($this->kolom($data));
            $suratTugas->peserta()->delete();
            $this->simpanPeserta($suratTugas, $data['peserta']);
        });

        return redirect()->route('surat-tugas.index')->with('success', 'Sip, perubahan surat tugas sudah tersimpan!');
    }

    public function destroy(SuratTugas $suratTugas)
    {
        $suratTugas->delete();

        return redirect()->route('surat-tugas.index')->with('success', 'Surat tugas sudah dihapus.');
    }

    /** PDF dari data tersimpan. */
    public function pdf(SuratTugas $suratTugas)
    {
        return $this->buatPdf(SuratTugasDokumen::dariModel($suratTugas))->stream($suratTugas->namaFile());
    }

    /** Pratinjau live: render template yang sama dengan PDF dari isian form (tidak disimpan). */
    public function pratinjau(Request $request)
    {
        $this->siapkanFont();
        $d = SuratTugasDokumen::dariInput($request->all());

        return response()->view('pdf.surat-tugas', ['d' => $d, 'pratinjau' => true]);
    }

    // ================================================================ helper

    /** Salin font Bookman/Arial dari font sistem (lihat App\Services\FontSuratTugas). */
    private function siapkanFont(): void
    {
        FontSuratTugas::siapkan();
    }

    private function statusPegawai(?string $s): string
    {
        return $s === null || $s === '' ? '' : (str_contains(strtolower($s), 'non') ? 'Non PNS' : 'PNS');
    }

    /**
     * PDF Surat Tugas. Font Bookman/Arial didaftarkan manual ke DomPDF dengan pengaman; kalau ada masalah apa pun
     * dengan font, PDF tetap dibuat memakai font cadangan (DejaVu), tidak pernah error 500 karena font.
     */
    private function buatPdf(array $d)
    {
        $this->siapkanFont();

        try {
            $pdf = Pdf::setPaper('a4', 'portrait');
            $fontPdf = FontSuratTugas::daftarkan($pdf->getDomPDF());
            $pdf->loadView('pdf.surat-tugas', ['d' => $d, 'fontPdf' => $fontPdf]);
            $pdf->render();

            return $pdf;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('PDF surat tugas: ulang dengan font cadangan. ' . $e->getMessage());

            $pdf = Pdf::setPaper('a4', 'portrait')
                ->loadView('pdf.surat-tugas', ['d' => $d, 'fontPdf' => []]);
            $pdf->render();

            return $pdf;
        }
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'disposisi_surat_id' => ['nullable', 'integer', 'exists:disposisi_surat,id'],
            'nomor' => ['required', 'string', 'max:100'],
            'tanggal_surat' => ['required', 'date'],
            'tempat_ttd' => ['nullable', 'string', 'max:100'],
            'kegiatan' => ['required', 'string', 'max:1000'],
            'tempat' => ['nullable', 'string', 'max:500'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'dasar' => ['nullable', 'array', 'max:10'],
            'dasar.*' => ['nullable', 'string', 'max:1000'],
            'penandatangan_pegawai_id' => ['required', 'integer', 'exists:pegawai,id'],
            'penandatangan_jabatan' => ['required', 'string', 'max:255'],
            'penandatangan_nama' => ['required', 'string', 'max:150'],
            'peserta' => ['required', 'array', 'min:1', 'max:60'],
            'peserta.*.pegawai_id' => ['nullable', 'integer'],
            'peserta.*.nama' => ['required', 'string', 'max:150'],
            'peserta.*.nip' => ['nullable', 'string', 'max:50'],
            'peserta.*.golongan' => ['nullable', 'string', 'max:100'],
            'peserta.*.jabatan' => ['nullable', 'string', 'max:255'],
            'peserta.*.tanggal_mulai' => ['nullable', 'date'],
            'peserta.*.tanggal_selesai' => ['nullable', 'date', 'after_or_equal:peserta.*.tanggal_mulai'],
        ], [
            'peserta.required' => 'Pilih minimal satu peserta.',
            'peserta.min' => 'Pilih minimal satu peserta.',
            'penandatangan_pegawai_id.required' => 'Pilih penandatangan.',
            'peserta.*.nama.required' => 'Nama peserta wajib diisi.',
        ]);

        // Penandatangan harus pegawai ber-role "Penanggung Jawab Kegiatan"; nama diambil dari data pegawai.
        $pj = Pegawai::query()->whereKey($data['penandatangan_pegawai_id'])
            ->where('role_penandatangan', 'Penanggung Jawab Kegiatan')->first();
        if (!$pj) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'penandatangan_pegawai_id' => 'Penandatangan harus pegawai dengan role Penanggung Jawab Kegiatan.',
            ]);
        }
        $data['penandatangan_nama'] = $pj->nama;

        // Surat disposisi hanya boleh dari unit sendiri (admin bebas)
        if (!empty($data['disposisi_surat_id'])) {
            $boleh = DisposisiSurat::query()->whereKey($data['disposisi_surat_id'])
                ->when(!$request->user()->isAdmin(), fn($q) => $q->where('unit_id', $request->user()->unit_id))->exists();
            abort_unless($boleh, 403, 'Surat disposisi ini punya unit lain, bukan unit kamu.');
        }

        return $data;
    }

    private function kolom(array $d): array
    {
        $selesai = $d['tanggal_selesai'] ?? null;

        return [
            'disposisi_surat_id' => $d['disposisi_surat_id'] ?? null,
            'nomor' => trim($d['nomor']),
            'tanggal_surat' => $d['tanggal_surat'],
            'tempat_ttd' => trim((string) ($d['tempat_ttd'] ?? '')) ?: 'Jakarta',
            'kegiatan' => trim($d['kegiatan']),
            'tempat' => trim((string) ($d['tempat'] ?? '')) ?: null,
            'tanggal_mulai' => $d['tanggal_mulai'],
            'tanggal_selesai' => ($selesai && $selesai !== $d['tanggal_mulai']) ? $selesai : null,
            'dasar' => array_values(array_filter(array_map(fn($x) => trim((string) $x), $d['dasar'] ?? []), fn($x) => $x !== '')),
            'penandatangan_pegawai_id' => $d['penandatangan_pegawai_id'],
            'penandatangan_jabatan' => trim($d['penandatangan_jabatan']),
            'penandatangan_nama' => trim($d['penandatangan_nama']),
        ];
    }

    private function simpanPeserta(SuratTugas $st, array $peserta): void
    {
        foreach (array_values($peserta) as $i => $p) {
            $pm = $p['tanggal_mulai'] ?? null;
            $ps = $p['tanggal_selesai'] ?? null;
            $st->peserta()->create([
                'pegawai_id' => $p['pegawai_id'] ?? null,
                'nama' => trim($p['nama']),
                'nip' => trim((string) ($p['nip'] ?? '')) ?: null,
                'golongan' => trim((string) ($p['golongan'] ?? '')) ?: null,
                'jabatan' => trim((string) ($p['jabatan'] ?? '')) ?: null,
                // Kosong / sama dengan tanggal surat tugas = ikut tanggal kegiatan
                'tanggal_mulai' => $pm && ($pm !== $st->tanggal_mulai?->toDateString() || ($ps && $ps !== $st->tanggal_selesai?->toDateString())) ? $pm : null,
                'tanggal_selesai' => $pm && $ps && $ps !== $pm ? $ps : null,
                'urutan' => $i,
            ]);
        }
    }

    /** Penandatangan bawaan: pegawai ber-role Penanggung Jawab Kegiatan (yang dipakai surat tugas terakhir bila ada). */
    /** Nomor bawaan: penanda yang nanti diganti Srikandi dengan nomor naskah. */
    public const NOMOR_BAWAAN = '${nomor_naskah}';

    private function isiBawaan(SuratTugas $st, User $u): void
    {
        $st->nomor = self::NOMOR_BAWAAN;

        $terakhir = SuratTugas::query()->whereNotNull('penandatangan_pegawai_id')->latest('id')->first();
        $pj = $terakhir
            ? Pegawai::where('role_penandatangan', 'Penanggung Jawab Kegiatan')->find($terakhir->penandatangan_pegawai_id)
            : null;
        $pj ??= Pegawai::where('role_penandatangan', 'Penanggung Jawab Kegiatan')->orderBy('urutan')->orderBy('nama')->first();

        if ($pj) {
            $st->penandatangan_pegawai_id = $pj->id;
            $st->penandatangan_nama = $pj->nama;
            $st->penandatangan_jabatan = $terakhir?->penandatangan_jabatan ?: ($pj->unit_kerja ?: $pj->jabatan);
        }
    }

    private function dataForm(SuratTugas $st, User $u, ?int $disposisiAwal, array $pesertaAwal, string $action, string $method, string $submit): array
    {
        $this->siapkanFont(); // font pratinjau = font PDF
        $disposisi = DisposisiSurat::query()
            ->when(!$u->isAdmin(), fn($q) => $q->where('unit_id', $u->unit_id))
            ->where(fn($q) => $q->whereNotNull('tanggal_kegiatan')->orWhere('id', $disposisiAwal))
            ->where(fn($q) => $q->whereDate('tanggal_terima', '>=', now()->subDays(180))->orWhere('id', $disposisiAwal))
            ->orderByDesc('tanggal_kegiatan')->orderByDesc('id')->limit(200)
            ->get(['id', 'nomor_surat', 'asal_surat', 'perihal', 'tanggal_surat', 'tanggal_kegiatan', 'tanggal_selesai', 'tempat']);

        $pegawai = Pegawai::orderByRaw('urutan is null')->orderBy('urutan')->orderBy('nama')
            ->get(['id', 'nama', 'nip', 'pangkat', 'golongan', 'jabatan', 'unit_kerja', 'status_kepegawaian', 'role_penandatangan']);
        $penandatangan = $pegawai->where('role_penandatangan', 'Penanggung Jawab Kegiatan')->values();

        return [
            'st' => $st,
            'disposisi' => $disposisi,
            'disposisiAwal' => $disposisiAwal,
            'pegawai' => $pegawai,
            'penandatangan' => $penandatangan,
            'pesertaAwal' => $pesertaAwal,
            'action' => $action,
            'method' => $method,
            'submit' => $submit,
        ];
    }
}
