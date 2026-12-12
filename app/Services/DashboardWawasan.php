<?php

namespace App\Services;

use App\Http\Controllers\MonitoringMemoController;
use App\Models\Agenda;
use App\Models\Disposisi;
use App\Models\DisposisiSurat;
use App\Models\Iku;
use App\Models\SuratTugas;
use App\Models\User;
use App\Support\TahunAnggaran;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Data "wawasan" dashboard: ringkasan lintas menu (memo, agenda, surat tugas, disposisi)
 * yang relevan untuk role pengguna. Dipakai partial dashboard/partials/wawasan.
 *
 * Isi blok menyesuaikan role:
 *  - memo      : user, tu_unit, tu_sekretariat, admin (scope unit mengikuti hak lihat)
 *  - perUnit   : role yang melihat lintas unit (admin, tu_sekretariat)
 *  - kegiatan  : agenda & surat tugas per bulan (user, tu_unit, admin)
 *  - disposisi : tu_unit, tu_sekretariat, eselon2, admin
 */
class DashboardWawasan
{
    public const TAHAP = [
        'draft' => 'Draft',
        'dikirim' => 'Verifikasi SPK',
        'lolos_spk' => 'Lolos SPK',
        'sakti' => 'SAKTI',
        'otp_ppk' => 'OTP PPK',
        'ppspm' => 'PPSPM',
        'sp2d' => 'SP2D',
        'dikembalikan' => 'Dikembalikan',
    ];

    public static function untuk(User $user): array
    {
        $ta = (int) TahunAnggaran::aktif();
        $bulan = collect(range(1, 12))->map(fn($b) => Carbon::create($ta, $b, 1)->translatedFormat('M'))->all();
        // perUnit tampil kalau cakupannya lebih dari satu unit (admin, TU Sesdep)
        $lintas = $user->cakupanLintasUnit();

        $hasil = ['ta' => $ta, 'bulan' => $bulan];

        if ($user->isAdmin() || $user->isTuSekretariat() || $user->isTu() || $user->isUser() || $user->isEselon2()) {
            $hasil['memo'] = self::memo($lintas, $ta);
        }
        if ($user->isAdmin() || $user->isEselon2() || $user->isTuSekretariat()) {
            $hasil['iku'] = self::iku($user, $ta);
        }
        if ($user->isAdmin() || $user->isTu() || $user->isUser()) {
            $hasil['kegiatan'] = self::kegiatan($ta);
        }
        if ($user->isAdmin() || $user->isTuSekretariat() || $user->isTu() || $user->isEselon2()) {
            $hasil['disposisi'] = self::disposisi($user, $ta);
        }

        return $hasil;
    }

    private static function memo(bool $lintas, int $ta): array
    {
        /** @var Collection $memos */
        $memos = app(MonitoringMemoController::class)->semuaMemo((bool) auth()->user()?->isAdmin());
        $memos = $memos->filter(fn($m) => ($m['status'] ?? '') !== 'batal');

        $tahapTampil = fn($m) => $m['status'] === 'sp2d' ? 'sp2d' : ($m['tahap'] ?? 'draft');

        $perTahap = [];
        foreach (self::TAHAP as $k => $label) {
            $perTahap[$k] = $memos->filter(fn($m) => $tahapTampil($m) === $k)->count();
        }

        $nominal = [
            'outstanding' => (int) $memos->where('status', 'outstanding')->sum('nominal'),
            'sakti' => (int) $memos->where('status', 'sakti')->sum('nominal'),
            'sp2d' => (int) $memos->where('status', 'sp2d')->sum('nominal'),
        ];
        $total = array_sum($nominal);

        // Jumlah memo per bulan (tanggal memo), dipisah status
        $perBulan = ['outstanding' => array_fill(0, 12, 0), 'sakti' => array_fill(0, 12, 0), 'sp2d' => array_fill(0, 12, 0)];
        foreach ($memos as $m) {
            if (!$m['tgl_memo'] || $m['tgl_memo']->year !== $ta || !isset($perBulan[$m['status']])) {
                continue;
            }
            $perBulan[$m['status']][$m['tgl_memo']->month - 1]++;
        }

        // Nominal per jenis memo
        $perJenis = $memos->groupBy(fn($m) => $m['jenis_label'] ?: 'Lainnya')
            ->map(fn($g) => (int) $g->sum('nominal'))
            ->sortDesc()->take(6)->all();

        // Nominal per unit (lintas unit saja)
        $perUnit = [];
        if ($lintas) {
            $perUnit = $memos->groupBy(fn($m) => $m['unit'] ?: '—')
                ->map(fn($g) => [
                    'outstanding' => (int) $g->where('status', 'outstanding')->sum('nominal'),
                    'sakti' => (int) $g->where('status', 'sakti')->sum('nominal'),
                    'sp2d' => (int) $g->where('status', 'sp2d')->sum('nominal'),
                ])
                ->sortByDesc(fn($v) => array_sum($v))->take(10)->all();
        }

        // Memo yang paling lama tertahan (belum SP2D)
        $tertahan = $memos->where('status', '!=', 'sp2d')->sortByDesc('umur')->take(5)
            ->map(fn($m) => [
                'nomor' => $m['nomor_memo'],
                'uraian' => $m['uraian'],
                'unit' => $m['unit'],
                'umur' => $m['umur'],
                'tahap' => self::TAHAP[$tahapTampil($m)] ?? $tahapTampil($m),
                'nominal' => (int) $m['nominal'],
            ])->values()->all();

        $diKeuangan = $memos->filter(fn($m) => in_array($tahapTampil($m), ['dikirim', 'lolos_spk', 'sakti', 'otp_ppk', 'ppspm'], true))->count();

        return [
            'jumlah' => $memos->count(),
            'total' => $total,
            'pctSp2d' => $total > 0 ? round($nominal['sp2d'] / $total * 100, 1) : 0,
            'draft' => $perTahap['draft'] + $perTahap['dikembalikan'],
            'diKeuangan' => $diKeuangan,
            'sp2d' => $perTahap['sp2d'],
            'perTahap' => $perTahap,
            'nominal' => $nominal,
            'perBulan' => $perBulan,
            'perJenis' => $perJenis,
            'perUnit' => $perUnit,
            'tertahan' => $tertahan,
        ];
    }

    /** Anggaran memo per IKU (10 terbesar). Eselon II hanya unitnya sendiri. */
    private static function iku(User $user, int $ta): array
    {
        $data = IkuSerapanService::untukTahun($ta);
        $cakupan = $user->unitCakupan();

        $per = collect($data['per'])->map(function ($p) use ($cakupan) {
            $b = $cakupan === null ? $p['baris'] : $p['baris']->whereIn('unit_id', $cakupan);
            return [
                'realisasi' => (int) $b->where('status', 'sp2d')->sum('nominal'),
                'proses' => (int) $b->where('status', '!=', 'sp2d')->sum('nominal'),
            ];
        })->filter(fn($p) => $p['realisasi'] + $p['proses'] > 0);

        $ikus = Iku::with('sasaran:id,kode')->whereIn('id', $per->keys()->filter(fn($k) => ctype_digit((string) $k)))->get()->keyBy('id');
        $label = function ($k) use ($ikus) {
            if ($k === 'non') return ['Non-IKU', 'Kegiatan di luar IKU'];
            if ($k === 'belum') return ['Belum ber-IKU', 'Memo yang belum ditandai IKU'];
            $i = $ikus->get((int) $k);
            if (!$i) return ['IKU #' . $k, ''];
            return [trim(str_ireplace('SK.', 'SK ', $i->sasaran->kode ?? 'SK')) . '.' . $i->nomor, $i->nama];
        };

        $top = $per->sortByDesc(fn($p) => $p['realisasi'] + $p['proses'])->take(10);
        return [
            'label' => $top->keys()->map(fn($k) => $label((string) $k)[0])->values()->all(),
            'judul' => $top->keys()->map(fn($k) => $label((string) $k)[1])->values()->all(),
            'realisasi' => $top->pluck('realisasi')->values()->all(),
            'proses' => $top->pluck('proses')->values()->all(),
        ];
    }

    private static function kegiatan(int $ta): array
    {
        $agenda = array_fill(0, 12, 0);
        Agenda::query()->whereYear('tanggal_mulai', $ta)->get(['tanggal_mulai'])
            ->each(function ($a) use (&$agenda) {
                if ($a->tanggal_mulai) $agenda[Carbon::parse($a->tanggal_mulai)->month - 1]++;
            });

        $st = array_fill(0, 12, 0);
        SuratTugas::query()->whereYear('tanggal_surat', $ta)->get(['tanggal_surat'])
            ->each(function ($s) use (&$st) {
                if ($s->tanggal_surat) $st[Carbon::parse($s->tanggal_surat)->month - 1]++;
            });

        return [
            'agenda' => $agenda,
            'suratTugas' => $st,
            'totalAgenda' => array_sum($agenda),
            'totalSt' => array_sum($st),
        ];
    }

    private static function disposisi(User $user, int $ta): array
    {
        $surat = DisposisiSurat::query()->terlihatOleh($user)->whereYear('tanggal_terima', $ta)
            ->get(['id', 'tanggal_terima', 'status', 'sifat']);

        $perBulan = array_fill(0, 12, 0);
        foreach ($surat as $s) {
            if ($s->tanggal_terima) $perBulan[$s->tanggal_terima->month - 1]++;
        }

        $statusSurat = [
            'proses' => $surat->where('status', '!=', 'selesai')->count(),
            'selesai' => $surat->where('status', 'selesai')->count(),
        ];

        // Disposisi yang ditujukan ke user ini, per status
        $milik = Disposisi::query()->where('kepada_user_id', $user->id)
            ->whereIn('surat_id', $surat->pluck('id'))
            ->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status')->all();
        $statusSaya = [];
        foreach (Disposisi::STATUS as $k => $label) {
            $statusSaya[$label] = (int) ($milik[$k] ?? 0);
        }

        $sifat = $surat->groupBy(fn($s) => DisposisiSurat::SIFAT[$s->sifat] ?? ($s->sifat ?: 'Lainnya'))
            ->map->count()->sortDesc()->all();

        return [
            'total' => $surat->count(),
            'perBulan' => $perBulan,
            'statusSurat' => $statusSurat,
            'statusSaya' => $statusSaya,
            'perluTindakan' => (int) (($milik['baru'] ?? 0) + ($milik['dibaca'] ?? 0)),
            'sifat' => $sifat,
        ];
    }
}
