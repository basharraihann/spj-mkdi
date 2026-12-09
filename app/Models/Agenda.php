<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToUnit;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class Agenda extends Model
{
    use BelongsToUnit;

    protected $guarded = [];
    /**
     * Daftar kategori dokumen pendukung yang wajib diupload per agenda.
     * Dipakai bersama oleh AgendaController (index & dokumenForm) dan view.
     */
    public const KATEGORI_DOKUMEN = [
        'undangan' => 'Undangan',
        'surat_tugas' => 'Surat Tugas',
        'sppd_lanjutan' => 'SPPD Lanjutan',
        'laporan_kegiatan' => 'Laporan Kegiatan',
    ];

    /**
     * Pasangan kolom hari/rate tiap jenis uang harian (sama dengan UH_FIELD_MAP di AgendaController).
     * Dipakai model & PDF supaya rincian UH satu agenda satu tujuan dan multi-tujuan dibaca lewat satu jalur.
     */
    public const UH_FIELDS = [
        'uh_biasa' => ['hari' => 'hari_dinas_biasa', 'rate' => 'rate_dinas_biasa', 'label' => 'Uang Harian Dinas Biasa'],
        'uh_biasa_60' => ['hari' => 'hari_biasa_60', 'rate' => 'rate_biasa_60', 'label' => 'Uang Harian Dinas Biasa 60%'],
        'uh_fullday' => ['hari' => 'hari_fullday', 'rate' => 'rate_fullday', 'label' => 'Uang Harian Fullday'],
        'uh_fullboard' => ['hari' => 'hari_fullboard', 'rate' => 'rate_fullboard', 'label' => 'Uang Harian FullBoard'],
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        // Komponen biaya & jenis uang harian yang dipilih utk agenda ini (step "Buat Agenda")
        'komponen_biaya' => 'array',
        'jenis_uang_harian' => 'array',
        'anggaran_at' => 'datetime',
        'is_legacy' => 'boolean',
        'jakarta_dikunci_at' => 'datetime',
        'anggaran_sebelum_gabung' => 'array',
    ];

    public function pegawai()
    {
        return $this->belongsToMany(Pegawai::class, 'agenda_pegawai')
            ->withPivot([
                'tiket',
                'dukungan_transportasi',
                'transportasi_darat',
                'transportasi_lokal',
                'peng_riil',
                'peng_riil_mode',
                'peng_riil_rate_id',
                // Detail multi-entry Peng. Riil (JSON array), sumber kebenaran tiap
                // baris entry — lihat migration add_peng_riil_detail dan
                // AgendaController@pesertaStore untuk cara ngisi/parsing-nya.
                'peng_riil_detail',
                'hotel',
                'penginapan_30',
                'lumpsum',
                'hari_dinas_biasa',
                'rate_dinas_biasa',
                'hari_biasa_60',
                'rate_biasa_60',
                'hari_fullday',
                'rate_fullday',
                'hari_fullboard',
                'rate_fullboard',
                'representatif',
                'belanja_bahan',
                'honor_narsum',
                'tanggal_mulai',
                'tanggal_selesai',
            ])->withTimestamps();
    }

    public function dokumenUploads()
    {
        return $this->hasMany(DokumenUpload::class);
    }

    public function dokumen(string $kategori)
    {
        return $this->dokumenUploads->where('kategori', $kategori)->first();
    }

    public function ppk()
    {
        return $this->belongsTo(Pegawai::class, 'ppk_id');
    }

    public function bendahara()
    {
        return $this->belongsTo(Pegawai::class, 'bendahara_id');
    }

    public function penanggungJawab()
    {
        return $this->belongsTo(Pegawai::class, 'penanggung_jawab_id');
    }

    public function petugasVerifikasi()
    {
        return $this->belongsTo(Pegawai::class, 'petugas_verifikasi_id');
    }

    /**
     * PIC (Person In Charge) yang membuat/mengurus agenda ini — beda dari
     * penanggungJawab() (Penanggung Jawab Kegiatan) yang muncul di SPD/nominatif.
     */
    public function pic()
    {
        return $this->belongsTo(Pegawai::class, 'pic_id');
    }

    // ==================== Multi-tujuan (satu ST ke lebih dari satu daerah) ====================

    /** Tujuan tersimpan (hanya ada kalau agenda punya 2+ tujuan). */
    public function tujuanList()
    {
        return $this->hasMany(AgendaTujuan::class)->orderBy('urutan');
    }

    /**
     * Semua tujuan agenda, berurutan. Agenda satu tujuan (bentuk lama) mengembalikan satu leg
     * "virtual" yang dibuat dari kolom agenda, jadi pemanggil tidak perlu membedakan dua bentuk.
     */
    public function daftarTujuan(): Collection
    {
        $this->loadMissing('tujuanList');

        if ($this->tujuanList->isNotEmpty()) {
            return $this->tujuanList;
        }

        return collect([new AgendaTujuan([
            'agenda_id' => $this->id,
            'urutan' => 1,
            'tujuan' => $this->tujuan,
            'kota_tujuan' => $this->kota_tujuan,
            'tanggal_mulai' => $this->tanggal_mulai,
            'tanggal_selesai' => $this->tanggal_selesai,
        ])]);
    }

    public function multiTujuan(): bool
    {
        return $this->daftarTujuan()->count() > 1;
    }

    /**
     * Tujuan yang diikuti seorang peserta. Kalau belum ada pengaturan sama sekali, dianggap ikut semua.
     *
     * @param  Pegawai|int  $pegawai
     */
    public function tujuanUntuk($pegawai): Collection
    {
        $legs = $this->daftarTujuan();
        if ($legs->count() < 2) {
            return $legs;
        }

        $this->loadMissing('tujuanList.pegawai');
        $id = is_object($pegawai) ? $pegawai->id : (int) $pegawai;

        $ikut = $legs->filter(fn($leg) => $leg->pegawai->contains('id', $id))->values();

        return $ikut->isNotEmpty() ? $ikut : $legs;
    }

    /** "A", "A dan B", atau "A, B, dan C". */
    public static function gabung(array $items): string
    {
        $items = array_values(array_filter($items, fn($v) => $v !== null && $v !== ''));
        $n = count($items);

        if ($n <= 1) {
            return $items[0] ?? '';
        }
        if ($n === 2) {
            return $items[0] . ' dan ' . $items[1];
        }

        return implode(', ', array_slice($items, 0, -1)) . ', dan ' . end($items);
    }

    /** "04 November 2026", "04 s.d 05 November 2026", atau "30 November s.d 02 Desember 2026". */
    public static function rentang($mulai, $selesai): string
    {
        $m = Carbon::parse($mulai);
        $s = Carbon::parse($selesai);

        if ($m->isSameDay($s)) {
            return $m->translatedFormat('d F Y');
        }
        if ($m->isSameMonth($s)) {
            return $m->translatedFormat('d') . ' s.d ' . $s->translatedFormat('d F Y');
        }
        if ($m->isSameYear($s)) {
            return $m->translatedFormat('d F') . ' s.d ' . $s->translatedFormat('d F Y');
        }

        return $m->translatedFormat('d F Y') . ' s.d ' . $s->translatedFormat('d F Y');
    }

    /** Teks kolom Tujuan di nominatif: "Bandung, Jawa Barat dan Surabaya, Jawa Timur". */
    public function tujuanTampilUntuk($pegawai): string
    {
        return self::gabung($this->tujuanUntuk($pegawai)->map(fn($leg) => $leg->label())->all());
    }

    /** Teks kolom Tanggal di nominatif: "04 s.d 05 November 2026 (Bandung) dan 06 s.d 07 November 2026 (Surabaya)". */
    public function tanggalTampilUntuk($pegawai): string
    {
        return self::gabung($this->tujuanUntuk($pegawai)->map(
            fn($leg) => self::rentang($leg->tanggal_mulai, $leg->tanggal_selesai) . ' (' . $leg->namaSingkat() . ')'
        )->all());
    }

    /** Satu kalimat: "04 s.d 05 November 2026 Bandung dan 06 s.d 07 November 2026 Surabaya". */
    public function tujuanTanggalUntuk($pegawai = null): string
    {
        $legs = $pegawai ? $this->tujuanUntuk($pegawai) : $this->daftarTujuan();

        return self::gabung($legs->map(
            fn($leg) => self::rentang($leg->tanggal_mulai, $leg->tanggal_selesai) . ' ' . $leg->namaSingkat()
        )->all());
    }

    /** Tujuan saja, tanpa tanggal: "Bandung dan Surabaya". */
    public function tujuanGabungan(): string
    {
        return self::gabung($this->daftarTujuan()->map(fn($leg) => $leg->namaSingkat())->all());
    }

    /** Lama dinas peserta = jumlah hari semua tujuan yang diikuti (hari di antara tujuan tidak dihitung). */
    public function lamaHariUntuk($pegawai): int
    {
        return (int) $this->tujuanUntuk($pegawai)->sum(fn($leg) => $leg->lamaHari());
    }

    /**
     * Rincian uang harian satu peserta per jenis UH, satu entri per tujuan.
     * Agenda satu tujuan membaca pivot agenda_pegawai (cara lama); multi-tujuan membaca pivot tiap tujuan.
     *
     * @param  Pegawai|int  $pegawai
     * @return array<string, list<array{leg: ?AgendaTujuan, hari: int, rate: int}>>
     */
    public function uhDetail($pegawai): array
    {
        $id = is_object($pegawai) ? $pegawai->id : (int) $pegawai;
        $out = [];

        if (!$this->multiTujuan()) {
            $pivot = (is_object($pegawai) ? ($pegawai->pivot ?? null) : null)
                ?? $this->pegawai->firstWhere('id', $id)?->pivot;

            foreach (self::UH_FIELDS as $key => $f) {
                $out[$key][] = [
                    'leg' => null,
                    'hari' => (int) ($pivot->{$f['hari']} ?? 0),
                    'rate' => (int) ($pivot->{$f['rate']} ?? 0),
                ];
            }

            return $out;
        }

        foreach ($this->tujuanUntuk($id) as $leg) {
            $pivot = $leg->pegawai->firstWhere('id', $id)?->pivot;

            foreach (self::UH_FIELDS as $key => $f) {
                $out[$key][] = [
                    'leg' => $leg,
                    'hari' => (int) ($pivot->{$f['hari']} ?? 0),
                    'rate' => (int) ($pivot->{$f['rate']} ?? 0),
                ];
            }
        }

        return $out;
    }

    public function getTotalBiayaAttribute()
    {
        return $this->pegawai->sum(fn($p) => $this->hitungBiaya($p));
    }

    /** Biaya satu peserta (pegawai dari relasi pegawai, dengan pivot). Dipakai rekap perdin per pegawai. */
    public function biayaPeserta($p): float
    {
        return (float) $this->hitungBiaya($p);
    }

    protected function hitungBiaya($p)
    {
        // Lumpsum = jumlah dari semua pasang hari x rate yang aktif (4 jenis UH).
        // Kolom `lumpsum` di pivot sudah berisi total itu (pesertaStore menyimpannya), dan untuk agenda
        // multi-tujuan itulah satu-satunya sumber (hari x rate-nya disimpan per tujuan, bukan di pivot ini).
        // Data lama yang kolom lumpsum-nya belum terisi dihitung dari pasang hari x rate seperti dulu.
        $lumpsum = (float) ($p->pivot->lumpsum ?? 0);
        if ($lumpsum <= 0) {
            $lumpsum = ($p->pivot->hari_dinas_biasa ?? 0) * ($p->pivot->rate_dinas_biasa ?? 0)
                + ($p->pivot->hari_biasa_60 ?? 0) * ($p->pivot->rate_biasa_60 ?? 0)
                + ($p->pivot->hari_fullday ?? 0) * ($p->pivot->rate_fullday ?? 0)
                + ($p->pivot->hari_fullboard ?? 0) * ($p->pivot->rate_fullboard ?? 0);
        }

        return ($p->pivot->tiket ?? 0)
            + ($p->pivot->dukungan_transportasi ?? 0)
            + ($p->pivot->transportasi_darat ?? 0)
            + ($p->pivot->transportasi_lokal ?? 0)
            + ($p->pivot->peng_riil ?? 0)
            + ($p->pivot->hotel ?? 0)
            + ($p->pivot->penginapan_30 ?? 0)
            + $lumpsum
            + ($p->pivot->representatif ?? 0)
            + ($p->pivot->belanja_bahan ?? 0)
            + ($p->pivot->honor_narsum ?? 0);
    }

    // ===== Perdin Jakarta: memo gabungan =====
    // Agenda Jakarta yang "nyusul" (induk_jakarta_id terisi) tidak punya memo sendiri: peserta dan
    // biayanya ikut nominatif + memo agenda induk. SPD, ST, rincian biaya tetap per agenda.

    public function anakJakarta()
    {
        // Tanpa scope unit: Keuangan (lintas unit) tetap harus menjumlah agenda nyusul milik unit lain
        return $this->hasMany(Agenda::class, 'induk_jakarta_id')->withoutGlobalScope('unit')
            ->orderBy('tanggal_mulai')->orderBy('id');
    }

    public function indukJakarta()
    {
        return $this->belongsTo(Agenda::class, 'induk_jakarta_id')->withoutGlobalScope('unit');
    }

    /** Kolom anggaran yang ikut agenda induk selama agenda Jakarta ada di memo gabungan. */
    public const KOLOM_ANGGARAN_GABUNGAN = [
        'mak', 'kode_giat', 'uraian_giat', 'kode_komponen', 'uraian_komponen', 'kode_akun_ap', 'uraian_akun_ap',
        'kode_belanja', 'uraian_belanja', 'akun', 'klasifikasi', 'tipe_pembayaran', 'petugas_verifikasi_id', 'anggaran_at',
    ];

    public function isJakarta(): bool
    {
        return ($this->jenis_perdin ?? 'luar_kota') === 'jakarta';
    }

    /** Agenda ini induk memo gabungan Jakarta yang sudah punya agenda nyusul. */
    public function adaGabunganJakarta(): bool
    {
        return $this->isJakarta() && !$this->induk_jakarta_id && $this->anakJakarta->isNotEmpty();
    }

    /** Induk + agenda nyusul (urut tanggal). Untuk agenda biasa: hanya dirinya. */
    public function kelompokJakarta(): Collection
    {
        if (!$this->isJakarta() || $this->induk_jakarta_id) {
            return collect([$this]);
        }

        return collect([$this])->merge($this->anakJakarta->load('pegawai'));
    }

    /** Memo gabungan masih bisa ditambah agenda nyusul: belum dikunci dan memonya belum dikirim. */
    public function gabunganJakartaTerbuka(): bool
    {
        if (!$this->isJakarta() || $this->induk_jakarta_id || $this->jakarta_dikunci_at) {
            return false;
        }

        foreach (['pns' => 'status_pns', 'non_pns' => 'status_non_pns'] as $s => $kolomStatus) {
            if (!filled($this->{'nomor_memo_' . $s})) {
                continue;
            }
            if (($this->{$kolomStatus} ?: 'outstanding') !== 'outstanding') {
                return false;
            }
            if (!in_array(\App\Services\MemoTahapService::tahapSaatIni("agenda-{$this->id}-{$s}"), ['draft', 'dikembalikan'], true)) {
                return false;
            }
        }

        return filled($this->nomor_memo_pns) || filled($this->nomor_memo_non_pns);
    }

    /** Biaya peserta berstatus tertentu di agenda ini saja (tanpa agenda nyusul). */
    public function biayaSendiri(string $statusLabel): float
    {
        return (float) $this->pegawai
            ->where('status_kepegawaian', $statusLabel)
            ->sum(fn($p) => $this->hitungBiaya($p));
    }

    /** Untuk memo: induk Jakarta menjumlah biaya agenda nyusulnya juga. */
    private function biayaMemo(string $statusLabel): float
    {
        $total = $this->biayaSendiri($statusLabel);

        if ($this->isJakarta() && !$this->induk_jakarta_id && $this->exists) {
            foreach ($this->anakJakarta as $anak) {
                $total += $anak->biayaSendiri($statusLabel);
            }
        }

        return $total;
    }

    public function getBiayaAsnAttribute()
    {
        return $this->biayaMemo('PNS');
    }

    public function getBiayaNonAsnAttribute()
    {
        return $this->biayaMemo('Non PNS');
    }

    public function rincianTransfer(string $statusLabel)
    {
        $gabungan = $this->adaGabunganJakarta();

        return $this->kelompokJakarta()->flatMap(fn(Agenda $a) => $a->pegawai
            ->where('status_kepegawaian', $statusLabel)
            ->map(fn($p) => [
                'nama' => $p->nama,
                'keterangan' => 'Perjalanan Dinas ke ' . $a->tujuan
                    . ($gabungan ? ' (' . $a->tanggal_mulai?->translatedFormat('d M Y') . ')' : ''),
                'total_bersih' => $a->hitungBiaya($p),
            ]))
            ->values();
    }
}