<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tanggal kegiatan bisa berupa rentang: tanggal_kegiatan = mulai, tanggal_selesai = akhir (kosong = satu hari). */
    public function up(): void
    {
        if (!Schema::hasColumn('disposisi_surat', 'tanggal_selesai')) {
            Schema::table('disposisi_surat', function (Blueprint $t) {
                $t->date('tanggal_selesai')->nullable()->after('tanggal_kegiatan');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('disposisi_surat', 'tanggal_selesai')) {
            Schema::table('disposisi_surat', function (Blueprint $t) {
                $t->dropColumn('tanggal_selesai');
            });
        }
    }
};
