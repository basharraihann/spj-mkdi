<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\MemoEntry;
use App\Models\Pegawai;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class AgendaPdfController extends Controller
{
    /**
     * Mapping key komponen_biaya (chip di halaman peserta) ke label Indonesia
     * yang rapi buat ditampilkan di lampiran memorandum, sebagai daftar
     * "- item," di bawah uraian belanja (lihat memorandumPdf()).
     */
    private const KOMPONEN_LABELS = [
        'tiket' => 'Tiket',
        'dukungan_transportasi' => 'Dukungan Transportasi',
        'transportasi_darat' => 'Transportasi Darat',
        'transportasi_lokal' => 'Transportasi Lokal',
        'peng_riil' => 'Pengeluaran Riil',
        'hotel' => 'Biaya Penginapan/Hotel',
        'penginapan_30' => 'Penginapan (At Cost 30%)',
        'representatif' => 'Uang Representatif',
        'belanja_bahan' => 'Belanja Bahan',
        'honor_narsum' => 'Honor Narasumber',
        'lumpsum' => 'Uang Harian',
    ];

    public function generateSpd(Agenda $agenda, Pegawai $pegawai)
    {
        $agenda->load('ppk');

        $pdf = Pdf::loadView('pdf.spd', [
            'agenda' => $agenda,
            'pegawai' => $pegawai,
            'ppk' => $agenda->ppk,
            'nomorSt' => $this->nomorStUntuk($agenda, $pegawai),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("SPD-{$pegawai->nama}-{$agenda->id}.pdf");
    }

    public function generateNominatif(Agenda $agenda, string $status)
    {
        if (!in_array($status, ['pns', 'non-pns'])) {
            abort(404);
        }

        $statusLabel = $status === 'pns' ? 'PNS' : 'Non PNS';

        $agenda->load(['pegawai', 'ppk', 'bendahara', 'penanggungJawab']);

        // filter cuma pegawai dengan status yang sesuai
        $pegawaiFiltered = $agenda->pegawai->where('status_kepegawaian', $statusLabel)->values();
        $komponenGabungan = null;

        // Memo gabungan Jakarta: peserta agenda nyusul ikut di nominatif induk (urut per agenda).
        if ($agenda->adaGabunganJakarta()) {
            [$pegawaiFiltered, $komponenGabungan] = $this->pesertaGabunganJakarta($agenda, $statusLabel);
        }

        // Tujuan Jakarta / perdin Jakarta pakai format nominatif khusus (pdf.nominatif-jakarta),
        // selain itu pakai format biasa (pdf.nominatif).
        $view = $agenda->isJakarta() || $this->isTujuanJakarta($agenda) ? 'pdf.nominatif-jakarta' : 'pdf.nominatif';

        $pdf = Pdf::loadView($view, [
            'agenda' => $agenda,
            'pegawaiList' => $pegawaiFiltered,
            'komponenGabungan' => $komponenGabungan,
            'sudahUrut' => $komponenGabungan !== null,
            'statusLabel' => $statusLabel,
            'ppk' => $agenda->ppk,
            'bendahara' => $agenda->bendahara,
            'penanggungJawab' => $agenda->penanggungJawab,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream("Nominatif-{$statusLabel}-{$agenda->id}.pdf");
    }

    public function memorandumPdf(Agenda $agenda, string $status)
    {
        $this->validateMemoStatus($status);
        $suffix = $status === 'pns' ? 'pns' : 'non_pns';
        $statusLabel = $status === 'pns' ? 'PNS' : 'Non PNS';

        $agenda->load(['penanggungJawab', 'ppk', 'bendahara', 'petugasVerifikasi', 'pegawai']);

        // Daftar rincian biaya yang ditampilkan di lampiran memorandum halaman 2,
        // diturunkan dari komponen biaya yang dipilih di halaman peserta.
        $rincianBiaya = $agenda->kelompokJakarta()->flatMap(fn($a) => $a->komponen_biaya ?? [])->unique()
            ->map(fn($key) => self::KOMPONEN_LABELS[$key] ?? ucfirst(str_replace('_', ' ', $key)))
            ->values()
            ->all();

        // Tipe pembayaran agenda ini. Nilai yang ada di daftar MemoEntry::TIPE_PEMBAYARAN
        // dipetakan ke label lengkapnya; nilai ketikan manual dipakai apa adanya
        // (sama seperti preview "Hal" di form memo).
        $tipePembayaran = $agenda->tipe_pembayaran ?: 'ls';
        $tipePembayaranLabel = MemoEntry::TIPE_PEMBAYARAN[$tipePembayaran] ?? $tipePembayaran;

        $pdf = Pdf::loadView('pdf.memorandum', [
            'agenda' => $agenda,
            'statusLabel' => $statusLabel,
            'nomorMemo' => $agenda->{"nomor_memo_{$suffix}"},
            'uraianMemo' => $agenda->{"uraian_memo_{$suffix}"},
            'rincianTransfer' => $agenda->rincianTransfer($statusLabel),
            'rincianBiaya' => $rincianBiaya,
            'totalBiaya' => $status === 'pns' ? $agenda->biaya_asn : $agenda->biaya_non_asn,
            'lampiran' => $this->buildLampiran($agenda, $statusLabel), // halaman 3
            'tipePembayaran' => $tipePembayaran,           // kode, mis. "ls"
            'tipePembayaranLabel' => $tipePembayaranLabel, // label lengkap utk dicetak
            // Baris "Hal" di halaman 1 memorandum (dibaca view sebagai $halMemo).
            // Contoh hasil: "Permintaan Pembayaran Langsung (LS) Perjalanan Dinas"
            'halMemo' => trim($tipePembayaranLabel . ' Perjalanan Dinas'),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("Memorandum-{$statusLabel}-{$agenda->id}.pdf");
    }

    /**
     * Data halaman 3 (Lampiran Memorandum): rincian item, total bersih per
     * pegawai, info ST, dan perihal. Hanya pegawai dengan status yang sesuai
     * (PNS / Non PNS) yang dihitung. Rumus mengikuti Agenda::hitungBiaya().
     */
    private function buildLampiran(Agenda $agenda, string $statusLabel): array
    {
        // Memo gabungan Jakarta: semua agenda nyusul ikut dijumlah (biaya dihitung per agendanya sendiri)
        $kelompok = $agenda->kelompokJakarta();

        // Jumlahkan tiap item dari semua peserta, buang yang totalnya 0
        $totalPerItem = [];
        foreach ($kelompok as $ag) {
            foreach ($ag->pegawai->where('status_kepegawaian', $statusLabel) as $p) {
                foreach ($this->itemBiayaPeserta($p->pivot, $ag, $p) as $label => $nilai) {
                    $totalPerItem[$label] = ($totalPerItem[$label] ?? 0) + $nilai;
                }
            }
        }

        $items = [];
        foreach ($totalPerItem as $label => $jumlah) {
            if ($jumlah > 0) {
                $items[] = ['item' => $label, 'jumlah' => $jumlah];
            }
        }

        // Total bersih per pegawai: pakai rincianTransfer() biar konsisten
        // dengan total biaya di memorandum.
        $pegawai = $agenda->rincianTransfer($statusLabel)
            ->map(fn($r) => [
                'nama' => $r['nama'],
                'total' => (float) $r['total_bersih'],
            ])
            ->all();

        // Cari tanggal ST dari beberapa kemungkinan nama kolom di tabel agendas.
        // Kalau nama kolom lu beda, tambahkan ke daftar ini.
        $tanggalSt = null;
        foreach (['tanggal_st', 'tgl_st', 'tanggal_surat_tugas', 'tanggal_surat', 'tgl_surat_tugas'] as $kolom) {
            if (!empty($agenda->{$kolom})) {
                $tanggalSt = $agenda->{$kolom};
                break;
            }
        }

        // Kolom tanggal ST belum ada, jadi pakai tanggal mulai kegiatan.
        $tanggalSt ??= $agenda->tanggal_mulai;
        $stInfo = 'ST No. ' . ($agenda->nomor_st ?? '-');
        if ($tanggalSt) {
            $stInfo .= ' Tanggal ' . Carbon::parse($tanggalSt)->translatedFormat('d F Y');
        }

        $perihal = $agenda->uraian_kegiatan;
        if ($kelompok->count() > 1) {
            $stInfo = $kelompok->map(function (Agenda $ag) {
                $tgl = $ag->tanggal_mulai ? ' Tanggal ' . Carbon::parse($ag->tanggal_mulai)->translatedFormat('d F Y') : '';
                return 'ST No. ' . ($ag->nomor_st ?? '-') . $tgl;
            })->implode('; ');
            $perihal = $kelompok->pluck('uraian_kegiatan')->filter()->unique()->implode('; ');
        }

        return [
            'perihal' => $perihal,
            'st_info' => $stInfo,
            'items' => $items,
            'pegawai' => $pegawai,
        ];
    }

    /**
     * Pecah biaya satu peserta ke item-item lampiran. Urutan mengikuti contoh
     * lampiran; Uang Harian dipecah per jenis (hari x rate), totalnya sama
     * dengan lumpsum di Agenda::hitungBiaya().
     */
    private function itemBiayaPeserta($pivot, ?Agenda $agenda = null, $pegawai = null): array
    {
        $v = fn($k) => (float) ($pivot->{$k} ?? 0);

        // Uang harian: agenda multi-tujuan menjumlah hari x rate semua tujuan yang diikuti peserta
        // (rate-nya bisa beda antar provinsi); agenda satu tujuan tetap membaca pivot seperti biasa.
        $uh = function (string $jenis, string $hari, string $rate) use ($v, $agenda, $pegawai) {
            if ($agenda && $pegawai && $agenda->multiTujuan()) {
                return (float) collect($agenda->uhDetail($pegawai)[$jenis] ?? [])
                    ->sum(fn($e) => $e['hari'] * $e['rate']);
            }

            return $v($hari) * $v($rate);
        };

        return [
            'UH Dinas Biasa' => $uh('uh_biasa', 'hari_dinas_biasa', 'rate_dinas_biasa'),
            'UH Biasa 60%' => $uh('uh_biasa_60', 'hari_biasa_60', 'rate_biasa_60'),
            'UH Fullday' => $uh('uh_fullday', 'hari_fullday', 'rate_fullday'),
            'UH Fullboard' => $uh('uh_fullboard', 'hari_fullboard', 'rate_fullboard'),
            'Hotel' => $v('hotel') + $v('penginapan_30'),
            'Peng. Riil' => $v('peng_riil'),
            'Tiket' => $v('tiket'),
            'Uang Representatif' => $v('representatif'),
            'Dukungan Transportasi' => $v('dukungan_transportasi'),
            'Transportasi Darat' => $v('transportasi_darat'),
            'Transportasi Lokal' => $v('transportasi_lokal'),
            'Belanja Bahan' => $v('belanja_bahan'),
            'Honor Narasumber' => $v('honor_narsum'),
        ];
    }

    public function generateRincianBiaya(Agenda $agenda, Pegawai $pegawai)
    {
        $agenda->load(['ppk', 'bendahara']);
        $pivot = $agenda->pegawai()->where('pegawai.id', $pegawai->id)->first()?->pivot;

        $pdf = Pdf::loadView('pdf.rincian-biaya', [
            'agenda' => $agenda,
            'pegawai' => $pegawai,
            'pivot' => $pivot,
            'ppk' => $agenda->ppk,
            'bendahara' => $agenda->bendahara,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("RincianBiaya-{$pegawai->nama}-{$agenda->id}.pdf");
    }

    public function generatePengeluaranRiil(Agenda $agenda, Pegawai $pegawai)
    {
        $agenda->load('ppk');
        $pivot = $agenda->pegawai()->where('pegawai.id', $pegawai->id)->first()?->pivot;

        $pdf = Pdf::loadView('pdf.pengeluaran-riil', [
            'agenda' => $agenda,
            'pegawai' => $pegawai,
            'pivot' => $pivot,
            'ppk' => $agenda->ppk,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("PengeluaranRiil-{$pegawai->nama}-{$agenda->id}.pdf");
    }

    public function generateMergedPdf(Agenda $agenda, Pegawai $pegawai)
    {
        $agenda->load(['ppk', 'bendahara']);
        $pivot = $agenda->pegawai()->where('pegawai.id', $pegawai->id)->first()?->pivot;

        $pdf = Pdf::loadView('pdf.merged', [
            'agenda' => $agenda,
            'pegawai' => $pegawai,
            'pivot' => $pivot,
            'ppk' => $agenda->ppk,
            'bendahara' => $agenda->bendahara,
            'nomorSt' => $this->nomorStUntuk($agenda, $pegawai),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("Merged-{$pegawai->nama}-{$agenda->id}.pdf");
    }

    /**
     * Kompilasi satu PDF dari semua dokumen yang ada di halaman detail agenda, berurutan:
     * Undangan, Surat Tugas, tiap grup (Memorandum + Nominatif PNS / Non PNS), tiap peserta
     * (SPD, Rincian Biaya, Pengeluaran Riil), SPPD Lanjutan, Laporan Kegiatan.
     * Halaman bisa campur potret/lanskap (nominatif lanskap). Butuh paket setasign/fpdi + setasign/fpdf.
     * Dokumen yang belum siap (memo tanpa MAK/nomor, rincian kosong) dilewati; berkas unggahan
     * yang bukan PDF/gambar atau tidak terbaca juga dilewati dan dicatat di akhir proses.
     */
    public function kompilasi(Agenda $agenda)
    {
        if (!class_exists(\setasign\Fpdi\Fpdi::class)) {
            return redirect()->route('agendas.show', $agenda)->with(
                'warning',
                'Kompilasi PDF butuh paket tambahan. Jalankan di server: composer require setasign/fpdf setasign/fpdi'
            );
        }

        @set_time_limit(180);
        @ini_set('memory_limit', '768M');

        $agenda->load(['pegawai', 'dokumenUploads', 'ppk', 'bendahara', 'penanggungJawab']);

        $urut = fn($a, $b) => ($a->urutan ?? PHP_INT_MAX) <=> ($b->urutan ?? PHP_INT_MAX)
            ?: $b->golongan_rank <=> $a->golongan_rank
            ?: $a->nama <=> $b->nama;
        $pegawaiUrut = $agenda->pegawai->sort($urut);

        $berkas = []; // tiap item: ['pdf' => bytes] atau ['gambar' => path-absolut]
        $dilewati = [];

        $unggahan = function (string $kategori) use ($agenda, &$berkas, &$dilewati) {
            $d = $agenda->dokumenUploads->where('kategori', $kategori)->first();
            if (!$d) {
                return;
            }
            $path = \Illuminate\Support\Facades\Storage::disk('public')->path($d->file_path);
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (!is_file($path)) {
                $dilewati[] = (Agenda::KATEGORI_DOKUMEN[$kategori] ?? $kategori) . ' (berkas tidak ditemukan)';
            } elseif ($ext === 'pdf') {
                $berkas[] = ['pdf' => file_get_contents($path), 'nama' => Agenda::KATEGORI_DOKUMEN[$kategori] ?? $kategori];
            } elseif (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                $berkas[] = ['gambar' => $path, 'nama' => Agenda::KATEGORI_DOKUMEN[$kategori] ?? $kategori];
            } else {
                $dilewati[] = (Agenda::KATEGORI_DOKUMEN[$kategori] ?? $kategori) . " (format .{$ext} tidak bisa digabung)";
            }
        };

        $isi = fn($respons) => $respons->getContent();

        $unggahan('undangan');
        $unggahan('surat_tugas');

        foreach ([['pns', 'PNS', 'nomor_memo_pns'], ['non-pns', 'Non PNS', 'nomor_memo_non_pns']] as [$rute, $label, $kolomMemo]) {
            $anggota = $pegawaiUrut->filter(fn($p) => ($p->status_kepegawaian ?? 'PNS') === $label);
            if ($anggota->isEmpty()) {
                continue;
            }
            if (!empty($agenda->mak) && !empty($agenda->{$kolomMemo})) {
                $berkas[] = ['pdf' => $isi($this->memorandumPdf($agenda, $rute)), 'nama' => "Memorandum {$label}"];
            } else {
                $dilewati[] = "Memorandum {$label} (MAK / nomor memo belum diisi)";
            }
            $berkas[] = ['pdf' => $isi($this->generateNominatif($agenda, $rute)), 'nama' => "Nominatif {$label}"];
        }

        foreach ($pegawaiUrut as $p) {
            $pivot = $p->pivot;
            $rincianTerisi = ($pivot->tiket ?? 0) > 0 || ($pivot->lumpsum ?? 0) > 0
                || ($pivot->representatif ?? 0) > 0 || ($pivot->hotel ?? 0) > 0;
            $riilTerisi = ($pivot->peng_riil ?? 0) > 0 || !empty($pivot->peng_riil_detail);
            $nama = $p->nama_gelar ?? $p->nama;

            if (!empty($agenda->nomor_st)) {
                $berkas[] = ['pdf' => $isi($this->generateSpd($agenda, $p)), 'nama' => "SPD {$nama}"];
            } else {
                $dilewati[] = "SPD {$nama} (nomor ST belum diisi)";
            }
            if ($rincianTerisi) {
                $berkas[] = ['pdf' => $isi($this->generateRincianBiaya($agenda, $p)), 'nama' => "Rincian Biaya {$nama}"];
            }
            if ($riilTerisi) {
                $berkas[] = ['pdf' => $isi($this->generatePengeluaranRiil($agenda, $p)), 'nama' => "Pengeluaran Riil {$nama}"];
            }
        }

        $unggahan('sppd_lanjutan');
        $unggahan('laporan_kegiatan');

        $pdf = new \setasign\Fpdi\Fpdi();
        $pdf->SetAutoPageBreak(false);
        $jumlahHalaman = 0;

        foreach ($berkas as $b) {
            try {
                if (isset($b['gambar'])) {
                    $pdf->AddPage('P', 'A4');
                    [$w, $h] = getimagesize($b['gambar']);
                    $skala = min(190 / $w, 277 / $h);
                    $pdf->Image($b['gambar'], 10, 10, $w * $skala, $h * $skala);
                    $jumlahHalaman++;
                    continue;
                }

                $n = $pdf->setSourceFile(\setasign\Fpdi\PdfParser\StreamReader::createByString($b['pdf']));
                for ($i = 1; $i <= $n; $i++) {
                    $tpl = $pdf->importPage($i);
                    $ukuran = $pdf->getTemplateSize($tpl);
                    $pdf->AddPage($ukuran['orientation'], [$ukuran['width'], $ukuran['height']]);
                    $pdf->useTemplate($tpl);
                    $jumlahHalaman++;
                }
            } catch (\Throwable $e) {
                $dilewati[] = ($b['nama'] ?? 'dokumen') . ' (tidak terbaca: ' . \Illuminate\Support\Str::limit($e->getMessage(), 80) . ')';
            }
        }

        if ($jumlahHalaman === 0) {
            return redirect()->route('agendas.show', $agenda)
                ->with('warning', 'Belum ada dokumen yang siap dikompilasi nih. Lengkapi nomor ST, rincian biaya, atau memo dulu, ya.');
        }

        // Catatan di halaman terakhir: dokumen yang tidak ikut masuk, supaya tidak dikira hilang.
        if ($dilewati) {
            $pdf->AddPage('P', 'A4');
            $pdf->SetFont('Helvetica', 'B', 12);
            $pdf->SetXY(15, 15);
            $pdf->Cell(0, 8, 'Catatan: dokumen yang tidak ikut dikompilasi');
            $pdf->SetFont('Helvetica', '', 10);
            $pdf->SetXY(15, 26);
            foreach ($dilewati as $baris) {
                $teks = iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', '- ' . $baris) ?: '- ' . $baris;
                $pdf->MultiCell(180, 6, $teks);
                $pdf->SetX(15);
            }
        }

        $nama = "Kompilasi-Agenda-{$agenda->id}.pdf";

        return response($pdf->Output('S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nama . '"',
        ]);
    }

    /**
     * Nomor ST yang dipakai untuk satu pegawai. Pegawai Eselon I/II
     * (Pegawai::ESELON_ST_KHUSUS) pakai nomor_st_karo, beda dari nomor_st yang
     * dipakai bareng semua peserta lain. Kalau bukan Eselon I/II, atau
     * nomor_st_karo belum diisi, tetap pakai nomor_st biasa.
     * Aturan eselon ini sama dengan AgendaController::ensureNomorStKaroFilled().
     */
    private function nomorStUntuk(Agenda $agenda, Pegawai $pegawai): ?string
    {
        return ($pegawai->butuhStKhusus() && $agenda->nomor_st_karo)
            ? $agenda->nomor_st_karo
            : $agenda->nomor_st;
    }

    private function validateMemoStatus(string $status): void
    {
        abort_unless(in_array($status, ['pns', 'non-pns']), 404);
    }

    /**
     * True kalau tujuan agenda (provinsi atau kab/kota) mengandung kata "jakarta".
     * Dipakai buat milih format PDF khusus Jakarta.
     * Multi-tujuan: format Jakarta hanya kalau SEMUA tujuan Jakarta; ada satu saja tujuan
     * di luar Jakarta -> format biasa.
     */
    /**
     * Peserta nominatif memo gabungan Jakarta: induk + agenda nyusul, urut per agenda,
     * tiap baris diberi keterangan kegiatan + tanggalnya. Juga gabungan komponen biaya.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: array}
     */
    private function pesertaGabunganJakarta(Agenda $agenda, string $statusLabel): array
    {
        $kelompok = $agenda->kelompokJakarta();
        $daftar = collect();

        foreach ($kelompok as $ag) {
            $tgl = $ag->tanggal_mulai ? Carbon::parse($ag->tanggal_mulai)->translatedFormat('d M Y') : '';
            if ($ag->tanggal_selesai && $ag->tanggal_mulai && !Carbon::parse($ag->tanggal_selesai)->isSameDay($ag->tanggal_mulai)) {
                $tgl .= ' s.d. ' . Carbon::parse($ag->tanggal_selesai)->translatedFormat('d M Y');
            }

            $ag->pegawai->where('status_kepegawaian', $statusLabel)
                ->sort(fn($a, $b) => ($a->urutan ?? PHP_INT_MAX) <=> ($b->urutan ?? PHP_INT_MAX)
                    ?: $b->golongan_rank <=> $a->golongan_rank)
                ->each(function ($p) use ($ag, $tgl, $daftar) {
                    $uraian = trim((string) ($p->pivot->keterangan ?? '')) ?: $ag->uraian_kegiatan;
                    $p->setAttribute('ket_gabungan', trim($uraian . ($tgl ? " ({$tgl})" : '')));
                    $daftar->push($p);
                });
        }

        $komponen = $kelompok->flatMap(fn($a) => $a->komponen_biaya ?? [])->unique()->values()->all();

        return [$daftar->values(), $komponen];
    }

    private function isTujuanJakarta(Agenda $agenda): bool
    {
        return $agenda->daftarTujuan()->every(
            fn($leg) => str_contains(strtolower($leg->tujuan ?? ''), 'jakarta')
                || str_contains(strtolower($leg->kota_tujuan ?? ''), 'jakarta')
        );
    }
}