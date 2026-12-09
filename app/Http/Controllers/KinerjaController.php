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

/** Halaman Kinerja: IKU dan Anggaran (kegiatan per IKU berupa folder), Ringkasan Rapat. */
class KinerjaController extends Controller
{
    private const TAB = ['iku', 'rapat', 'perdin'];

    public function index(Request $request)
    {
        $tahun = (int) $request->query('tahun', \App\Support\TahunAnggaran::aktif());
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
        $anggaranUnit = null;
        $serapanBulan = null;
        $perLuar = [];
        $kegPerIku = collect();
        $ringkasan = collect();
        $suratMap = collect();

        if ($tab === 'iku') {
            $idIku = $sasaran->flatMap(fn($s) => $s->iku)->pluck('id')->all();
            $data = IkuSerapanService::untukTahun($tahun);

            // Memo di luar IKU (Non-IKU / belum bertag) untuk folder sendiri; akun unit hanya melihat milik unitnya
            $perLuar = [];
            foreach (['non', 'belum'] as $kLuar) {
                $p = $data['per'][$kLuar] ?? null;
                if ($p && $batasiUnit) {
                    $b = collect($p['baris'])->filter(fn($x) => $unitId && (int) ($x['unit_id'] ?? 0) === (int) $unitId)->values();
                    $p = [
                        'jumlah' => $b->count(),
                        'realisasi' => (int) $b->where('status', 'sp2d')->sum('nominal'),
                        'proses' => (int) $b->where('status', '!=', 'sp2d')->sum('nominal'),
                        'baris' => $b,
                    ];
                }
                $perLuar[$kLuar] = $p ?: ['jumlah' => 0, 'realisasi' => 0, 'proses' => 0, 'baris' => collect()];
            }

            if ($batasiUnit) {
                $per = collect($data['per'])->only($idIku);
                $data['per'] = $per->all();
                $data['total_realisasi'] = (int) $per->sum('realisasi');
                $data['total_proses'] = (int) $per->sum('proses');
            }

            // Serapan per bulan (sudah mengikuti filter unit di atas).
            $serapanBulan = IkuSerapanService::perBulan($data['per']);

            $up = DB::table('anggaran_uploads')->where('is_active', 1)->orderByDesc('id')->first();
            $uploadSesuaiTahun = $up && $up->per_tanggal && Carbon::parse($up->per_tanggal)->year === $tahun;

            if (!$batasiUnit && $uploadSesuaiTahun) {
                $sakti = [
                    'realisasi' => (int) $up->total_realisasi,
                    'per_tanggal' => Carbon::parse($up->per_tanggal),
                ];
            }

            // Anggaran per unit: tiap item anggaran dipetakan ke SATU unit saja,
            // yaitu baris pemetaan yang paling spesifik (sub > komp > keg).
            // Kolom keg/komp/sub di pemetaan yang kosong berarti "berlaku untuk semua".
            // Item yang belum punya pemetaan dikumpulkan di "Belum terpetakan".
            if ($uploadSesuaiTahun) {
                $cKeg = "(p.keg_kode IS NULL OR p.keg_kode = '' OR p.keg_kode = i.keg_kode)";
                $cKomp = "(p.komp_kode IS NULL OR p.komp_kode = '' OR p.komp_kode = i.komp_kode)";
                $cSub = "(p.sub_kode IS NULL OR p.sub_kode = '' OR p.sub_kode = i.sub_kode)";
                $sKeg = "(p.keg_kode IS NOT NULL AND p.keg_kode <> '')";
                $sKomp = "(p.komp_kode IS NOT NULL AND p.komp_kode <> '')";
                $sSub = "(p.sub_kode IS NOT NULL AND p.sub_kode <> '')";

                // Ambil kolom pemetaan (unit / induk) dari baris pemetaan yang paling spesifik untuk item itu.
                $dariPemetaan = fn(string $kolom) => "(
                        SELECT p.$kolom FROM anggaran_pemetaan p
                        WHERE p.ro_kode = i.ro_kode AND $cKeg AND $cKomp AND $cSub
                        ORDER BY $sSub DESC, $sKomp DESC, $sKeg DESC, p.id
                        LIMIT 1
                    )";

                $unitPerItem = DB::table('anggaran_items as i')
                    ->where('i.anggaran_upload_id', $up->id)
                    ->selectRaw("i.pagu, i.realisasi, {$dariPemetaan('unit')} AS unit, {$dariPemetaan('induk')} AS induk");

                // Pemetaan memakai KODE unit ("Biro MKDI", "Asdep 1 D1", "Sesdep D2"), bukan nama panjangnya.
                // Akun Deputi melihat semua unit di bawah deputinya (kolom induk: D1..D4).
                $kodeUnit = $batasiUnit ? ($user->unit->kode ?? null) : null;
                $jenisUnit = $batasiUnit ? ($user->unit->jenis ?? null) : null;
                $indukDeputi = ($jenisUnit === 'deputi' && $kodeUnit && preg_match('/(\d+)/', $kodeUnit, $m))
                    ? 'D' . $m[1]
                    : null;

                $anggaranUnit = DB::query()->fromSub($unitPerItem, 'x')
                    ->when($batasiUnit, function ($q) use ($kodeUnit, $indukDeputi) {
                        if ($indukDeputi) {
                            return $q->where('x.induk', $indukDeputi);
                        }
                        return $kodeUnit
                            ? $q->whereRaw('LOWER(x.unit) = ?', [mb_strtolower($kodeUnit)])
                            : $q->whereRaw('1 = 0');
                    })
                    ->groupBy('x.unit')
                    ->orderByRaw('x.unit IS NULL, x.unit')
                    ->selectRaw('x.unit as unit, SUM(x.pagu) as pagu, SUM(x.realisasi) as realisasi')
                    ->get()
                    ->map(fn($r) => [
                        'unit' => $r->unit ?? 'Belum terpetakan',
                        'pagu' => (int) $r->pagu,
                        'realisasi' => (int) $r->realisasi,
                    ])
                    ->all();
            }
        } elseif ($tab === 'perdin') {
            $rekapPerdin = $this->rekapPerdin($tahun, $batasiUnit, $unitId, $this->periodePerdin($request, $tahun));
            // Filter periode tanpa muat ulang halaman: kirim isi tab saja
            if ($request->header('X-Perdin-Isi')) {
                return view('kinerja._perdin-isi', ['tahun' => $tahun, 'rekapPerdin' => $rekapPerdin]);
            }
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

        // Kegiatan (surat disposisi) tahun ini, dikelompokkan per IKU: dipakai folder di tab IKU dan
        // pemilih kegiatan di tab Ringkasan Rapat. Kunci: id IKU, 'non' (Non-IKU) atau 'belum' (belum bertag).
        $kegPerIku = DisposisiSurat::query()
            ->with(['disposisi' => fn($q) => $q->with(['kepada', 'selesaiOleh'])])
            ->whereRaw('YEAR(COALESCE(tanggal_kegiatan, tanggal_terima)) = ?', [$tahun])
            ->when($batasiUnit, fn($q) => $unitId ? $q->where('unit_id', $unitId) : $q->whereRaw('1 = 0'))
            ->orderByRaw('COALESCE(tanggal_kegiatan, tanggal_terima) DESC')
            ->get()
            ->groupBy(fn($sr) => $sr->iku_id ? (string) $sr->iku_id : ($sr->non_iku ? 'non' : 'belum'));

        // Anggaran tiap kegiatan: memo (agenda / memo mandiri) yang terhubung ke surat lewat surat_id
        $anggaranSurat = IkuSerapanService::perSurat($kegPerIku->flatten(1)->pluck('id')->all());

        return view('kinerja.index', compact(
            'tahun',
            'tab',
            'tahunList',
            'sasaran',
            'data',
            'sakti',
            'anggaranUnit',
            'serapanBulan',
            'kegPerIku',
            'perLuar',
            'anggaranSurat',
            'ringkasan',
            'suratMap',
            'batasiUnit'
        ) + ['rekapPerdin' => $rekapPerdin ?? null]);
    }

    /**
     * Rekap perjalanan dinas per pegawai untuk satu tahun (tahun agenda = tahun tanggal mulai).
    /**
     * Periode filter tab Rekap Perdin: ?bulan=1..12 atau ?dari=Y-m-d&sampai=Y-m-d (dibatasi ke tahun terpilih).
     * dari/sampai null = sepanjang tahun.
     */
    private function periodePerdin(Request $request, int $tahun): array
    {
        $awalTahun = Carbon::create($tahun, 1, 1)->startOfDay();
        $akhirTahun = Carbon::create($tahun, 12, 31)->endOfDay();
        $bulan = (int) $request->query('bulan');
        $tgl = function ($v) {
            try {
                return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? Carbon::parse($v) : null;
            } catch (\Throwable) {
                return null;
            }
        };
        $dari = $tgl($request->query('dari'));
        $sampai = $tgl($request->query('sampai'));
        $kosong = ['dari' => null, 'sampai' => null, 'label' => 'Tahun ' . $tahun, 'bulan' => 0, 'dariStr' => '', 'sampaiStr' => ''];

        if ($bulan >= 1 && $bulan <= 12 && !$dari && !$sampai) {
            $dari = Carbon::create($tahun, $bulan, 1)->startOfDay();
            return ['dari' => $dari, 'sampai' => $dari->copy()->endOfMonth(), 'label' => $dari->translatedFormat('F Y'), 'bulan' => $bulan] + $kosong;
        }
        if (!$dari && !$sampai) {
            return $kosong;
        }

        $dari = ($dari ?: $awalTahun)->copy()->startOfDay();
        $sampai = ($sampai ?: $akhirTahun)->copy()->endOfDay();
        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai->copy()->startOfDay(), $dari->copy()->endOfDay()];
        }
        $dari = $dari->max($awalTahun);
        $sampai = $sampai->min($akhirTahun);
        if ($dari->gt($sampai)) { // rentang di luar tahun terpilih
            return $kosong;
        }

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'label' => $dari->translatedFormat('j M Y') . ' – ' . $sampai->translatedFormat('j M Y'),
            'bulan' => 0,
            'dariStr' => $request->query('dari') ? $dari->toDateString() : '',
            'sampaiStr' => $request->query('sampai') ? $sampai->toDateString() : '',
        ];
    }

    /**
     * Rekap perjalanan dinas per pegawai (tahun / periode mengikuti tanggal mulai).
     * Biaya = komponen biaya peserta di agenda itu (sama dengan rincian biaya / memo).
     */
    private function rekapPerdin(int $tahun, bool $batasiUnit, ?int $unitId, array $periode = []): array
    {
        $pDari = $periode['dari'] ?? null;
        $pSampai = $periode['sampai'] ?? null;

        $agendas = \App\Models\Agenda::query()
            ->withoutGlobalScope('unit')
            ->with(['pegawai', 'indukJakarta'])
            ->where('is_legacy', false)
            ->whereYear('tanggal_mulai', $tahun)
            ->when($batasiUnit, fn($q) => $unitId ? $q->where('unit_id', $unitId) : $q->whereRaw('1 = 0'))
            ->orderBy('tanggal_mulai')
            ->get();

        $baris = collect();
        foreach ($agendas as $a) {
            // Agenda nyusul perdin Jakarta tidak punya nomor memo sendiri: nomor & status memo ikut agenda induknya.
            $memo = $a->induk_jakarta_id && $a->indukJakarta ? $a->indukJakarta : $a;
            foreach ($a->pegawai as $p) {
                $mulai = $p->pivot->tanggal_mulai ? Carbon::parse($p->pivot->tanggal_mulai) : $a->tanggal_mulai;
                $selesai = $p->pivot->tanggal_selesai ? Carbon::parse($p->pivot->tanggal_selesai) : $a->tanggal_selesai;
                if ($pDari && (!$mulai || $mulai->lt($pDari) || $mulai->gt($pSampai))) {
                    continue;
                }
                $pns = ($p->status_kepegawaian ?? 'PNS') === 'PNS';
                $baris->push([
                    'pegawai_id' => $p->id,
                    'agenda_id' => $a->id,
                    'uraian' => $a->uraian_kegiatan,
                    'tujuan' => trim(($a->kota_tujuan ? $a->kota_tujuan . ', ' : '') . $a->tujuan, ', '),
                    'mulai' => $mulai,
                    'selesai' => $selesai,
                    'hari' => $mulai && $selesai ? $mulai->diffInDays($selesai) + 1 : 0,
                    'biaya' => (int) round($a->biayaPeserta($p)),
                    'status' => ($pns ? $memo->status_pns : $memo->status_non_pns) ?: 'outstanding',
                    'nomor_memo' => $pns ? $memo->nomor_memo_pns : $memo->nomor_memo_non_pns,
                    'gabungan' => (bool) $a->induk_jakarta_id,
                    'bulan' => $mulai ? (int) $mulai->month : null,
                ]);
            }
        }

        $pegawai = \App\Models\Pegawai::query()->whereIn('id', $baris->pluck('pegawai_id')->unique())->get()->keyBy('id');

        // Akun tiap pegawai (untuk foto profil): akun yang dihubungkan di User Manajemen (users.pegawai_id);
        // kalau belum dihubungkan, akun yang namanya sama persis (aturan yang sama dengan User::jabatanTampil()).
        $namaKePegawai = [];
        foreach ($pegawai as $p) {
            foreach ([$p->nama, $p->nama_gelar] as $n) {
                if (filled($n)) {
                    $namaKePegawai[mb_strtolower(trim($n))] ??= $p->id;
                }
            }
        }
        $akun = \App\Models\User::query()->get()->keyBy('id');
        $userKePegawai = $akun->mapWithKeys(function ($u) use ($pegawai, $namaKePegawai) {
            $pid = $u->pegawai_id ?: ($namaKePegawai[mb_strtolower(trim((string) $u->name))] ?? null);
            return $pid && $pegawai->has($pid) ? [$u->id => $pid] : [];
        });
        // Yang dihubungkan langsung (users.pegawai_id) didahulukan
        $akunPegawai = [];
        foreach ($userKePegawai as $uid => $pid) {
            if (!isset($akunPegawai[$pid]) || $akun[$uid]->pegawai_id) {
                $akunPegawai[$pid] = $akun[$uid];
            }
        }

        $perPegawai = $baris->groupBy('pegawai_id')->map(function ($g, $id) use ($pegawai, $akunPegawai) {
            $p = $pegawai[$id] ?? null;
            $bulan = array_fill(0, 12, 0);
            foreach ($g as $b) {
                if ($b['bulan']) {
                    $bulan[$b['bulan'] - 1]++;
                }
            }
            return [
                'id' => (int) $id,
                'nama' => $p?->nama_gelar ?: ($p?->nama ?? 'Pegawai #' . $id),
                'user' => $akunPegawai[$id] ?? null,
                'nip' => $p?->nip,
                'jabatan' => $p?->jabatan,
                'unit_kerja' => $p?->unit_kerja,
                'status' => $p?->status_kepegawaian ?? 'PNS',
                'jumlah' => $g->count(),
                'hari' => (int) $g->sum('hari'),
                'biaya' => (int) $g->sum('biaya'),
                'realisasi' => (int) $g->where('status', 'sp2d')->sum('biaya'),
                'bulan' => $bulan,
                'perdin' => $g->sortByDesc(fn($b) => $b['mulai']?->timestamp ?? 0)->values(),
            ];
        })->sortByDesc('biaya')->values();

        $perBulan = ['jumlah' => array_fill(0, 12, 0), 'biaya' => array_fill(0, 12, 0)];
        foreach ($baris as $b) {
            if ($b['bulan']) {
                $perBulan['jumlah'][$b['bulan'] - 1]++;
                $perBulan['biaya'][$b['bulan'] - 1] += $b['biaya'];
            }
        }

        return [
            'periode' => $periode + ['dari' => null, 'sampai' => null, 'label' => 'Tahun ' . $tahun, 'bulan' => 0, 'dariStr' => '', 'sampaiStr' => ''],
            'pegawai' => $perPegawai,
            'jumlahAgenda' => $baris->pluck('agenda_id')->unique()->count(),
            'jumlahPerjalanan' => $baris->count(),
            'totalHari' => (int) $baris->sum('hari'),
            'totalBiaya' => (int) $baris->sum('biaya'),
            'perBulan' => $perBulan,
        ];
    }

    /** Simpan ringkasan dari kegiatan yang dipilih (folder Sasaran > IKU > kegiatan) di tab Ringkasan Rapat. */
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

        return $rute->with('status', 'Ringkasan AI sudah diperbarui!');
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