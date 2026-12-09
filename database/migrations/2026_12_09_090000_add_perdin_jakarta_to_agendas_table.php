<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perdin dalam kota (Jakarta) dengan memo gabungan.
 * - jenis_perdin: 'luar_kota' (bawaan) atau 'jakarta'.
 * - induk_jakarta_id: agenda Jakarta yang "nyusul" ikut nominatif + memo agenda induk ini
 *   (SPD tetap per agenda). Agenda induk = agenda Jakarta yang punya nomor memo sendiri.
 * - jakarta_dikunci_at: memo gabungan ditutup, agenda lain tidak bisa ikut lagi.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('agendas', function (Blueprint $table) {
            $table->string('jenis_perdin', 20)->default('luar_kota')->after('uraian_kegiatan');
            $table->foreignId('induk_jakarta_id')->nullable()->after('jenis_perdin')
                ->constrained('agendas')->nullOnDelete();
            $table->timestamp('jakarta_dikunci_at')->nullable()->after('induk_jakarta_id');
        });

        // Agenda lama yang tujuannya Jakarta ditandai perdin Jakarta (tanpa digabung).
        DB::table('agendas')
            ->where(fn($q) => $q->where('tujuan', 'like', '%jakarta%')->orWhere('kota_tujuan', 'like', '%jakarta%'))
            ->update(['jenis_perdin' => 'jakarta']);
    }

    public function down(): void
    {
        Schema::table('agendas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('induk_jakarta_id');
            $table->dropColumn(['jenis_perdin', 'jakarta_dikunci_at']);
        });
    }
};
