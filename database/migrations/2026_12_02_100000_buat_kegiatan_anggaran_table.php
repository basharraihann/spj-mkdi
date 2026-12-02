<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master Kegiatan & Anggaran per unit per tahun (tabel "Kegiatan / Anggaran" di Perjanjian Kinerja).
 * Diisi oleh IkuTahun2026Seeder dan dipakai form Perjanjian Kinerja (tombol "Ambil").
 * Hanya menambah tabel baru; tabel lain tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kegiatan_anggaran')) {
            return;
        }

        Schema::create('kegiatan_anggaran', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('tahun');
            $t->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->text('uraian');
            $t->unsignedBigInteger('anggaran')->default(0);
            $t->boolean('aktif')->default(true);
            $t->timestamps();

            $t->unique(['tahun', 'unit_id', 'urutan'], 'keg_tahun_unit_urutan_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kegiatan_anggaran');
    }
};
