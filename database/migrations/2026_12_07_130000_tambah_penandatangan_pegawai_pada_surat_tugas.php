<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Aman dijalankan ulang: kolom yang sudah ada dilewati.
        if (!Schema::hasColumn('surat_tugas', 'penandatangan_pegawai_id')) {
            Schema::table('surat_tugas', function (Blueprint $t) {
                $t->unsignedBigInteger('penandatangan_pegawai_id')->nullable()->after('penandatangan_nama');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('surat_tugas', 'penandatangan_pegawai_id')) {
            Schema::table('surat_tugas', fn(Blueprint $t) => $t->dropColumn('penandatangan_pegawai_id'));
        }
    }
};
