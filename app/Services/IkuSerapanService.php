<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\MemoEntry;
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

        $tambah = function (string $sumber, $a, $nominal, $status, string $nomor) use (&$baris) {
            $status = $status ?: 'outstanding';
            if ($status === 'batal') {
                return;
            }
            $baris->push([
                'kunci' => $a->iku_id ? (string) $a->iku_id : ($a->non_iku ? 'non' : 'belum'),
                'sumber' => $sumber,
                'uraian' => $a->uraian_kegiatan,
                'nomor' => $nomor,
                'status' => $status,
                'nominal' => (int) $nominal,
                'alasan' => $a->iku_alasan,
            ]);
        };

        $agendas = Agenda::query()->withoutGlobalScope('unit')->with('pegawai')
            ->where('is_legacy', false)->whereYear('tanggal_mulai', $tahun)->get();
        foreach ($agendas as $a) {
            if (filled($a->nomor_memo_pns)) {
                $tambah('Agenda (PNS)', $a, $a->nominal_memo_pns ?? $a->biaya_asn, $a->status_pns, $a->nomor_memo_pns);
            }
            if (filled($a->nomor_memo_non_pns)) {
                $tambah('Agenda (Non PNS)', $a, $a->nominal_memo_non_pns ?? $a->biaya_non_asn, $a->status_non_pns, $a->nomor_memo_non_pns);
            }
        }

        $entries = MemoEntry::query()->withoutGlobalScope('unit')
            ->where('is_legacy', false)->whereYear('tanggal_memo', $tahun)->get();
        foreach ($entries as $e) {
            $tambah('Memo mandiri', $e, $e->nominal, $e->status_anggaran, (string) $e->nomor_memo);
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
}
