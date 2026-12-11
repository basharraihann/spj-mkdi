<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\MemoEntry;
use App\Models\Unit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Serapan per IKU, dibaca dari memo (agenda PNS/Non PNS + memo mandiri).
 *
 * Aturan (sama dengan MakOutstandingService / MonitoringMemoController):
 * - memo perdin: satu baris per nomor memo PNS / Non PNS yang terisi
 * - memo mandiri: satu baris per entry
 * - status kosong dianggap 'outstanding'; memo 'batal' tidak dihitung; memo lama (is_legacy) tidak dihitung
 * - Realisasi    = status sp2d
 * - Dalam proses = outstanding + sakti (di SAKTI status bisa kembali ke outstanding, jadi belum realisasi)
 * - Tahun agenda = tahun tanggal mulai; tahun memo mandiri = tahun tanggal memo
 * - Bulan mengikuti tanggal yang sama dengan penentu tahun
 */
class IkuSerapanService
{
    /**
     * @return array{per: array<string,array{jumlah:int,realisasi:int,proses:int,baris:Collection}>, total_realisasi:int, total_proses:int}
     *         Kunci 'per': id IKU (string), 'non' (Non-IKU), atau 'belum' (belum bertag).
     */
    public static function untukTahun(int $tahun): array
    {
        $baris = collect();

        $tambah = function (string $sumber, $a, $nominal, $status, string $nomor, $tanggal) use (&$baris) {
            $status = $status ?: 'outstanding';
            if ($status === 'batal') {
                return;
            }
            $baris->push([
                'kunci' => $a->iku_id ? (string) $a->iku_id : ($a->non_iku ? 'non' : 'belum'),
                'unit_id' => $a->unit_id ?? null,
                'sumber' => $sumber,
                'uraian' => $a->uraian_kegiatan,
                'nomor' => $nomor,
                'status' => $status,
                'nominal' => (int) $nominal,
                'alasan' => $a->iku_alasan,
                'bulan' => $tanggal ? (int) Carbon::parse($tanggal)->month : null,
            ]);
        };

        $agendas = Agenda::query()->withoutGlobalScope('unit')->with('pegawai')
            ->where('is_legacy', false)->whereYear('tanggal_mulai', $tahun)->get();
        foreach ($agendas as $a) {
            if (filled($a->nomor_memo_pns)) {
                $tambah('Agenda (PNS)', $a, $a->nominal_memo_pns ?? $a->biaya_asn, $a->status_pns, $a->nomor_memo_pns, $a->tanggal_mulai);
            }
            if (filled($a->nomor_memo_non_pns)) {
                $tambah('Agenda (Non PNS)', $a, $a->nominal_memo_non_pns ?? $a->biaya_non_asn, $a->status_non_pns, $a->nomor_memo_non_pns, $a->tanggal_mulai);
            }
        }

        $entries = MemoEntry::query()->withoutGlobalScope('unit')
            ->where('is_legacy', false)->whereYear('tanggal_memo', $tahun)->get();
        foreach ($entries as $e) {
            $tambah($e->label_jenis, $e, $e->nominal, $e->status_anggaran, (string) $e->nomor_memo, $e->tanggal_memo);
        }

        $per = $baris->groupBy('kunci')->map(fn($g) => [
            'jumlah' => $g->count(),
            'realisasi' => (int) $g->where('status', 'sp2d')->sum('nominal'),
            'proses' => (int) $g->where('status', '!=', 'sp2d')->sum('nominal'),
            'baris' => $g->sortBy('uraian')->values(),
        ])->all();

        return [
            'per' => $per,
            'total_realisasi' => (int) collect($per)->sum('realisasi'),
            'total_proses' => (int) collect($per)->sum('proses'),
        ];
    }

    /**
     * Anggaran (memo) tiap kegiatan = surat disposisi. Memo yang terhubung lewat kolom surat_id
     * di agenda PNS / Non PNS dan memo mandiri. Aturan status sama dengan untukTahun().
     *
     * @param  int[]  $suratIds
     * @return array<int,array{jumlah:int,realisasi:int,proses:int,total:int,baris:Collection}>
     */
    public static function perSurat(array $suratIds): array
    {
        $suratIds = array_values(array_unique(array_filter(array_map('intval', $suratIds))));
        if (!$suratIds) {
            return [];
        }

        $baris = collect();
        $tambah = function (string $sumber, $a, $nominal, $status, string $nomor) use (&$baris) {
            $status = $status ?: 'outstanding';
            if ($status === 'batal') {
                return;
            }
            $baris->push([
                'surat_id' => (int) $a->surat_id,
                'sumber' => $sumber,
                'uraian' => $a->uraian_kegiatan,
                'nomor' => $nomor,
                'status' => $status,
                'nominal' => (int) $nominal,
            ]);
        };

        $agendas = Agenda::query()->withoutGlobalScope('unit')
            ->where('is_legacy', false)->whereIn('surat_id', $suratIds)->get();
        foreach ($agendas as $a) {
            if (filled($a->nomor_memo_pns)) {
                $tambah('Agenda (PNS)', $a, $a->nominal_memo_pns ?? $a->biaya_asn, $a->status_pns, $a->nomor_memo_pns);
            }
            if (filled($a->nomor_memo_non_pns)) {
                $tambah('Agenda (Non PNS)', $a, $a->nominal_memo_non_pns ?? $a->biaya_non_asn, $a->status_non_pns, $a->nomor_memo_non_pns);
            }
        }

        $entries = MemoEntry::query()->withoutGlobalScope('unit')
            ->where('is_legacy', false)->whereIn('surat_id', $suratIds)->get();
        foreach ($entries as $e) {
            $tambah($e->label_jenis, $e, $e->nominal, $e->status_anggaran, (string) $e->nomor_memo);
        }

        return $baris->groupBy('surat_id')->map(fn($g) => [
            'jumlah' => $g->count(),
            'realisasi' => (int) $g->where('status', 'sp2d')->sum('nominal'),
            'proses' => (int) $g->where('status', '!=', 'sp2d')->sum('nominal'),
            'total' => (int) $g->sum('nominal'),
            'baris' => $g->values(),
        ])->all();
    }

    /**
     * Serapan per bulan, ditumpuk per unit (Jan-Des), dalam rupiah.
     * Kegiatan lintas bulan dihitung di bulan mulai. Realisasi + dalam proses.
     * Kirim $data['per'] yang sudah difilter unit, jadi aman untuk non-admin.
     *
     * @return array{bulan: string[], unit: array<int,array{unit:string,nilai:int[]}>}
     */
    public static function perBulan(array $per): array
    {
        $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $namaUnit = Unit::all()->mapWithKeys(
            fn($u) => [$u->id => $u->nama ?? $u->kode ?? ('Unit ' . $u->id)]
        );

        $unit = collect($per)
            ->flatMap(fn($p) => $p['baris'])
            ->filter(fn($b) => $b['bulan'])
            ->groupBy(fn($b) => $b['unit_id'] ?? 0)
            ->map(function ($g, $id) use ($namaUnit) {
                $nilai = array_fill(0, 12, 0);
                foreach ($g as $b) {
                    if ($b['status'] === 'sp2d') {
                        $nilai[$b['bulan'] - 1] += $b['nominal'];
                    }
                }
                return [
                    'unit' => $id ? ($namaUnit[$id] ?? 'Unit ' . $id) : 'Tanpa unit',
                    'nilai' => $nilai,
                ];
            })
            ->sortBy('unit')->values()->all();

        // Total per bulan (semua unit): realisasi (SP2D) dan dalam proses, untuk kartu serapan per bulan.
        $realisasi = array_fill(0, 12, 0);
        $proses = array_fill(0, 12, 0);
        $sakti = array_fill(0, 12, 0);
        $outstanding = array_fill(0, 12, 0);
        $jumlah = array_fill(0, 12, 0);
        foreach (collect($per)->flatMap(fn($p) => $p['baris'])->filter(fn($b) => $b['bulan']) as $b) {
            $i = $b['bulan'] - 1;
            $jumlah[$i]++;
            if ($b['status'] === 'sp2d') {
                $realisasi[$i] += $b['nominal'];
            } else {
                $proses[$i] += $b['nominal'];
                // Dalam proses dipecah lagi: SAKTI dan outstanding (warna beda di grafik)
                if ($b['status'] === 'sakti') {
                    $sakti[$i] += $b['nominal'];
                } else {
                    $outstanding[$i] += $b['nominal'];
                }
            }
        }

        return ['bulan' => $bulan, 'unit' => $unit, 'realisasi' => $realisasi, 'proses' => $proses, 'sakti' => $sakti, 'outstanding' => $outstanding, 'jumlah' => $jumlah];
    }
}