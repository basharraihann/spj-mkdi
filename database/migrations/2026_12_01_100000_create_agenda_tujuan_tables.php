<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Satu ST (agenda) bisa ke lebih dari satu daerah.
     *
     * - agenda_tujuan         : daftar tujuan ("leg") per agenda. HANYA terisi kalau agenda punya
     *                           2+ tujuan. Agenda satu tujuan tetap memakai kolom lama di `agendas`
     *                           (tujuan, kota_tujuan, tanggal_mulai, tanggal_selesai), jadi tidak ada
     *                           data lama yang perlu dimigrasi.
     * - agenda_tujuan_pegawai : peserta mana ikut tujuan mana + rincian uang harian per tujuan
     *                           (nama kolom sama dengan pivot agenda_pegawai).
     *
     * Untuk agenda multi-tujuan, `agendas.tujuan/kota_tujuan` = tujuan pertama dan
     * `agendas.tanggal_mulai/selesai` = rentang terawal s.d. terakhir (diisi otomatis oleh controller).
     */
    public function up(): void
    {
        Schema::create('agenda_tujuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agenda_id')->constrained('agendas')->cascadeOnDelete();
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->string('tujuan'); // provinsi (dipakai untuk patok rate SBM)
            $table->string('kota_tujuan')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->timestamps();

            $table->index(['agenda_id', 'urutan']);
        });

        Schema::create('agenda_tujuan_pegawai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agenda_tujuan_id')->constrained('agenda_tujuan')->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();

            foreach (['dinas_biasa', 'biasa_60', 'fullday', 'fullboard'] as $jenis) {
                $table->unsignedSmallInteger("hari_{$jenis}")->default(0);
                $table->unsignedInteger("rate_{$jenis}")->default(0);
            }
            $table->unsignedBigInteger('lumpsum')->default(0);
            $table->timestamps();

            $table->unique(['agenda_tujuan_id', 'pegawai_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_tujuan_pegawai');
        Schema::dropIfExists('agenda_tujuan');
    }
};
