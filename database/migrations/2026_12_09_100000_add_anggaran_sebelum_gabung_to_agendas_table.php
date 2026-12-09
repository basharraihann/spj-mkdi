<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anggaran (MAK & uraiannya) agenda Jakarta sebelum ikut memo gabungan.
 * Saat digabung, anggaran agenda ikut agenda induk; saat dilepas, anggaran lamanya dipulihkan.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('agendas', function (Blueprint $table) {
            $table->json('anggaran_sebelum_gabung')->nullable()->after('jakarta_dikunci_at');
        });
    }

    public function down(): void
    {
        Schema::table('agendas', function (Blueprint $table) {
            $table->dropColumn('anggaran_sebelum_gabung');
        });
    }
};
