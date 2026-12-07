<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Aman dijalankan ulang: kolom / foreign key yang sudah ada dilewati.
        if (!Schema::hasColumn('agendas', 'surat_tugas_id')) {
            Schema::table('agendas', function (Blueprint $t) {
                $t->unsignedBigInteger('surat_tugas_id')->nullable()->after('surat_id');
            });
        }

        try {
            Schema::table('agendas', function (Blueprint $t) {
                $t->foreign('surat_tugas_id')->references('id')->on('surat_tugas')->nullOnDelete();
            });
        } catch (\Throwable $e) {
            // foreign key sudah ada
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('agendas', 'surat_tugas_id')) {
            try {
                Schema::table('agendas', fn(Blueprint $t) => $t->dropForeign(['surat_tugas_id']));
            } catch (\Throwable $e) {
            }
            Schema::table('agendas', fn(Blueprint $t) => $t->dropColumn('surat_tugas_id'));
        }
    }
};
