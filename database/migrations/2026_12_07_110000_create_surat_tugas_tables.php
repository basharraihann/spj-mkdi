<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('surat_tugas')) {
            Schema::create('surat_tugas', function (Blueprint $t) {
                $t->id();
                $t->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $t->foreignId('disposisi_surat_id')->nullable()->constrained('disposisi_surat')->nullOnDelete();
                $t->string('nomor', 100);
                $t->date('tanggal_surat');
                $t->string('tempat_ttd', 100)->default('Jakarta');
                $t->text('kegiatan');
                $t->text('tempat')->nullable();
                $t->date('tanggal_mulai');
                $t->date('tanggal_selesai')->nullable();
                $t->json('dasar')->nullable();
                $t->string('penandatangan_jabatan', 255);
                $t->string('penandatangan_nama', 150);
                $t->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->index('tanggal_surat');
            });
        }

        if (!Schema::hasTable('surat_tugas_peserta')) {
            Schema::create('surat_tugas_peserta', function (Blueprint $t) {
                $t->id();
                $t->foreignId('surat_tugas_id')->constrained('surat_tugas')->cascadeOnDelete();
                $t->foreignId('pegawai_id')->nullable()->constrained('pegawai')->nullOnDelete();
                $t->string('nama', 150);
                $t->string('nip', 50)->nullable();
                $t->string('golongan', 100)->nullable();
                $t->string('jabatan', 255)->nullable();
                $t->date('tanggal_mulai')->nullable();
                $t->date('tanggal_selesai')->nullable();
                $t->unsignedSmallInteger('urutan')->default(0);
            });
        }

        // Agenda SPJ: dasar kegiatan = surat tugas
        if (Schema::hasTable('agendas') && !Schema::hasColumn('agendas', 'surat_tugas_id')) {
            Schema::table('agendas', function (Blueprint $t) {
                $t->foreignId('surat_tugas_id')->nullable()->constrained('surat_tugas')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('agendas', 'surat_tugas_id')) {
            Schema::table('agendas', function (Blueprint $t) {
                $t->dropConstrainedForeignId('surat_tugas_id');
            });
        }
        Schema::dropIfExists('surat_tugas_peserta');
        Schema::dropIfExists('surat_tugas');
    }
};
