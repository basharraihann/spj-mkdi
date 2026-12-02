<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Laporan tindak lanjut tanpa batas panjang praktis (sebelumnya TEXT, maks ~64 KB). */
    public function up(): void
    {
        if (Schema::hasTable('disposisi') && Schema::hasColumn('disposisi', 'laporan')) {
            Schema::table('disposisi', function (Blueprint $t) {
                $t->longText('laporan')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Dibiarkan: mengecilkan kolom bisa memotong laporan yang sudah panjang.
    }
};
