<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log aktivitas Perjanjian Kinerja (pengganti tombol Duplikat):
 * siapa membuat / mengubah / menghapus PK, kapan, dan bagian apa yang berubah.
 *
 * perjanjian_kinerja_id dibiarkan tetap terisi walau PK-nya dihapus (tanpa foreign key),
 * supaya riwayat hapus masih bisa dibaca. judul = salinan "PK 2026 · Jabatan" saat itu.
 * Hanya MEMBUAT tabel baru.
 */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('perjanjian_kinerja_log')) {
            return;
        }

        Schema::create('perjanjian_kinerja_log', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('perjanjian_kinerja_id')->nullable()->index();
            $t->unsignedBigInteger('unit_id')->nullable()->index();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('aksi', 20); // dibuat | diubah | dihapus
            $t->string('judul')->nullable();
            $t->json('perubahan')->nullable(); // ["Pihak Pertama", "Tabel sasaran & indikator", ...]
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perjanjian_kinerja_log');
    }
};
