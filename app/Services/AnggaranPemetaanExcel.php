<?php

namespace App\Services;

use App\Models\AnggaranPemetaan;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use RuntimeException;

/**
 * Template Excel pemetaan RO -> Unit, dibaca dari FA Detail yang aktif.
 *
 * Sheet "Pemetaan": SATU BARIS PER KODE FA (Kegiatan, RO, Komponen, SubKomponen terisi semua, lengkap dengan
 * uraian dan pagu), Unit Kerja / Induk terisi dari pemetaan sekarang (kuning + kosong = belum dipetakan).
 * Pemetaan hanya diubah lewat unggah file ini; tidak ada form tambah / ubah / hapus.
 *
 * Saat unggah, tiap baris dicocokkan dengan aturan yang sudah ada (urutan spesifik sama dengan
 * AnggaranUnitResolver). Kalau unit-nya sudah sama, tidak dibuat aturan baru; kalau beda, dibuat aturan
 * pada tingkat paling spesifik baris itu (SubKomponen, atau Komponen, atau Kegiatan + RO).
 */
class AnggaranPemetaanExcel
{
    public const HEADER = ['Kegiatan', 'RO', 'Komponen', 'SubKomponen', 'Unit Kerja', 'Induk'];

    private static function n($v): string
    {
        return strtoupper(trim((string) $v));
    }

    /** Kunci aturan: keg|ro|komp|sub (kosong = ''). */
    private static function kunci(string $keg, string $ro, string $komp, string $sub): string
    {
        return "$keg|$ro|$komp|$sub";
    }

    /**
     * Kunci aturan yang menangani kode FA ini (urutan spesifik sama dengan AnggaranUnitResolver), atau null.
     *
     * @param  array<string, mixed>  $set  kunci aturan => apa saja (hanya key yang dipakai)
     */
    private static function penangan(array $set, string $keg, string $ro, string $komp, string $sub): ?string
    {
        $c = [];
        if ($sub !== '') {
            $c[] = self::kunci($keg, $ro, '', $sub);
            $c[] = self::kunci('', $ro, '', $sub);
        }
        if ($komp !== '') {
            $c[] = self::kunci($keg, $ro, $komp, '');
            $c[] = self::kunci('', $ro, $komp, '');
        }
        $c[] = self::kunci($keg, $ro, '', '');
        $c[] = self::kunci('', $ro, '', '');
        foreach ($c as $k) {
            if (array_key_exists($k, $set)) {
                return $k;
            }
        }
        return null;
    }

    /** Level paling spesifik sebuah baris -> kunci aturan yang akan disimpan. */
    private static function kunciBaris(string $keg, string $ro, string $komp, string $sub): string
    {
        if ($sub !== '') {
            return self::kunci($keg, $ro, '', $sub);
        }
        if ($komp !== '') {
            return self::kunci($keg, $ro, $komp, '');
        }
        return self::kunci($keg, $ro, '', '');
    }

    /**
     * @param  iterable<object|array>  $itemFa  baris FA: keg_kode, ro_kode, ro_uraian, komp_kode, komp_uraian, sub_kode, sub_uraian, pagu
     *                                          (boleh banyak baris per kode; dijumlahkan, urutan kemunculan dipertahankan)
     */
    public function buatTemplate(iterable $itemFa = []): Spreadsheet
    {
        // 1) Gabungkan item FA per (keg, ro, komp, sub)
        $fa = [];
        foreach ($itemFa as $it) {
            $it = (array) $it;
            $keg = self::n($it['keg_kode'] ?? '');
            $ro = self::n($it['ro_kode'] ?? '');
            $komp = self::n($it['komp_kode'] ?? '');
            $sub = self::n($it['sub_kode'] ?? '');
            if ($ro === '') {
                continue; // baris FA tanpa kode RO (data rusak / belum terbaca) tidak dipakai
            }
            $k = self::kunci($keg, $ro, $komp, $sub);
            $fa[$k] ??= ['keg' => $keg, 'ro' => $ro, 'komp' => $komp, 'sub' => $sub];
        }

        $aturan = AnggaranPemetaan::all()->keyBy(fn($m) => self::kunci(self::n($m->keg_kode), self::n($m->ro_kode), self::n($m->komp_kode), self::n($m->sub_kode)));
        $set = $aturan->all();

        // 2) Susun baris: kode FA + unit yang berlaku sekarang
        $baris = [];
        foreach ($fa as $f) {
            $kp = self::penangan($set, $f['keg'], $f['ro'], $f['komp'], $f['sub']);
            $m = $kp ? $aturan[$kp] : null;
            $baris[] = [$f['keg'], $f['ro'], $f['komp'], $f['sub'], $m?->unit ?? '', $m ? ($m->induk ?: $m->unit) : ''];
        }
        // Belum ada FA aktif: tampilkan aturan yang ada saja supaya template tetap bisa dipakai
        if (!$baris) {
            foreach ($aturan->sortBy(fn($m) => [self::n($m->unit), $m->keg_kode, $m->ro_kode, $m->komp_kode, $m->sub_kode]) as $m) {
                $baris[] = [$m->keg_kode, $m->ro_kode, $m->komp_kode, $m->sub_kode, $m->unit, $m->induk ?: $m->unit];
            }
        }
        if (!$baris) {
            $baris[] = ['CL.7458', 'ABR.001', '051', '051.0A', 'Asdep 1 D1', 'D1'];
            $baris[] = ['CL.7458', 'EBA.962', '962', '962.0A', 'BIRO UHM', ''];
        }

        // 3) Tulis sheet
        $xls = new Spreadsheet();
        $ws = $xls->getActiveSheet()->setTitle('Pemetaan');
        foreach (self::HEADER as $i => $h) {
            $ws->setCellValue([$i + 1, 1], $h);
        }
        $ws->getStyle('A1:F1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2563EB']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $ws->freezePane('A2');
        $ws->getStyle('A:F')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        $r = 2;
        foreach ($baris as $b) {
            foreach ($b as $c => $v) {
                if ($v !== '' && $v !== null) {
                    $ws->setCellValueExplicit([$c + 1, $r], (string) $v, DataType::TYPE_STRING);
                }
            }
            if (($b[4] ?? '') === '') {
                $ws->getStyle("A{$r}:F{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF9C3');
            }
            $r++;
        }
        $akhir = max(2, $r - 1);
        foreach (['A' => 14, 'B' => 13, 'C' => 12, 'D' => 14, 'E' => 28, 'F' => 10] as $kol => $lebar) {
            $ws->getColumnDimension($kol)->setWidth($lebar);
        }
        $ws->getStyle("A1:F{$akhir}")->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setRGB('94A3B8');
        $ws->setAutoFilter("A1:F{$akhir}");

        $info = $xls->createSheet()->setTitle('Petunjuk');
        $teks = [
            'Cara memakai template pemetaan unit',
            '',
            '1. Sheet "Pemetaan" berisi semua kode di FA Detail (satu baris per SubKomponen): Kegiatan, RO, Komponen, SubKomponen.',
            '2. Kolom Unit Kerja / Induk sudah terisi sesuai pemetaan sekarang. Ubah yang perlu diganti.',
            '3. Baris kuning = kode FA yang belum punya unit. Isi kolom "Unit Kerja"-nya.',
            '4. Simpan sebagai .xlsx, lalu unggah di menu Pemetaan Unit.',
            '',
            'Kolom:',
            '- Kegiatan, RO, Komponen, SubKomponen: kode dari FA Detail. Jangan diubah (kecuali menambah baris baru).',
            '- Unit Kerja (wajib): mis. Asdep 1 D1, BIRO UHM. Baris tanpa Unit Kerja dilewati.',
            '- Induk (opsional): mis. D1. Kosong = otomatis dari akhiran nama unit (D1-D4), atau unit itu sendiri. Di template, unit tanpa D1-D4 diisi induk = nama unitnya sendiri.',
            '',
            'Cara kerja unggah:',
            '- Baris yang unitnya sama dengan pemetaan sekarang tidak membuat aturan baru.',
            '- Baris yang unitnya berbeda dibuat sebagai aturan di tingkat paling rinci baris itu (SubKomponen, atau Komponen, atau Kegiatan + RO).',
            '- Aturan paling spesifik menang: SubKomponen, lalu Komponen, lalu Kegiatan + RO, lalu RO saja.',
            '- Mode "Perbarui saja" tidak menghapus apa pun. Mode "Perbarui + hapus aturan yang tidak terpakai" juga menghapus aturan lama',
            '  yang tidak dipakai oleh satu pun baris di file ini (mis. aturan untuk kode yang sudah tidak ada di FA).',
            'Jangan ubah judul kolom di baris pertama. Template dibuat dari FA Detail yang aktif di Realisasi Anggaran: unggah FA terbaru di sana dulu.',
        ];
        foreach ($teks as $i => $t) {
            $info->setCellValue([1, $i + 1], $t);
        }
        $info->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $info->getColumnDimension('A')->setWidth(130);
        $xls->setActiveSheetIndex(0);

        return $xls;
    }

    /**
     * Baca file lalu terapkan.
     *
     * @param  bool  $hapusTakTerpakai  true = hapus juga aturan yang tidak dipakai satu pun baris di file
     * @return array{baru:int, diubah:int, sama:int, dihapus:int, dilewati:int}
     */
    public function terapkan(string $path, bool $hapusTakTerpakai): array
    {
        $baca = IOFactory::createReaderForFile($path);
        $baca->setReadDataOnly(true);
        $book = $baca->load($path);
        $sheet = $book->getSheetByName('Pemetaan') ?? $book->getSheet(0);
        $rows = $sheet->toArray(null, true, true, false);

        $peta = null;
        $mulai = 0;
        foreach (array_slice($rows, 0, 10, true) as $i => $row) {
            $kandidat = [];
            foreach ($row as $c => $v) {
                $kandidat[$this->kunciJudul((string) $v)] = $c;
            }
            if (isset($kandidat['ro'], $kandidat['unit'])) {
                $peta = $kandidat;
                $mulai = $i + 1;
                break;
            }
        }
        if (!$peta) {
            throw new RuntimeException('Judul kolomnya nggak ketemu. Pakai template dari tombol "Unduh template" dan jangan ubah baris judulnya, ya.');
        }

        $ambil = fn(array $row, string $k) => isset($peta[$k]) ? trim((string) ($row[$peta[$k]] ?? '')) : '';

        $baris = [];   // kunci baris => data (baris yang sama dua kali: yang terakhir menang)
        $galat = [];
        $dilewati = 0;
        for ($i = $mulai; $i < count($rows); $i++) {
            $row = $rows[$i];
            $no = $i + 1;
            $keg = self::n($ambil($row, 'kegiatan'));
            $ro = self::n($ambil($row, 'ro'));
            $komp = self::n($ambil($row, 'komponen'));
            $sub = self::n($ambil($row, 'subkomponen'));
            $unit = $ambil($row, 'unit');
            $induk = $ambil($row, 'induk');

            if ($keg . $ro . $komp . $sub . $unit . $induk === '') {
                continue;
            }
            if ($unit === '') {
                $dilewati++;
                continue;
            }
            if ($ro === '') {
                $galat[] = "Baris {$no}: kolom RO kosong.";
                continue;
            }
            if (mb_strlen($unit) > 50 || mb_strlen($ro) > 30 || mb_strlen($keg) > 30 || mb_strlen($komp) > 30 || mb_strlen($sub) > 30 || mb_strlen($induk) > 50) {
                $galat[] = "Baris {$no}: ada isian yang terlalu panjang.";
                continue;
            }
            if ($induk === '') {
                $induk = preg_match('/\b(D[1-4])$/i', $unit, $m) ? strtoupper($m[1]) : '';
            }
            if (strcasecmp($induk, $unit) === 0) {
                $induk = ''; // induk = unit itu sendiri: disimpan kosong (artinya sama)
            }

            // Kode FA lengkap (untuk pencocokan) + aturan yang akan disimpan (tingkat paling rinci)
            $baris[self::kunci($keg, $ro, $komp, $sub)] = [
                'fa' => [$keg, $ro, $komp, $sub],
                'kunci' => self::kunciBaris($keg, $ro, $komp, $sub),
                'unit' => $unit, 'induk' => $induk,
            ];
        }

        if ($galat) {
            throw new RuntimeException("File belum diterapkan, masih ada yang salah nih:\n" . implode("\n", array_slice($galat, 0, 8)) . (count($galat) > 8 ? "\n… dan " . (count($galat) - 8) . ' lainnya.' : ''));
        }
        if (!$baris) {
            throw new RuntimeException('Belum ada baris pemetaan yang terisi di file ini (kolom RO dan Unit Kerja harus diisi, ya).');
        }

        return DB::transaction(function () use ($baris, $hapusTakTerpakai, $dilewati) {
            $baru = $diubah = $sama = 0;
            $adaSekarang = AnggaranPemetaan::all()->keyBy(fn($m) => self::kunci(self::n($m->keg_kode), self::n($m->ro_kode), self::n($m->komp_kode), self::n($m->sub_kode)));
            $awal = $adaSekarang->all(); // pencocokan memakai aturan di awal supaya hasilnya tidak bergantung urutan baris

            foreach ($baris as $b) {
                $induk = $b['induk'] !== '' ? $b['induk'] : null;
                $persis = $adaSekarang->get($b['kunci']);

                if ($persis) {
                    if ($persis->unit === $b['unit'] && ($persis->induk ?: null) === $induk) {
                        $sama++;
                    } else {
                        $persis->update(['unit' => $b['unit'], 'induk' => $induk, 'sub_unit' => null]);
                        $diubah++;
                    }
                    continue;
                }

                // Belum ada aturan persis: kalau aturan yang berlaku sekarang sudah memberi unit yang sama, tidak perlu aturan baru
                $kp = self::penangan($awal, ...$b['fa']);
                $efektif = $kp ? $awal[$kp] : null;
                if ($efektif && $efektif->unit === $b['unit'] && ($induk === null || ($efektif->induk ?: null) === $induk)) {
                    $sama++;
                    continue;
                }

                [$keg, $ro, $komp, $sub] = explode('|', $b['kunci']);
                $adaSekarang[$b['kunci']] = AnggaranPemetaan::create([
                    'keg_kode' => $keg, 'ro_kode' => $ro, 'komp_kode' => $komp, 'sub_kode' => $sub,
                    'unit' => $b['unit'], 'induk' => $induk, 'sub_unit' => null,
                ]);
                $baru++;
            }

            $dihapus = 0;
            if ($hapusTakTerpakai) {
                $terpakai = [];
                $set = $adaSekarang->all();
                foreach ($baris as $b) {
                    if ($kp = self::penangan($set, ...$b['fa'])) {
                        $terpakai[$kp] = true;
                    }
                }
                $dihapus = AnggaranPemetaan::whereIn('id', $adaSekarang->filter(fn($m, $k) => !isset($terpakai[$k]))->pluck('id')->all())->delete();
            }

            return ['baru' => $baru, 'diubah' => $diubah, 'sama' => $sama, 'dihapus' => $dihapus, 'dilewati' => $dilewati];
        });
    }

    /** "Sub Komponen", "SUBKOMPONEN", "Unit Kerja" -> kunci seragam. */
    private function kunciJudul(string $v): string
    {
        $k = preg_replace('/[^a-z]/', '', strtolower($v));

        return match ($k) {
            'kegiatan', 'keg' => 'kegiatan',
            'ro' => 'ro',
            'komponen', 'komp' => 'komponen',
            'subkomponen', 'sub', 'subkomp' => 'subkomponen',
            'unit', 'unitkerja' => 'unit',
            'induk' => 'induk',
            default => $k,
        };
    }
}
