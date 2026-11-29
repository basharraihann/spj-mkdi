<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private array $tabel = ['agendas', 'memo_entries'];

    public function up(): void
    {
        foreach ($this->tabel as $nama) {
            Schema::table($nama, function (Blueprint $t) {
                // Dasar kegiatan: surat disposisi (boleh kosong, mis. agenda tanpa surat)
                $t->foreignId('surat_id')->nullable()->constrained('disposisi_surat')->nullOnDelete();
                // IKU disalin ke sini (bukan dibaca ulang dari surat) supaya laporan lama tidak bergeser
                $t->foreignId('iku_id')->nullable()->constrained('iku')->nullOnDelete();
                $t->boolean('non_iku')->default(false);
                $t->string('iku_alasan')->nullable(); // wajib bila tanpa surat / IKU beda dari surat
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tabel as $nama) {
            Schema::table($nama, function (Blueprint $t) {
                $t->dropConstrainedForeignId('surat_id');
                $t->dropConstrainedForeignId('iku_id');
                $t->dropColumn(['non_iku', 'iku_alasan']);
            });
        }
    }
};
