<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\MemoEntry;
use App\Models\Pegawai;
use App\Models\Unit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use ZipArchive;

class UnduhMassalController extends Controller
{
    private const MAKS = 60;
    private const POLA_KEY = '/^(memo\|(entry-\d+|agenda-\d+-(pns|non_pns))'
        . '|nomagenda\|\d+\|(pns|non-pns)'
        . '|nomentry\|\d+\|(custom|honor)'
        . '|(spd|rincian|riil|merge)\|\d+\|\d+)$/';

    private const JENIS_DOK = [
        'memo' => 'Memorandum',
        'nomagenda' => 'Nominatif',
        'nomentry' => 'Nominatif',
        'spd' => 'SPD',
        'rincian' => 'Rincian Biaya',
        'riil' => 'Pengeluaran Riil',
        'merge' => 'Merge Dokumen',
    ];

    public function index(Request $request)
    {
        $semua = $this->dokumen();
        $rows = $this->saring($semua, $request);

        $grup = $rows->groupBy('memo_id')->map(fn($items) => [
            'memo' => $items->first(),
            'docs' => $items->values(),
        ])->values();

        return view('unduh-massal.index', [
            'grup' => $grup->take(100),
            'totalMemo' => $grup->count(),
            'totalDok' => $rows->count(),
            'maks' => self::MAKS,
            'opsiJenisDok' => collect(self::JENIS_DOK)->unique()->values(),
            'opsiJenis' => $semua->pluck('jenis_label')->filter()->unique()->sort()->values(),
            'opsiUnit' => $semua->pluck('unit')->filter()->unique()->sort()->values(),
            'opsiPic' => $semua->pluck('pic')->filter()->unique()->sort()->values(),
            'opsiMak' => $semua->pluck('mak')->filter()->unique()->sort()->values(),
            'opsiTahap' => $semua->pluck('tahap')->filter()->unique()->sort()->values(),
            'lintasUnit' => $this->lintasUnit(),
            'jumlahTandaTerima' => $this->barisTandaTerima($request, $semua)->count(),
        ]);
    }

    /**
     * Tanda Terima Berkas (kontrol fisik), mengikuti template TTD_PPSPM_horizontal:
     * No | Nomor SPP/SPM | Deskripsi Kegiatan | Nominal | PPK | PPSPM | Kembali dari PPSPM | Bendahara Pengeluaran.
     * Satu baris per memo yang SUDAH punya nomor SPP/SPBy (diisi Keuangan saat Input SAKTI di Monitoring Memo),
     * mengikuti filter di halaman Unduh Massal. Kolom PPK s.d. Bendahara dikosongkan untuk paraf/tanggal.
     * Satu halaman (atau lebih) per unit kerja.
     * ?format=pdf (default, dibuka di browser) | xlsx
     */
    public function tandaTerima(Request $request)
    {
        $baris = $this->barisTandaTerima($request);

        if ($baris->isEmpty()) {
            return back()->with('error', 'Belum ada memo yang punya nomor SPP/SPM di filter ini. Nomor itu diisi Keuangan waktu Input SAKTI di Monitoring Memo.');
        }

        $namaUnit = Unit::query()->pluck('nama', 'kode');
        $perUnit = $baris->groupBy(fn($m) => $m['unit'] ?: '-')
            ->sortKeys()
            ->map(fn($rows, $kode) => [
                'unit' => $namaUnit[$kode] ?? ($kode !== '-' ? $kode : 'Tanpa unit'),
                'baris' => $rows->values(),
            ])->values();

        $namaFile = 'Tanda-Terima-Berkas-' . now()->format('Ymd-His');

        if ($request->query('format') === 'xlsx') {
            return response($this->excelTandaTerima($perUnit), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $namaFile . '.xlsx"',
            ]);
        }

        return Pdf::loadView('pdf.tanda-terima-berkas', ['perUnit' => $perUnit])
            ->setPaper('a4', 'landscape')
            ->stream($namaFile . '.pdf');
    }

    /** Memo (bukan dokumen) hasil filter halaman ini yang sudah punya nomor SPP/SPBy, urut nomor. */
    private function barisTandaTerima(Request $request, $semua = null)
    {
        // Filter "jenis dokumen" tidak berlaku di sini: yang ditarik selalu memonya.
        $req = Request::create('', 'GET', collect($request->query())->except(['dok', 'format'])->all());
        $memo = $this->saring($semua ?? $this->dokumen(), $req)->where('jenis_dok', 'Memorandum')->values();

        if ($memo->isEmpty()) {
            return collect();
        }

        $spp = DB::table('memo_progres')
            ->whereIn('memo_key', $memo->pluck('memo_id')->all())
            ->whereNotNull('nomor_spp_spby')->where('nomor_spp_spby', '!=', '')
            ->get(['memo_key', 'jenis_dokumen', 'nomor_spp_spby'])
            ->keyBy('memo_key');

        return $memo
            ->filter(fn($m) => $spp->has($m['memo_id']))
            ->map(fn($m) => $m + [
                'nomor_spp' => trim($spp[$m['memo_id']]->nomor_spp_spby),
                'jenis_spp' => $spp[$m['memo_id']]->jenis_dokumen,
                'deskripsi' => trim(($m['uraian'] ?? '-') . ($m['label'] ? ' (' . $m['label'] . ')' : '')),
            ])
            ->sortBy('nomor_spp', SORT_NATURAL)
            ->values();
    }

    private function excelTandaTerima($perUnit): string
    {
        $ss = new Spreadsheet();
        $ws = $ss->getActiveSheet();
        $ws->setTitle('Tanda Terima');
        $kolom = ['No', 'Nomor SPP/SPM', 'Deskripsi Kegiatan', 'Nominal', 'PPK', 'PPSPM', 'Kembali dari PPSPM', 'Bendahara Pengeluaran'];

        $r = 1;
        foreach ($perUnit as $g) {
            $ws->setCellValue("A{$r}", 'Tanda Terima Berkas');
            $ws->mergeCells("A{$r}:H{$r}");
            $ws->getStyle("A{$r}")->getFont()->setBold(true)->setSize(13);
            $ws->getStyle("A{$r}")->getAlignment()->setHorizontal('center');
            $r++;
            $ws->setCellValue("A{$r}", 'Unit Kerja: ' . $g['unit']);
            $ws->mergeCells("A{$r}:H{$r}");
            $ws->getStyle("A{$r}")->getFont()->setBold(true);
            $ws->getStyle("A{$r}")->getAlignment()->setHorizontal('center');
            $r++;
            $ws->fromArray($kolom, null, "A{$r}");
            $ws->getStyle("A{$r}:H{$r}")->getFont()->setBold(true);
            $ws->getStyle("A{$r}:H{$r}")->getFill()->setFillType('solid')->getStartColor()->setRGB('E5E7EB');
            $awal = $r;
            $r++;
            foreach ($g['baris'] as $i => $m) {
                $ws->setCellValue("A{$r}", $i + 1);
                $ws->setCellValueExplicit("B{$r}", $m['nomor_spp'], DataType::TYPE_STRING);
                $ws->setCellValue("C{$r}", $m['deskripsi']);
                $ws->setCellValue("D{$r}", (int) $m['nominal_memo']);
                $ws->getRowDimension($r)->setRowHeight(30);
                $r++;
            }
            $ws->getStyle('A' . $awal . ':H' . ($r - 1))->getBorders()->getAllBorders()->setBorderStyle('thin');
            $ws->getStyle('A' . $awal . ':H' . ($r - 1))->getAlignment()->setVertical('center')->setWrapText(true);
            $ws->getStyle('D' . ($awal + 1) . ':D' . ($r - 1))->getNumberFormat()->setFormatCode('"Rp"#,##0');
            $r += 2;
        }

        foreach (['A' => 5, 'B' => 16, 'C' => 45, 'D' => 16, 'E' => 14, 'F' => 14, 'G' => 18, 'H' => 22] as $c => $w) {
            $ws->getColumnDimension($c)->setWidth($w);
        }
        $ws->getPageSetup()->setOrientation('landscape')->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);

        $path = tempnam(sys_get_temp_dir(), 'ttb');
        (new Xlsx($ss))->save($path);
        $isi = file_get_contents($path);
        @unlink($path);

        return $isi;
    }

    /** Excel seluruh hasil filter (tanpa batas centang). */
    public function excel(Request $request)
    {
        $rows = $this->saring($this->dokumen(), $request);
        $isi = $this->buatExcel($rows);

        return response($isi, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Rekap-Dokumen-' . now()->format('Ymd-His') . '.xlsx"',
        ]);
    }

    public function unduh(Request $request)
    {
        $data = $request->validate([
            'keys' => ['required', 'array', 'min:1', 'max:' . self::MAKS],
            'keys.*' => ['string', 'regex:' . self::POLA_KEY],
            'sertakan_excel' => ['nullable', 'boolean'],
        ], [
            'keys.required' => 'Pilih minimal satu dokumen.',
            'keys.max' => 'Maksimal ' . self::MAKS . ' dokumen per unduhan.',
        ]);

        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        // Hanya dokumen yang ada di daftar yang boleh dilihat user ini.
        $peta = $this->dokumen()->keyBy('key');
        $terpilih = collect($data['keys'])->unique()->filter(fn($k) => $peta->has($k))->values();

        if ($terpilih->isEmpty()) {
            return back()->with('error', 'Dokumen yang kamu pilih nggak ketemu atau nggak bisa diakses.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'unduh');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $gagal = [];
        foreach ($terpilih as $key) {
            $r = $peta[$key];
            try {
                $zip->addFromString($r['file'], $this->isiPdf($key));
            } catch (\Throwable $e) {
                report($e);
                $gagal[] = "{$r['jenis_dok']} {$r['nomor_memo']} ({$key}): " . $e->getMessage();
            }
        }

        if ($data['sertakan_excel'] ?? true) {
            $zip->addFromString('Rekap.xlsx', $this->buatExcel($terpilih->map(fn($k) => $peta[$k])));
        }
        if ($gagal) {
            $zip->addFromString('CATATAN.txt', "Dokumen berikut gagal dibuat:\n\n" . implode("\n", $gagal));
        }
        $zip->close();

        return response()
            ->download($tmp, 'Dokumen-' . now()->format('Ymd-His') . '.zip')
            ->deleteFileAfterSend(true);
    }

    // ---- Pembuatan PDF ----

    private function isiPdf(string $key): string
    {
        $p = explode('|', $key);

        switch ($p[0]) {
            case 'memo':
                if (preg_match('/^entry-(\d+)$/', $p[1], $x)) {
                    return app(MemoController::class)->pdf((int) $x[1])->getContent();
                }
                preg_match('/^agenda-(\d+)-(pns|non_pns)$/', $p[1], $x);
                return app(AgendaPdfController::class)
                    ->memorandumPdf($this->agenda($x[1]), str_replace('_', '-', $x[2]))->getContent();

            case 'nomagenda':
                return app(AgendaPdfController::class)->generateNominatif($this->agenda($p[1]), $p[2])->getContent();

            case 'nomentry':
                $nom = \App\Models\NominatifEntry::withoutGlobalScope('unit')->findOrFail($p[1]);
                return $p[2] === 'custom'
                    ? app(NominatifCustomController::class)->pdf($nom)->getContent()
                    : app(NominatifController::class)->pdf($nom)->getContent();

            default: // spd, rincian, riil, merge
                $agenda = $this->agenda($p[1]);
                $pegawai = Pegawai::withoutGlobalScopes()->findOrFail($p[2]);
                $c = app(AgendaPdfController::class);

                $respons = match ($p[0]) {
                    'spd' => $c->generateSpd($agenda, $pegawai),
                    'rincian' => $c->generateRincianBiaya($agenda, $pegawai),
                    'riil' => $c->generatePengeluaranRiil($agenda, $pegawai),
                    'merge' => $c->generateMergedPdf($agenda, $pegawai),
                };

                return $respons->getContent();
        }
    }

    private function agenda($id): Agenda
    {
        return Agenda::withoutGlobalScope('unit')->findOrFail($id);
    }

    // ---- Daftar dokumen ----

    private function lintasUnit(): bool
    {
        return (bool) Gate::allows('kelola-anggaran');
    }

    /** Memo yang boleh dilihat user ini (sumber sama dengan Monitoring Memo). */
    private function daftarMemo()
    {
        $lintas = $this->lintasUnit();
        // Scope 'unit' membatasi TU Sekretariat ke cakupannya; hanya admin yang melepasnya.
        $rows = app(MonitoringMemoController::class)->semuaMemo((bool) auth()->user()?->isAdmin());

        if ($lintas) {
            $rows = $rows->reject(fn($m) => in_array($m['tahap'], ['draft', 'dikembalikan'], true));
        }

        // Nomor SPP/SPBy (diisi Keuangan saat Input SAKTI) ikut ditampilkan dan bisa dicari.
        $spp = DB::table('memo_progres')
            ->whereIn('memo_key', $rows->pluck('id')->all())
            ->whereNotNull('nomor_spp_spby')->where('nomor_spp_spby', '!=', '')
            ->get(['memo_key', 'jenis_dokumen', 'nomor_spp_spby'])
            ->keyBy('memo_key');

        return $rows
            ->map(fn($m) => $m + [
                'nomor_spp_tampil' => isset($spp[$m['id']]) ? trim($spp[$m['id']]->nomor_spp_spby) : null,
                'jenis_spp_tampil' => isset($spp[$m['id']]) ? ($spp[$m['id']]->jenis_dokumen ?: 'SPP/SPM') : null,
            ])
            ->sortByDesc(fn($m) => $m['tgl_memo']?->timestamp ?? 0)->values();
    }

    /** Satu baris per dokumen. */
    private function dokumen()
    {
        $memos = $this->daftarMemo();

        $agendaIds = $memos->filter(fn($m) => str_starts_with($m['id'], 'agenda-'))
            ->map(fn($m) => (int) explode('-', $m['id'])[1])->unique()->all();
        $entryIds = $memos->filter(fn($m) => str_starts_with($m['id'], 'entry-'))
            ->map(fn($m) => (int) substr($m['id'], 6))->unique()->all();

        $agendas = Agenda::withoutGlobalScope('unit')->with(['pegawai', 'anakJakarta.pegawai'])
            ->whereIn('id', $agendaIds)->get()->keyBy('id');
        $entries = MemoEntry::withoutGlobalScope('unit')
            ->with(['nominatifs' => fn($q) => $q->withoutGlobalScope('unit')])
            ->whereIn('id', $entryIds)->get()->keyBy('id');

        $out = collect();

        foreach ($memos as $m) {
            $folder = $this->aman($m['nomor_memo']) . ($m['label'] ? '-' . $this->aman($m['label']) : '');

            $tambah = function (string $key, string $jenisDok, string $nama, ?string $pegawai = null, bool $pakaiNominal = false) use (&$out, $m, $folder) {
                $out->push([
                    'key' => $key,
                    'jenis_dok' => $jenisDok,
                    'memo_id' => $m['id'],
                    'nomor_memo' => $m['nomor_memo'],
                    'label' => $m['label'],
                    'tgl_memo' => $m['tgl_memo'],
                    'unit' => $m['unit'],
                    'jenis_label' => $m['jenis_label'],
                    'uraian' => $m['uraian'],
                    'pic' => $m['pic'],
                    'mak' => $m['mak'],
                    'nominal' => $pakaiNominal ? $m['nominal'] : null,
                    'status' => $m['status'],
                    'pegawai' => $pegawai,
                    'file' => "{$folder}/{$nama}.pdf",
                    'tahap' => $m['tahap'],
                    'nominal_memo' => $m['nominal'],
                    'folder' => $folder,
                    'nomor_spp_tampil' => $m['nomor_spp_tampil'] ?? null,
                    'jenis_spp_tampil' => $m['jenis_spp_tampil'] ?? null,
                ]);
            };

            $tambah("memo|{$m['id']}", 'Memorandum', 'Memorandum', null, true);

            if (preg_match('/^agenda-(\d+)-(pns|non_pns)$/', $m['id'], $x)) {
                $agenda = $agendas[(int) $x[1]] ?? null;
                if (!$agenda) {
                    continue;
                }
                $slug = $x[2] === 'pns' ? 'pns' : 'non-pns';
                $label = $x[2] === 'pns' ? 'PNS' : 'Non PNS';
                // Memo gabungan Jakarta: dokumen per peserta agenda nyusul ikut di memo induk
                $kelompok = $agenda->kelompokJakarta();
                $gabungan = $kelompok->count() > 1;

                if ($kelompok->contains(fn($a) => $a->pegawai->where('status_kepegawaian', $label)->isNotEmpty())) {
                    $tambah("nomagenda|{$agenda->id}|{$slug}", 'Nominatif', 'Nominatif');
                }
                foreach ($kelompok as $ag) {
                    // Gabungan: pegawai yang sama bisa ikut beberapa agenda, nama file diberi tanggal agenda
                    $akhiran = $gabungan ? '-' . ($ag->tanggal_mulai?->format('Ymd') ?? $ag->id) . '-' . $ag->id : '';
                    foreach ($ag->pegawai->where('status_kepegawaian', $label)->values() as $p) {
                        $nama = $p->nama_gelar ?? $p->nama;
                        $n = $this->aman($nama) . $akhiran;
                        $tambah("spd|{$ag->id}|{$p->id}", 'SPD', "SPD-{$n}", $nama);
                        $tambah("rincian|{$ag->id}|{$p->id}", 'Rincian Biaya', "RincianBiaya-{$n}", $nama);
                        $tambah("riil|{$ag->id}|{$p->id}", 'Pengeluaran Riil', "PengeluaranRiil-{$n}", $nama);
                        $tambah("merge|{$ag->id}|{$p->id}", 'Merge Dokumen', "Merge-{$n}", $nama);
                    }
                }
            } elseif (preg_match('/^entry-(\d+)$/', $m['id'], $x)) {
                $entry = $entries[(int) $x[1]] ?? null;
                foreach (($entry?->nominatifs ?? []) as $i => $nom) {
                    $custom = $nom->jenis_detail === 'custom';
                    $tambah(
                        'nomentry|' . $nom->id . '|' . ($custom ? 'custom' : 'honor'),
                        'Nominatif',
                        'Nominatif-' . ($custom ? 'Custom' : 'Honorarium') . '-' . ($i + 1)
                    );
                }
            }
        }

        return $out;
    }

    private function saring($rows, Request $r)
    {
        $q = mb_strtolower(trim((string) $r->query('q', '')));
        $dok = $r->query('dok');
        $jenis = $r->query('jenis');
        $status = $r->query('status');
        $tahap = $r->query('tahap');
        $unit = $r->query('unit');
        $pic = $r->query('pic');
        $mak = $r->query('mak');
        $dari = $r->query('dari');
        $sampai = $r->query('sampai');
        $min = $r->query('min') !== null && $r->query('min') !== '' ? (int) preg_replace('/\D/', '', $r->query('min')) : null;
        $maks = $r->query('maks') !== null && $r->query('maks') !== '' ? (int) preg_replace('/\D/', '', $r->query('maks')) : null;

        return $rows->filter(function ($m) use ($q, $dok, $jenis, $status, $tahap, $unit, $pic, $mak, $dari, $sampai, $min, $maks) {
            if ($q !== '' && !str_contains(mb_strtolower("{$m['nomor_memo']} {$m['uraian']} {$m['pic']} {$m['pegawai']} {$m['mak']} " . ($m['nomor_spp_tampil'] ?? '')), $q))
                return false;
            if ($dok && $m['jenis_dok'] !== $dok)
                return false;
            if ($jenis && $m['jenis_label'] !== $jenis)
                return false;
            if ($status && $m['status'] !== $status)
                return false;
            if ($tahap && $m['tahap'] !== $tahap)
                return false;
            if ($unit && $m['unit'] !== $unit)
                return false;
            if ($pic && $m['pic'] !== $pic)
                return false;
            if ($mak && $m['mak'] !== $mak)
                return false;
            $tgl = $m['tgl_memo']?->toDateString();
            if ($dari && (!$tgl || $tgl < $dari))
                return false;
            if ($sampai && (!$tgl || $tgl > $sampai))
                return false;
            $nom = (int) $m['nominal_memo'];
            if ($min !== null && $nom < $min)
                return false;
            if ($maks !== null && $nom > $maks)
                return false;
            return true;
        })->values();
    }
    private function aman(?string $s): string
    {
        $s = trim(preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $s), '-');

        return $s !== '' ? $s : 'dok';
    }

    private function buatExcel($rows): string
    {
        $ss = new Spreadsheet();
        $ws = $ss->getActiveSheet();
        $ws->setTitle('Rekap');

        $ws->fromArray([
            'No',
            'Jenis Dokumen',
            'Nomor Memo',
            'Tanggal Memo',
            'Unit',
            'Jenis Memo',
            'Pegawai',
            'Uraian',
            'PIC',
            'MAK',
            'Nominal Memo',
            'Status',
            'Nama File',
        ], null, 'A1');
        $ws->getStyle('A1:M1')->getFont()->setBold(true);

        $r = 2;
        foreach ($rows as $i => $m) {
            $ws->setCellValue("A{$r}", $i + 1);
            $ws->setCellValue("B{$r}", $m['jenis_dok']);
            $ws->setCellValueExplicit("C{$r}", trim($m['nomor_memo'] . ' ' . ($m['label'] ? "({$m['label']})" : '')), DataType::TYPE_STRING);
            $ws->setCellValue("D{$r}", $m['tgl_memo']?->format('d-m-Y'));
            $ws->setCellValue("E{$r}", $m['unit']);
            $ws->setCellValue("F{$r}", $m['jenis_label']);
            $ws->setCellValue("G{$r}", $m['pegawai']);
            $ws->setCellValue("H{$r}", $m['uraian']);
            $ws->setCellValue("I{$r}", $m['pic']);
            $ws->setCellValueExplicit("J{$r}", (string) $m['mak'], DataType::TYPE_STRING);
            if ($m['nominal'] !== null) {
                $ws->setCellValue("K{$r}", (int) $m['nominal']);
            }
            $ws->setCellValue("L{$r}", strtoupper((string) $m['status']));
            $ws->setCellValue("M{$r}", $m['file']);
            $r++;
        }

        $ws->getStyle("K2:K{$r}")->getNumberFormat()->setFormatCode('#,##0');
        foreach (range('A', 'M') as $col) {
            $ws->getColumnDimension($col)->setAutoSize(true);
        }
        $ws->getColumnDimension('H')->setAutoSize(false)->setWidth(60);
        $ws->getStyle("H2:H{$r}")->getAlignment()->setWrapText(true);
        $ws->freezePane('A2');

        $path = tempnam(sys_get_temp_dir(), 'rekap');
        (new Xlsx($ss))->save($path);
        $isi = file_get_contents($path);
        @unlink($path);

        return $isi;
    }
}