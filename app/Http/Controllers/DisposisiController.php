<?php

namespace App\Http\Controllers;

use App\Models\Disposisi;
use App\Models\DisposisiSurat;
use App\Models\DisposisiFeedback;
use App\Notifications\DisposisiBaru;
use App\Models\Iku;
use App\Models\SasaranKegiatan;
use App\Models\User;
use App\Services\GoogleKalenderService;
use App\Services\BebanAgenda;
use App\Services\NotifikasiDisposisi;
use App\Services\BacaUndangan;
use App\Services\PdfTeks;
use App\Services\RingkasAi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Modul Disposisi (Persuratan).
 *
 * Alur:
 * 1. TU (TU Unit / TU Sekretariat) atau admin HANYA MENCATAT surat masuk dan memilih Eselon II tujuan.
 *    Sistem membuat disposisi pertama "TU -> Eselon II" tanpa instruksi (label: "Mohon disposisi").
 * 2. Eselon II membuka disposisi (otomatis "Sudah dibaca"), lalu:
 *    - Teruskan ke bawahan dengan instruksi, catatan, batas waktu, atau
 *    - Selesaikan dengan laporan tindak lanjut (+ lampiran opsional).
 * 3. Surat otomatis "Selesai" kalau semua cabang disposisinya tuntas.
 *
 * Tidak memakai global scope unit, akses dicek lewat DisposisiSurat::scopeTerlihatOleh().
 *
 * Halaman Disposisi punya tab (?tampil=): perlu (Eselon II), daftar, kalender, jadwal, matriks (admin / TU Unit / Eselon II).
 * - Daftar: hanya untuk pengelola (TU Unit, Eselon II, admin).
 * - Kalender, Jadwal Pegawai: semua akun yang terlibat.
 *
 * Hak akses:
 * - Catat surat, semua disposisi, teruskan, hapus: TU Unit, Eselon II (+ admin).
 * - Semua akun yang terlibat: lihat detail, beri feedback, selesaikan (lewat popup di tab Kalender).
 * - Penerima yang sudah menghubungkan Google Calendar otomatis dapat event + notifikasi.
 *
 * Notifikasi lonceng:
 * - DisposisiBaru: dikirim dari kirim() di sini.
 * - Lainnya (feedback, selesai, dibatalkan, surat berubah): lewat App\Services\NotifikasiDisposisi.
 */
class DisposisiController extends Controller
{
    private const FILE_RULE = ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'];

    // ================================================================ halaman (3 tab)

    public function index(Request $request)
    {
        $user = $request->user();
        $bolehCatat = $this->bolehCatat($user);
        $pengelola = DisposisiSurat::bolehKelola($user);

        $es2 = $user->role === User::ROLE_ESELON2;

        // Parameter khas tab Daftar: kalau ada, ini request Daftar walau ?tampil= tidak dikirim
        // (form cari dan tombol Reset di Daftar tidak membawa tampil)
        $adaFilterDaftar = $request->hasAny(['q', 'status', 'sifat', 'unit', 'dari', 'sampai', 'urut', 'page']);

        $tampil = (string) $request->query('tampil', ($es2 && !$adaFilterDaftar) ? 'perlu' : 'daftar');
        if ($tampil === 'hari-ini') {
            $tampil = 'kalender';
        }
        if (!in_array($tampil, ['perlu', 'daftar', 'kalender', 'jadwal', 'matriks'], true)) {
            $tampil = ($es2 && !$adaFilterDaftar) ? 'perlu' : 'daftar';
        }
        // Tab Perlu Disposisi hanya untuk Eselon II
        if ($tampil === 'perlu' && !$es2) {
            $tampil = 'daftar';
        }

        if ($tampil === 'perlu') {
            return view('disposisi.perlu', $this->dataPerlu($user) + ['tampil' => 'perlu']);
        }
        if ($tampil === 'kalender') {
            $data = app(KalenderDisposisiController::class)->dataKalender($request);

            return view('disposisi.kalender', $data + [
                'tampil' => 'kalender',
                'bolehKelola' => $pengelola,
                'bolehCatat' => $bolehCatat,
            ]);
        }

        // Link lama "Matriks tim" di Jadwal Pegawai -> tab Matriks Disposisi
        if ($tampil === 'jadwal' && $request->query('mode') === 'matriks' && JadwalPegawaiController::bolehMatriks($user)) {
            return redirect()->route('disposisi.index', ['tampil' => 'matriks'] + $request->except(['tampil', 'mode', 'pegawai']));
        }
        if ($tampil === 'matriks' && !JadwalPegawaiController::bolehMatriks($user)) {
            $tampil = 'jadwal';
        }
        if ($tampil === 'matriks') {
            return view('disposisi.matriks', app(JadwalPegawaiController::class)->dataMatriksTab($request) + ['bolehCatat' => $bolehCatat]);
        }

        if ($tampil === 'jadwal') {
            $data = app(JadwalPegawaiController::class)->data($request);

            return view('disposisi.jadwal', $data);
        }

        // ---- tab Daftar (semua akun melihat semua surat)  ----
        $q = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('status', '');
        $fSifat = (string) $request->query('sifat', '');
        $fUnit = (int) $request->query('unit', 0);
        $fDari = (string) $request->query('dari', '');
        $fSampai = (string) $request->query('sampai', '');
        $fUrut = (string) $request->query('urut', 'terbaru');
        $polaTgl = '/^\d{4}-\d{2}-\d{2}$/';

        $cariSurat = function ($w) use ($q) {
            $w->where('nomor_surat', 'like', "%{$q}%")
                ->orWhere('perihal', 'like', "%{$q}%")
                ->orWhere('asal_surat', 'like', "%{$q}%")
                ->orWhere('nomor_agenda', 'like', "%{$q}%")
                ->orWhereHas('disposisi.kepada', fn($k) => $k->where('name', 'like', "%{$q}%"));
        };

        $query = DisposisiSurat::query()
            ->with(['unit', 'disposisi.kepada.unit'])
            ->when($q !== '', fn($x) => $x->where($cariSurat))
            ->when($filter === 'terlambat', fn($x) => $x->where('status', 'proses')
                ->whereHas('disposisi', fn($d) => $d->whereIn('status', Disposisi::TERBUKA)
                    ->whereNotNull('batas_waktu')->whereDate('batas_waktu', '<', today())))
            ->when(in_array($filter, ['proses', 'selesai'], true), fn($x) => $x->where('status', $filter))
            ->when(array_key_exists($fSifat, DisposisiSurat::SIFAT), fn($x) => $x->where('sifat', $fSifat))
            ->when($fUnit > 0, fn($x) => $x->whereHas('disposisi', fn($d) => $d->whereIn('status', Disposisi::TERBUKA)
                ->whereHas('kepada', fn($k) => $k->where('unit_id', $fUnit))))
            ->when(preg_match($polaTgl, $fDari), fn($x) => $x->whereDate('tanggal_terima', '>=', $fDari))
            ->when(preg_match($polaTgl, $fSampai), fn($x) => $x->whereDate('tanggal_terima', '<=', $fSampai))
            // Tahun anggaran aktif; dilewati kalau user menyaring rentang tanggal sendiri
            ->when(!preg_match($polaTgl, $fDari) && !preg_match($polaTgl, $fSampai),
                fn($x) => $x->whereRaw('YEAR(COALESCE(tanggal_kegiatan, tanggal_terima)) = ?', [\App\Support\TahunAnggaran::aktif()]));

        $tglTampil = 'DATE(COALESCE(tanggal_kegiatan, tanggal_terima))';
        $hariIni = today()->toDateString();

        match ($fUrut) {
            'terlama' => $query->orderByRaw("$tglTampil ASC")->oldest('id'),
            'batas' => $query
                ->withMin(['disposisi as batas_terdekat' => fn($d) => $d->whereIn('status', Disposisi::TERBUKA)], 'batas_waktu')
                ->orderByRaw('batas_terdekat IS NULL')->orderBy('batas_terdekat')->latest('id'),
            default => $query
                ->orderByRaw("CASE WHEN $tglTampil = ? THEN 0 ELSE 1 END", [$hariIni])
                ->orderByRaw("$tglTampil DESC")
                ->orderByRaw('waktu_mulai IS NULL')
                ->orderBy('waktu_mulai')
                ->latest('id'),
        };
        $surat = $query->paginate(15)->withQueryString();
        $daftarUnit = \App\Models\Unit::orderBy('nama')->get(['id', 'nama']);

        return view('disposisi.index', compact('q', 'filter', 'surat', 'bolehCatat', 'daftarUnit') + ['tampil' => 'daftar']);
    }

    // ================================================================ salin agenda (WA)

    /**
     * Teks agenda siap kirim ke WhatsApp, untuk TU (tombol "Salin agenda" di tab Daftar).
     * GET ?dari=Y-m-d&sampai=Y-m-d&unit=1  ->  {teks, jumlah}
     */
    public function salinAgenda(Request $request)
    {
        $data = $request->validate([
            'dari' => ['required', 'date_format:Y-m-d'],
            'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'unit' => ['nullable', 'boolean'],
        ]);

        $dari = \Illuminate\Support\Carbon::parse($data['dari']);
        $sampai = \Illuminate\Support\Carbon::parse($data['sampai']);
        if ($dari->diffInDays($sampai) > 31) {
            return response()->json(['message' => 'Rentangnya maksimal 31 hari ya.'], 422);
        }

        return response()->json(\App\Services\SalinAgenda::buat(
            $request->user(), $dari, $sampai, (bool) ($data['unit'] ?? true)
        ));
    }

    // ================================================================ catat surat

    public function create(Request $request)
    {
        abort_unless($this->bolehCatat($request->user()), 403);

        return view('disposisi.create', [
            'es2' => $this->daftarEs2($request->user()),
            'ikuDaftar' => SasaranKegiatan::pilihan(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($this->bolehCatat($user), 403);

        $data = $request->validate([
            'nomor_agenda' => ['nullable', 'string', 'max:100'],
            'nomor_surat' => ['required', 'string', 'max:150'],
            'tanggal_surat' => ['nullable', 'date'],
            'tanggal_terima' => ['required', 'date'],
            'asal_surat' => ['required', 'string', 'max:255'],
            'perihal' => ['required', 'string', 'max:2000'],
            'isi_ringkas' => ['nullable', 'string', 'max:5000'],
            'sifat' => ['required', Rule::in(array_keys(DisposisiSurat::SIFAT))],
            'lampiran' => ['nullable', 'string', 'max:150'],
            'tanggal_kegiatan' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_kegiatan'],
            'waktu_mulai' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'waktu_selesai' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'tempat' => ['nullable', 'string', 'max:255'],
            'link_berkas' => ['nullable', 'url', 'starts_with:http://,https://', 'max:500'],
            'jenis' => ['nullable', Rule::in(array_keys(JadwalPegawaiController::JENIS))],
            'link_daring' => ['nullable', 'url', 'starts_with:http://,https://', 'max:500'],
        ] + $this->aturanCatat($user));

        $iku = $this->bacaIku($request, null, false);

        [$surat, $baru] = DB::transaction(function () use ($request, $data, $user, $iku) {
            $surat = DisposisiSurat::create([
                'unit_id' => $user->unit_id,
                'nomor_agenda' => $data['nomor_agenda'] ?? null,
                'nomor_surat' => $data['nomor_surat'],
                'tanggal_surat' => $data['tanggal_surat'] ?? null,
                'tanggal_terima' => $data['tanggal_terima'],
                'asal_surat' => $data['asal_surat'],
                'perihal' => $data['perihal'],
                'isi_ringkas' => $data['isi_ringkas'] ?? null,
                'sifat' => $data['sifat'],
                'lampiran' => $data['lampiran'] ?? null,
                'tanggal_kegiatan' => $data['tanggal_kegiatan'] ?? null,
                'tanggal_selesai' => $this->akhirRentang($data),
                'waktu_mulai' => !empty($data['tanggal_kegiatan']) ? ($data['waktu_mulai'] ?? null) : null,
                'waktu_selesai' => !empty($data['tanggal_kegiatan']) ? ($data['waktu_selesai'] ?? null) : null,
                'tempat' => $data['tempat'] ?? null,
                'status' => 'proses',
                'dibuat_oleh' => $user->id,
                'jenis' => $data['jenis'] ?? 'surat_masuk',
                'link_daring' => $data['link_daring'] ?? null,
                'link_berkas' => $data['link_berkas'] ?? null,
            ]);

            // Usulan IKU dari TU (boleh kosong; Eselon II yang menetapkan saat meneruskan)
            $this->simpanIku($surat, $iku, $user);

            // Disposisi pertama TU -> Eselon II (tanpa instruksi)
            $baru = $this->kirim($surat, null, $user, $data);

            return [$surat, $baru];
        });

        $g = $this->sinkronGoogle($baru);

        return redirect()->route('disposisi.show', $surat)
            ->with('success', 'Beres! Surat sudah dicatat dan diteruskan ke Eselon II untuk didisposisikan.' . $g);
    }

    /**
     * Upload undangan / surat -> AI membaca dan mengembalikan isian form (JSON).
     * Berkas tidak disimpan. Pengguna tetap mengecek & mengubah isian sebelum menyimpan.
     */
    public function bacaUndangan(Request $request)
    {
        abort_unless($this->bolehCatat($request->user()), 403);

        $request->validate(
            ['file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png']],
            [
                'file.required' => 'Pilih file undangannya dulu, ya.',
                'file.max' => 'File-nya kegedean. Maksimal 10 MB, ya.',
                'file.mimes' => 'Format ini belum bisa dibaca. Pakai PDF, JPG, atau PNG, ya.',
                'file.uploaded' => 'Upload-nya gagal. Coba lagi, ya (maksimal 10 MB).',
            ]
        );

        $f = $request->file('file');

        try {
            $isian = BacaUndangan::baca($f->getRealPath(), (string) $f->getMimeType());
        } catch (\RuntimeException $e) {
            return response()->json(['galat' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['galat' => 'Ada kendala waktu membaca surat. Isi manual dulu, ya.'], 500);
        }

        if ($isian === []) {
            return response()->json(['galat' => 'AI belum nemu data yang bisa diisi dari file ini. Isi manual aja, ya.'], 422);
        }

        return response()->json(['isian' => $isian]);
    }

    // ================================================================ ubah surat

    public function edit(Request $request, DisposisiSurat $surat)
    {
        abort_unless($this->bolehUbah($request->user(), $surat), 403, 'Surat ini nggak bisa kamu ubah, ya.');

        return view('disposisi.edit', [
            'surat' => $surat,
            'ikuDaftar' => SasaranKegiatan::pilihan(null, $surat->iku_id),
        ]);
    }

    /**
     * Ubah data surat / jadwal kegiatan. Penerima disposisi tidak diubah di sini.
     * Perubahan yang memengaruhi event (jadwal, tempat, link, judul, isi, sifat, jenis):
     * - dikabari lewat lonceng ke penerima yang masih terlibat, dan
     * - diteruskan ke Google Calendar (event unit dan event tiap penerima) bila aktif.
     */
    public function update(Request $request, DisposisiSurat $surat)
    {
        abort_unless($this->bolehUbah($request->user(), $surat), 403, 'Surat ini nggak bisa kamu ubah, ya.');

        $data = $request->validate([
            'nomor_surat' => ['required', 'string', 'max:150'],
            'tanggal_surat' => ['nullable', 'date'],
            'tanggal_terima' => ['required', 'date'],
            'asal_surat' => ['required', 'string', 'max:255'],
            'perihal' => ['required', 'string', 'max:2000'],
            'isi_ringkas' => ['nullable', 'string', 'max:5000'],
            'sifat' => ['required', Rule::in(array_keys(DisposisiSurat::SIFAT))],
            'lampiran' => ['nullable', 'string', 'max:150'],
            'tanggal_kegiatan' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_kegiatan'],
            'waktu_mulai' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'waktu_selesai' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'tempat' => ['nullable', 'string', 'max:255'],
            'link_berkas' => ['nullable', 'url', 'starts_with:http://,https://', 'max:500'],
            'jenis' => ['nullable', Rule::in(array_keys(JadwalPegawaiController::JENIS))],
            'link_daring' => ['nullable', 'url', 'starts_with:http://,https://', 'max:500'],
        ]);

        $iku = $this->bacaIku($request, $surat, false);

        // Jam disimpan "HH:MM:SS" (sama dengan isi database) supaya perubahan terdeteksi dengan benar
        $jam = fn($v) => $v ? substr((string) $v, 0, 5) . ':00' : null;
        $berjadwal = !empty($data['tanggal_kegiatan']);

        $isi = [
            'nomor_surat' => $data['nomor_surat'],
            'tanggal_surat' => $data['tanggal_surat'] ?? null,
            'tanggal_terima' => $data['tanggal_terima'],
            'asal_surat' => $data['asal_surat'],
            'perihal' => $data['perihal'],
            'isi_ringkas' => $data['isi_ringkas'] ?? null,
            'sifat' => $data['sifat'],
            'lampiran' => $data['lampiran'] ?? null,
            'tanggal_kegiatan' => $data['tanggal_kegiatan'] ?? null,
            'tanggal_selesai' => $this->akhirRentang($data),
            'waktu_mulai' => $berjadwal ? $jam($data['waktu_mulai'] ?? null) : null,
            'waktu_selesai' => $berjadwal ? $jam($data['waktu_selesai'] ?? null) : null,
            'tempat' => $data['tempat'] ?? null,
            'jenis' => $data['jenis'] ?? 'surat_masuk',
            'link_daring' => $data['link_daring'] ?? null,
            'link_berkas' => $data['link_berkas'] ?? null,
        ];

        $berubah = DB::transaction(function () use ($surat, $isi) {
            $surat->fill($isi);
            $kunci = array_keys($surat->getDirty());
            $surat->save();

            return $kunci;
        });

        // IKU tidak memengaruhi event Google, jadi disimpan terpisah dari $isi
        $ikuBerubah = $this->simpanIku($surat, $iku, $request->user());

        if (!$berubah) {
            return redirect()->route('disposisi.show', $surat)
                ->with('success', $ikuBerubah ? 'Sip, IKU suratnya sudah disimpan.' : 'Nggak ada yang berubah, kok.');
        }

        // Hanya kalau ada yang tampil di event Google / relevan bagi penerima
        $memengaruhiEvent = array_values(array_intersect($berubah, [
            'nomor_surat',
            'asal_surat',
            'perihal',
            'isi_ringkas',
            'sifat',
            'tanggal_kegiatan',
            'tanggal_selesai',
            'waktu_mulai',
            'waktu_selesai',
            'tempat',
            'jenis',
            'link_daring',
            'link_berkas',
        ]));

        $pesan = 'Sip, perubahan suratnya sudah disimpan.';

        if ($memengaruhiEvent) {
            // Notifikasi lonceng: tidak bergantung pada Google Calendar aktif atau tidak
            NotifikasiDisposisi::suratBerubah($surat, $request->user(), $memengaruhiEvent);

            if (GoogleKalenderService::aktif()) {
                $g = GoogleKalenderService::perbaruiSurat($surat);

                $bagian = [];
                if ($g['unit']) {
                    $bagian[] = 'event unit ' . $g['unit'];
                }
                if ($g['disposisi']) {
                    $bagian[] = "{$g['disposisi']} event penerima diperbarui";
                }
                if ($bagian) {
                    $pesan .= ' Google Calendar: ' . implode(', ', $bagian) . '.';
                }
                if ($g['gagal']) {
                    $pesan .= " Tapi {$g['gagal']} event Google gagal diperbarui, coba simpan ulang, ya.";
                }
            }
        }

        return redirect()->route('disposisi.show', $surat)->with('success', $pesan);
    }

    // ================================================================ detail

    public function show(Request $request, DisposisiSurat $surat)
    {
        $user = $request->user();
        abort_unless($surat->bolehDilihat($user), 403, 'Kamu nggak terlibat di disposisi surat ini.');

        // Disposisi untuk saya yang belum dibaca -> tandai dibaca
        Disposisi::where('surat_id', $surat->id)
            ->where('kepada_user_id', $user->id)
            ->where('status', 'baru')
            ->update(['status' => 'dibaca', 'dibaca_at' => now(), 'updated_at' => now()]);

        $surat->load(['unit', 'pembuat', 'disposisi.dari.unit', 'disposisi.kepada.unit', 'feedback.user.unit']);
        $semua = $surat->disposisi;

        // Disposisi saya yang masih bisa ditindaklanjuti (bisa lebih dari satu)
        $milikSaya = $semua->filter(fn($d) => (int) $d->kepada_user_id === (int) $user->id && $d->status !== 'selesai')->values();

        $penerima = $milikSaya->isNotEmpty() && DisposisiSurat::bolehKelola($user) ? $this->daftarPenerima($user) : collect();

        return view('disposisi.show', [
            'surat' => $surat,
            'pohon' => $this->susunPohon($semua),
            'posisi' => $this->posisiSekarang($semua),
            'milikSaya' => $milikSaya,
            'penerima' => $penerima,
            // IKU: daftar pilihan (untuk form teruskan) dan tag yang terpasang di surat
            'ikuDaftar' => $penerima->isNotEmpty() ? SasaranKegiatan::pilihan(null, $surat->iku_id) : collect(),
            'ikuSurat' => $surat->iku_id ? Iku::with('sasaran')->find($surat->iku_id) : null,
            // Agenda lain tiap calon penerima di hari kegiatan surat ini (untuk peringatan bentrok)
            'beban' => $penerima->isNotEmpty() ? BebanAgenda::untukSurat($surat, $penerima->pluck('id')->all()) : [],
            'bolehHapus' => $this->bolehHapus($user, $surat),
            'bolehUbah' => $this->bolehUbah($user, $surat),
            'bolehTeruskan' => DisposisiSurat::bolehKelola($user),
        ]);
    }

    // ================================================================ aksi

    /** Teruskan disposisi saya ke user lain. */
    public function teruskan(Request $request, Disposisi $disposisi)
    {
        $user = $request->user();
        abort_unless((int) $disposisi->kepada_user_id === (int) $user->id, 403);

        if ($disposisi->status === 'selesai') {
            return back()->with('error', 'Disposisi ini sudah selesai, jadi nggak bisa diteruskan lagi.');
        }

        // Yang sudah diteruskan diubah lewat ubahTeruskan(), bukan dikirim ulang.
        if ($disposisi->status === 'diteruskan') {
            return back()->with('error', 'Disposisi ini sudah diteruskan. Pakai tombol Ubah disposisi aja, ya.');
        }

        $this->gabungInstruksi($request);

        $data = $request->validate(
            $this->aturanTujuan($user) + ['ikut' => ['nullable', 'boolean']],
            [
                'kepada.required' => 'Pilih minimal satu penerima.',
                'instruksi.required' => 'Pilih minimal satu instruksi, ya.',
            ]
        );

        // Buang penerima yang sudah punya disposisi di surat ini (pengaman server)
        $sudah = Disposisi::where('surat_id', $disposisi->surat_id)
            ->pluck('kepada_user_id')
            ->map(fn($i) => (int) $i)
            ->all();
        $data['kepada'] = array_values(array_diff(array_map('intval', $data['kepada']), $sudah));

        if (empty($data['kepada'])) {
            return back()->withInput()->with('error', 'Semua penerima yang kamu pilih sudah dapat disposisi surat ini, kok.');
        }

        $iku = $this->bacaIku($request, $disposisi->surat, true);

        $baru = DB::transaction(function () use ($request, $disposisi, $user, $data, $iku) {
            $this->simpanIku($disposisi->surat, $iku, $user);
            $baru = $this->kirim($disposisi->surat, $disposisi, $user, $data);
            $disposisi->update([
                'status' => 'diteruskan',
                'diteruskan_at' => now(),
                'dibaca_at' => $disposisi->dibaca_at ?? now(),
                'ikut' => $user->role === User::ROLE_ESELON2 && $request->boolean('ikut'),
            ]);
            $disposisi->surat->perbaruiStatus();

            return $baru;
        });

        $g = $this->sinkronGoogle($baru);

        return redirect()->route('disposisi.show', $disposisi->surat_id)
            ->with('success', 'Disposisi diteruskan ke ' . count($data['kepada']) . ' penerima.' . $g);
    }

    /**
     * Ubah disposisi yang sudah saya teruskan:
     * tambah atau tarik penerima, ganti instruksi/catatan/batas waktu, dan tanda "ikut".
     *
     * Penerima yang sudah meneruskan atau menyelesaikan tidak disentuh.
     */
    public function ubahTeruskan(Request $request, Disposisi $disposisi)
    {
        $user = $request->user();
        abort_unless((int) $disposisi->kepada_user_id === (int) $user->id, 403);

        if ($disposisi->status !== 'diteruskan') {
            return back()->with('error', 'Disposisi ini belum diteruskan. Pakai tombol Teruskan dulu, ya.');
        }

        $this->gabungInstruksi($request);

        // Penerima boleh kosong: mis. hanya mengubah tanda "ikut" atau menarik semua penerima.
        $data = $request->validate(
            array_merge($this->aturanTujuan($user), ['kepada' => ['nullable', 'array']]),
            ['instruksi.required' => 'Pilih minimal satu instruksi, ya.']
        );

        $minta = collect($data['kepada'] ?? [])->map(fn($i) => (int) $i)->unique()->values();
        $surat = $disposisi->surat;
        $ikut = $user->role === User::ROLE_ESELON2 && $request->boolean('ikut');

        $iku = $this->bacaIku($request, $surat, true);

        $baru = DB::transaction(function () use ($disposisi, $surat, $user, $data, $minta, $ikut, $iku) {
            $this->simpanIku($surat, $iku, $user);
            $bisaUbah = Disposisi::where('parent_id', $disposisi->id)
                ->whereIn('status', ['baru', 'dibaca'])
                ->get();

            foreach ($bisaUbah as $a) {
                if ($minta->contains((int) $a->kepada_user_id)) {
                    // Tetap: perbarui isinya
                    $a->forceFill([
                        'instruksi' => $data['instruksi'] ?? [],
                        'catatan' => $data['catatan'] ?? null,
                        'batas_waktu' => $data['batas_waktu'] ?? null,
                    ])->save();
                } else {
                    // Dilepas: kabari dulu (sebelum baris dihapus), lalu tarik kembali
                    NotifikasiDisposisi::dibatalkan($a, $surat, $user);
                    $a->delete();
                }
            }

            // Tambah penerima baru, yang belum punya disposisi di surat ini
            $sudah = Disposisi::where('surat_id', $surat->id)
                ->pluck('kepada_user_id')
                ->map(fn($i) => (int) $i);
            $tambah = $minta->diff($sudah)->values()->all();

            $baru = $tambah
                ? $this->kirim($surat, $disposisi, $user, array_merge($data, ['kepada' => $tambah]))
                : null;

            // Tanda ikut + status disposisi saya
            $masihAda = Disposisi::where('parent_id', $disposisi->id)->exists();
            $disposisi->forceFill([
                'ikut' => $ikut,
                'status' => $masihAda ? 'diteruskan' : 'dibaca',
                'diteruskan_at' => $masihAda ? $disposisi->diteruskan_at : null,
            ])->save();

            $surat->perbaruiStatus();

            return $baru;
        });

        $g = $baru ? $this->sinkronGoogle($baru) : '';

        return redirect()->route('disposisi.show', $disposisi->surat_id)
            ->with('success', 'Sip, disposisi sudah diperbarui.' . $g);
    }

    /**
     * Selesaikan disposisi saya dengan laporan tindak lanjut.
     * Lampiran: link Google Drive dan/atau berkas (PDF dibaca jadi teks).
     * Kalau disposisi ini dikirim ke beberapa orang sekaligus, satu orang yang menyelesaikan
     * dengan laporan membuat semua penerima sederajat yang masih terbuka ikut selesai.
     */
    public function selesai(Request $request, Disposisi $disposisi)
    {
        $user = $request->user();
        abort_unless((int) $disposisi->kepada_user_id === (int) $user->id, 403);

        if ($disposisi->status === 'selesai') {
            return back()->with('error', 'Disposisi ini sudah selesai, kok.');
        }

        $data = $request->validate([
            'laporan' => ['required', 'string'],
            'laporan_link' => ['nullable', 'url', 'max:500', function ($attr, $nilai, $gagal) {
                $host = strtolower((string) parse_url((string) $nilai, PHP_URL_HOST));
                $ok = $host === 'goo.gl' || $host === 'g.co' || $host === 'google.com' || str_ends_with($host, '.google.com');
                if ($nilai && !$ok) {
                    $gagal('Link harus berasal dari Google Drive (drive.google.com / docs.google.com).');
                }
            }],
            'file' => self::FILE_RULE,
        ], [
            'laporan_link.url' => 'Link lampiran tidak valid. Awali dengan https://',
        ]);

        $adaKolomBaru = Schema::hasColumn('disposisi', 'laporan_link');
        $rekan = collect();

        DB::transaction(function () use ($request, $disposisi, $data, $user, $adaKolomBaru, &$rekan) {
            $isi = [
                'status' => 'selesai',
                'selesai_at' => now(),
                'dibaca_at' => $disposisi->dibaca_at ?? now(),
                'laporan' => $data['laporan'],
            ];
            if ($adaKolomBaru && !empty($data['laporan_link'])) {
                $isi['laporan_link'] = $data['laporan_link'];
            }
            if ($request->hasFile('file')) {
                $f = $request->file('file');
                $isi['laporan_file_path'] = $f->store("disposisi/{$disposisi->surat_id}/laporan", 'local');
                $isi['laporan_file_name'] = $f->getClientOriginalName();

                // PDF dibaca jadi teks (PDF hasil scan tanpa teks dilewati, tanpa OCR)
                if ($adaKolomBaru && strtolower($f->getClientOriginalExtension()) === 'pdf') {
                    $isi['laporan_file_teks'] = PdfTeks::dari(Storage::disk('local')->path($isi['laporan_file_path']));
                }
            }
            $disposisi->update($isi);

            // Penerima lain dari pengirim yang sama di surat ini ikut selesai
            $rekan = Disposisi::where('surat_id', $disposisi->surat_id)
                ->where('dari_user_id', $disposisi->dari_user_id)
                ->where('parent_id', $disposisi->parent_id)
                ->where('id', '!=', $disposisi->id)
                ->whereIn('status', Disposisi::TERBUKA)
                ->get();

            foreach ($rekan as $r) {
                $ikut = [
                    'status' => 'selesai',
                    'selesai_at' => $disposisi->selesai_at,
                    'dibaca_at' => $r->dibaca_at ?? now(),
                    'laporan' => $data['laporan'],
                ];
                if ($adaKolomBaru) {
                    $ikut['selesai_oleh_id'] = $user->id;
                    $ikut['laporan_link'] = $isi['laporan_link'] ?? null;
                    $ikut['laporan_file_teks'] = $isi['laporan_file_teks'] ?? null;
                }
                if (isset($isi['laporan_file_path'])) {
                    $ikut['laporan_file_path'] = $isi['laporan_file_path'];
                    $ikut['laporan_file_name'] = $isi['laporan_file_name'];
                }
                $r->update($ikut);
            }

            $disposisi->surat->perbaruiStatus();
        });

        $disposisi = $disposisi->fresh();

        // Notifikasi lonceng ke pengirim disposisi dan pembuat surat, setelah transaksi selesai
        NotifikasiDisposisi::selesai($disposisi, $user);

        // Event di Google Calendar diberi tanda selesai, pengingat dimatikan
        GoogleKalenderService::sinkron($disposisi);
        foreach ($rekan as $r) {
            GoogleKalenderService::sinkron($r->fresh());
        }

        $pesan = 'Beres! Disposisi sudah ditandai selesai.';
        if ($rekan->isNotEmpty()) {
            $pesan .= ' ' . $rekan->count() . ' penerima lain di disposisi yang sama ikut selesai.';
        }

        return $this->kembali($request, $disposisi->surat_id, $pesan);
    }

    /**
     * Baca lampiran (PDF/foto) dengan AI dan kembalikan teks untuk diisikan ke kolom laporan.
     * Hanya mengembalikan teks; berkas tidak disimpan di sini (tersimpan nanti saat disposisi diselesaikan).
     * Tanpa API key AI, PDF yang berteks tetap dibaca lewat ekstraksi biasa.
     */
    public function bacaLampiran(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png']]);

        $f = $request->file('file');
        $mime = (string) $f->getMimeType();
        $teks = null;
        $galat = null;

        // 1) PDF berteks dibaca langsung tanpa AI (gratis, cepat, tidak memakai token)
        if ($mime === 'application/pdf') {
            $mentah = trim((string) PdfTeks::dari($f->getRealPath()));
            if (mb_strlen($mentah) >= 80) {
                $teks = $mentah;
            }
        }

        // 2) Hanya kalau tidak ada teksnya (PDF hasil scan) atau berupa gambar: baru pakai AI
        if ($teks === null) {
            try {
                $teks = RingkasAi::dariBerkas($f->getRealPath(), $mime);
            } catch (\RuntimeException $e) {
                $galat = $e->getMessage();
            }
        }

        if ($teks === null) {
            return response()->json(['galat' => $galat ?: 'Isi lampiran tidak terbaca. Silakan ketik laporannya.'], 422);
        }

        return response()->json(['teks' => trim($teks)]);
    }

    /** Tarik kembali disposisi yang saya kirim, selama belum diteruskan atau diselesaikan penerima. */
    public function batalkan(Request $request, Disposisi $disposisi)
    {
        $user = $request->user();
        abort_unless((int) $disposisi->dari_user_id === (int) $user->id, 403);

        if (!in_array($disposisi->status, ['baru', 'dibaca'], true)) {
            return back()->with('error', 'Penerimanya sudah meneruskan atau menyelesaikan, jadi disposisi ini nggak bisa dibatalkan lagi.');
        }

        $nama = $disposisi->kepada?->name ?? 'penerima';
        $surat = $disposisi->surat;
        $induk = $disposisi->parent_id ? Disposisi::find($disposisi->parent_id) : null;

        DB::transaction(function () use ($disposisi, $induk, $surat, $user) {
            // Kabari penerima dulu, sebelum barisnya dihapus
            NotifikasiDisposisi::dibatalkan($disposisi, $surat, $user);

            $disposisi->delete();

            // Semua anak sudah ditarik: disposisi pengirim kembali terbuka
            if ($induk && !Disposisi::where('parent_id', $induk->id)->exists()) {
                $induk->update(['status' => 'dibaca', 'diteruskan_at' => null, 'ikut' => false]);
            }

            $surat->perbaruiStatus();
        });

        return back()->with('success', "Disposisi ke {$nama} dibatalkan.");
    }

    /**
     * Feedback / tanggapan disposisi. Boleh oleh siapa pun yang terlibat di surat itu.
     * Feedback tidak menyelesaikan disposisi; menyelesaikan hanya lewat form laporan di detail.
     */
    public function feedback(Request $request, DisposisiSurat $surat)
    {
        $user = $request->user();
        abort_unless($surat->bolehDilihat($user), 403);

        $data = $request->validate([
            'isi' => ['required', 'string', 'max:2000'],
        ]);

        // Cegah feedback ganda: tap/klik berulang saat server masih memproses mengirim
        // permintaan yang sama beberapa kali. Isi identik dari orang yang sama di surat yang
        // sama dalam 15 detik dianggap satu kali kirim.
        $kunciGanda = 'disposisi-feedback:' . $user->id . ':' . $surat->id . ':' . md5(trim($data['isi']));
        if (!\Illuminate\Support\Facades\Cache::add($kunciGanda, 1, 15)) {
            return $this->kembali($request, $surat->id, 'Feedback sudah terkirim.');
        }

        // Disposisi milik saya di surat ini (yang masih terbuka diutamakan)
        $milik = Disposisi::where('surat_id', $surat->id)
            ->where('kepada_user_id', $user->id)
            ->orderByRaw("CASE WHEN status = 'selesai' THEN 1 ELSE 0 END")
            ->latest('id')
            ->first();

        $feedback = null;

        DB::transaction(function () use ($surat, $user, $data, $milik, &$feedback) {
            $feedback = DisposisiFeedback::create([
                'surat_id' => $surat->id,
                'disposisi_id' => $milik?->id,
                'user_id' => $user->id,
                'isi' => $data['isi'],
            ]);

            if ($milik && $milik->status === 'baru') {
                $milik->update(['status' => 'dibaca', 'dibaca_at' => now()]);
            }
        });

        // Notifikasi lonceng, dikirim setelah transaksi selesai
        NotifikasiDisposisi::feedback($surat, $feedback, $user, false);

        return $this->kembali($request, $surat->id, 'Feedback terkirim.');
    }

    /** Hapus surat beserta alurnya (pencatat / admin, selama belum ditindaklanjuti). */
    public function destroy(Request $request, DisposisiSurat $surat)
    {
        abort_unless(
            $this->bolehHapus($request->user(), $surat),
            403,
            'Surat tidak bisa dihapus karena disposisinya sudah dibaca atau ditindaklanjuti.'
        );

        // Hapus semua event Google dulu (penerima dapat email pembatalan dari Google).
        // Yang gagal dicatat lengkap dengan id event-nya supaya bisa dihapus manual.
        $gagal = [];
        foreach ($surat->disposisi()->whereNotNull('google_event_id')->get() as $d) {
            if (!GoogleKalenderService::hapus($d)) {
                $gagal[] = $d->google_event_id;
            }
        }
        if (!GoogleKalenderService::hapusUnit($surat)) {
            $gagal[] = $surat->google_event_id_unit;
        }
        // Sudah ditangani di atas: kosongkan di memori supaya hook deleting tidak memanggil Google lagi
        $surat->google_event_id_unit = null;

        if ($gagal) {
            \Illuminate\Support\Facades\Log::warning(
                "Surat #{$surat->id} dihapus tapi event Google belum terhapus, hapus manual di kalender akun pusat: " . implode(', ', $gagal)
            );
        }

        $folder = "disposisi/{$surat->id}";
        $surat->delete();
        Storage::disk('local')->deleteDirectory($folder);

        $pesan = 'Suratnya sudah dihapus.';
        if ($gagal) {
            $pesan .= ' Tapi ' . count($gagal) . ' event Google Calendar belum kehapus, jadi penerimanya mungkin belum dapat email pembatalan.';
        }

        return redirect()->route('disposisi.index')->with('success', $pesan);
    }

    // ================================================================ berkas & PDF

    public function berkas(Request $request, DisposisiSurat $surat)
    {
        abort_unless($surat->bolehDilihat($request->user()), 403);
        abort_unless($surat->file_path && Storage::disk('local')->exists($surat->file_path), 404, 'Berkas tidak ditemukan.');

        return Storage::disk('local')->response($surat->file_path, $surat->file_name);
    }

    public function berkasLaporan(Request $request, Disposisi $disposisi)
    {
        abort_unless($disposisi->surat->bolehDilihat($request->user()), 403);
        abort_unless(
            $disposisi->laporan_file_path && Storage::disk('local')->exists($disposisi->laporan_file_path),
            404,
            'Berkas tidak ditemukan.'
        );

        return Storage::disk('local')->response($disposisi->laporan_file_path, $disposisi->laporan_file_name);
    }

    /** Lembar disposisi (PDF). */
    public function lembar(Request $request, DisposisiSurat $surat)
    {
        abort_unless($surat->bolehDilihat($request->user()), 403);

        $surat->load(['unit', 'pembuat', 'disposisi.dari.unit', 'disposisi.kepada.unit']);

        $pdf = Pdf::loadView('pdf.lembar-disposisi', [
            'surat' => $surat,
            'baris' => $this->ratakanPohon($this->susunPohon($surat->disposisi)),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('Lembar-Disposisi-' . str_replace(['/', '\\'], '-', $surat->nomor_surat) . '.pdf');
    }

    // ================================================================ helper

    /** Surat dari TU yang menunggu disposisi saya (Eselon II): belum diteruskan / diselesaikan. */
    private function dataPerlu(User $user): array
    {
        $perlu = Disposisi::query()
            ->with(['surat.unit', 'dari.unit'])
            ->where('kepada_user_id', $user->id)
            ->whereNull('parent_id')
            ->whereIn('status', ['baru', 'dibaca'])
            ->whereHas('surat', fn($s) => $s->where('status', 'proses'))
            ->oldest('created_at')   // yang paling lama menunggu di atas
            ->get();

        return ['perlu' => $perlu];
    }

    private function bolehCatat(User $user): bool
    {
        return DisposisiSurat::bolehKelola($user);
    }

    /** Kirim event ke Google Calendar penerima. Return keterangan singkat untuk pesan sukses. */
    private function sinkronGoogle(array $daftar): string
    {
        if (!GoogleKalenderService::aktif() || !$daftar) {
            return '';
        }

        $n = 0;
        foreach ($daftar as $d) {
            $n += GoogleKalenderService::sinkron($d) ? 1 : 0;
        }

        return $n ? " {$n} penerima mendapat notifikasi di Google Calendar." : '';
    }

    /** Setelah aksi dari popup (tab Kalender), kembali ke kalender; selain itu ke detail surat. */
    private function kembali(Request $request, int $suratId, string $pesan)
    {
        if (in_array($request->input('_dari'), ['daftar', 'jadwal'], true)) {
            return redirect()->route('disposisi.index', ['tampil' => $request->input('_dari')])->with('success', $pesan);
        }
        if ($request->input('_dari') === 'kalender') {
            return redirect()->route('disposisi.index', array_filter([
                'tampil' => 'kalender',
                'tanggal' => $request->input('_tanggal'),
            ]))->with('success', $pesan);
        }

        return redirect()->route('disposisi.show', $suratId)->with('success', $pesan);
    }

    /** Ubah surat: admin, pencatat, atau TU Unit di unit yang sama. Boleh kapan saja (jadwal bisa berubah setelah dibaca). */
    private function bolehUbah(User $user, DisposisiSurat $surat): bool
    {
        if (!$this->bolehCatat($user)) {
            return false;
        }

        return $user->isAdmin()
            || (int) $surat->dibuat_oleh === (int) $user->id
            || ($user->role === User::ROLE_TU_UNIT && $user->unit_id && (int) $user->unit_id === (int) $surat->unit_id);
    }

    private function bolehHapus(User $user, DisposisiSurat $surat): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return (int) $surat->dibuat_oleh === (int) $user->id
            && !$surat->disposisi()->where('status', '!=', 'baru')->exists();
    }

    /**
     * Baca dan validasi pilihan IKU dari form.
     * - '' (kosong)  : tidak mengubah apa-apa. Wajib diisi hanya bila $wajibJikaBelum, surat belum bertag,
     *                  dan master IKU tahun ini memang sudah ada (supaya disposisi tidak buntu).
     * - 'non'        : Non-IKU
     * - angka        : id IKU
     */
    private function bacaIku(Request $request, ?DisposisiSurat $surat, bool $wajibJikaBelum): array
    {
        $v = trim((string) $request->input('iku', ''));
        $sudah = $surat && ($surat->iku_id || $surat->non_iku);

        if ($v === '') {
            if ($wajibJikaBelum && !$sudah && SasaranKegiatan::pilihan()->isNotEmpty()) {
                throw ValidationException::withMessages(['iku' => 'Pilih IKU buat kegiatan ini dulu, atau Non-IKU kalau di luar IKU.']);
            }

            return ['ada' => false];
        }

        if ($v === 'non') {
            return ['ada' => true, 'iku_id' => null, 'non_iku' => true];
        }

        $iku = ctype_digit($v) ? Iku::find((int) $v) : null;
        // IKU nonaktif hanya boleh bila itu memang yang sudah terpasang di surat ini
        if (!$iku || (!$iku->aktif && (int) ($surat?->iku_id) !== $iku->id)) {
            throw ValidationException::withMessages(['iku' => 'IKU yang dipilih nggak valid. Coba pilih ulang, ya.']);
        }

        return ['ada' => true, 'iku_id' => $iku->id, 'non_iku' => false];
    }

    /** Pasang tag IKU ke surat. Mengembalikan true kalau ada perubahan. */
    private function simpanIku(DisposisiSurat $surat, array $iku, User $user): bool
    {
        if (!$iku['ada']) {
            return false;
        }
        $sama = (int) $surat->iku_id === (int) ($iku['iku_id'] ?? 0) && (bool) $surat->non_iku === $iku['non_iku'];
        if ($sama) {
            return false;
        }

        $surat->forceFill([
            'iku_id' => $iku['iku_id'],
            'non_iku' => $iku['non_iku'],
            'iku_oleh' => $user->id,
            'iku_at' => now(),
        ])->save();

        return true;
    }

    /**
     * Gabungkan instruksi yang dicentang dengan instruksi ketikan manual (field instruksi_lain,
     * dipisah titik koma). Hasilnya satu array "instruksi": kunci bawaan atau teks bebas.
     * Teks bebas disimpan apa adanya di kolom JSON dan ditampilkan sebagai label.
     */
    private function gabungInstruksi(Request $request): void
    {
        $centang = array_values(array_filter((array) $request->input('instruksi', []), 'is_string'));
        $lain = collect(preg_split('/;|\R/u', (string) $request->input('instruksi_lain', '')))
            ->map(fn($t) => trim(strip_tags($t)))
            ->filter(fn($t) => $t !== '')
            ->map(fn($t) => mb_substr($t, 0, 100))
            ->unique()
            ->take(5)
            ->all();

        $request->merge(['instruksi' => array_values(array_unique(array_merge($centang, $lain)))]);
    }

    /** Validasi saat MENERUSKAN disposisi: tujuan bebas + instruksi wajib. */
    private function aturanTujuan(User $user): array
    {
        return [
            'kepada' => ['required', 'array', 'min:1', 'max:30'],
            'kepada.*' => [
                'integer',
                'distinct',
                // Penerima harus satu unit (pengaman server, sama dengan daftar pilihan)
                $user->isAdmin() ? Rule::exists('users', 'id') : Rule::exists('users', 'id')->where('unit_id', $user->unit_id),
                Rule::notIn([$user->id]),
            ],
            'instruksi' => ['required', 'array', 'min:1'],
            'instruksi.*' => ['string', 'max:100'],   // pilihan bawaan atau ketikan manual
            'catatan' => ['nullable', 'string', 'max:2000'],
            'batas_waktu' => ['nullable', 'date'],
        ];
    }

    /** Validasi saat TU MENCATAT surat: tujuan hanya Eselon II, tanpa instruksi. */
    private function aturanCatat(User $user): array
    {
        return [
            'kepada' => ['required', 'array', 'min:1', 'max:5'],
            'kepada.*' => [
                'integer',
                'distinct',
                Rule::exists('users', 'id')->where('role', User::ROLE_ESELON2),
                Rule::notIn([$user->id]),
            ],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'batas_waktu' => ['nullable', 'date'],
        ];
    }

    /**
     * Buat satu disposisi untuk tiap penerima.
     * Instruksi boleh kosong (disposisi pertama dari TU ke Eselon II).
     *
     * @return Disposisi[]
     */
    private function kirim(DisposisiSurat $surat, ?Disposisi $induk, User $dari, array $data): array
    {
        $baru = [];
        foreach (array_unique($data['kepada']) as $kepada) {
            $d = Disposisi::create([
                'surat_id' => $surat->id,
                'parent_id' => $induk?->id,
                'dari_user_id' => $dari->id,
                'kepada_user_id' => (int) $kepada,
                'instruksi' => array_values($data['instruksi'] ?? []),
                'catatan' => $data['catatan'] ?? null,
                'batas_waktu' => $data['batas_waktu'] ?? null,
                'status' => 'baru',
            ]);

            // Notifikasi lonceng untuk penerima
            $d->setRelation('surat', $surat);
            $d->kepada?->notify(new DisposisiBaru($d));

            $baru[] = $d;
        }

        if ($surat->status === 'selesai') {
            $surat->update(['status' => 'proses', 'selesai_at' => null]);
        }

        return $baru;
    }

    /** Daftar Eselon II untuk tujuan surat; yang satu unit dengan pencatat ditaruh paling atas. */
    private function daftarEs2(User $user): Collection
    {
        return User::query()
            ->with('unit')
            ->where('role', User::ROLE_ESELON2)
            ->whereKeyNot($user->id)
            ->orderByRaw('CASE WHEN unit_id = ? THEN 0 ELSE 1 END', [$user->unit_id])
            ->orderBy('name')
            ->get(['id', 'name', 'unit_id'])
            ->map(fn($u) => [
                'id' => $u->id,
                'nama' => $u->name,
                'unit' => $u->unit?->nama ?? $u->unit?->kode ?? 'Tanpa unit',
                'satu_unit' => $u->unit_id === $user->unit_id,
            ]);
    }

    /**
     * Penerima yang bisa dipilih saat meneruskan: pegawai satu unit dengan yang meneruskan
     * (mis. Eselon II Biro MKDI hanya melihat pegawai Biro MKDI). Admin tetap melihat semua.
     */
    private function daftarPenerima(User $user): Collection
    {
        return User::query()
            ->with('unit')
            ->whereKeyNot($user->id)
            ->when(!$user->isAdmin(), fn($q) => $q->where('unit_id', $user->unit_id))
            ->orderBy('name')
            ->get()
            ->map(function ($u) {
                $status = strtoupper(trim((string) $u->status_kepegawaian));
                return [
                    'id' => $u->id,
                    'nama' => $u->name,
                    'role' => User::ROLE_LABELS[$u->role] ?? $u->role,
                    'unit' => $u->unit?->nama ?? $u->unit?->kode ?? 'Tanpa unit',
                    'status' => in_array($status, ['PNS', 'CPNS'], true) ? 'pns' : 'non_pns',
                    'user' => $u,
                ];
            })
            ->sortBy([['unit', 'asc'], ['nama', 'asc']])
            ->values();
    }

    /**
     * Pohon disposisi: [['d' => Disposisi, 'anak' => [...]], ...]
     */
    private function susunPohon(Collection $semua): array
    {
        $byParent = $semua->groupBy(fn($d) => $d->parent_id ?? 0);
        $bangun = function ($parentId) use (&$bangun, $byParent) {
            return ($byParent[$parentId] ?? collect())
                ->map(fn($d) => ['d' => $d, 'anak' => $bangun($d->id)])
                ->values()->all();
        };

        return $bangun(0);
    }

    /** Pohon -> daftar datar dengan level (untuk PDF). */
    private function ratakanPohon(array $pohon, int $level = 0): array
    {
        $hasil = [];
        foreach ($pohon as $n) {
            $hasil[] = ['d' => $n['d'], 'level' => $level];
            array_push($hasil, ...$this->ratakanPohon($n['anak'], $level + 1));
        }

        return $hasil;
    }

    /** Posisi surat sekarang = penerima yang disposisinya masih terbuka (belum diteruskan / selesai). */
    private function posisiSekarang(Collection $semua): Collection
    {
        return $semua->filter(fn($d) => in_array($d->status, Disposisi::TERBUKA, true))->values();
    }

    /** Tanggal akhir rentang kegiatan; null kalau tanpa tanggal mulai atau sama dengan tanggal mulai (satu hari). */
    private function akhirRentang(array $data): ?string
    {
        $mulai = $data['tanggal_kegiatan'] ?? null;
        $akhir = $data['tanggal_selesai'] ?? null;

        return ($mulai && $akhir && $akhir !== $mulai) ? $akhir : null;
    }
}
