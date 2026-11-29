<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Sasaran Kegiatan (SK): induk dari IKU, per tahun
        Schema::create('sasaran_kegiatan', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('tahun');
            $t->string('kode', 20);               // SK.1, SK.2, ...
            $t->text('nama');
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->boolean('aktif')->default(true);
            $t->timestamps();

            $t->unique(['tahun', 'kode']);
        });

        // Indikator Kinerja (IKU) di bawah SK
        Schema::create('iku', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sasaran_id')->constrained('sasaran_kegiatan')->cascadeOnDelete();
            $t->unsignedSmallInteger('tahun');
            $t->unsignedSmallInteger('nomor');     // IKU 1, 2, ...
            $t->text('nama');
            $t->string('target', 50)->nullable();  // teks: "100%", "B", "80%"
            $t->unsignedSmallInteger('urutan')->default(0);
            $t->boolean('aktif')->default(true);
            $t->timestamps();

            $t->unique(['tahun', 'nomor']);
            $t->index('sasaran_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iku');
        Schema::dropIfExists('sasaran_kegiatan');
    }
};
