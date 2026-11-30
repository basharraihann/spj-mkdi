<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sasaran_kegiatan', function (Blueprint $t) {
            $t->foreignId('unit_id')->nullable()->after('id')
                ->constrained('units')->nullOnDelete();
        });

        // Sasaran lama (SK.1-SK.4) milik Biro MKDI. ID dipertahankan supaya
        // surat yang sudah bertag IKU tetap terhubung.
        $mkdi = DB::table('units')->where('kode', 'Biro MKDI')->value('id');
        if ($mkdi) {
            DB::table('sasaran_kegiatan')->whereNull('unit_id')->update(['unit_id' => $mkdi]);
        }

        // Kode SK dan nomor IKU kini hanya unik per unit / per sasaran.
        $this->dropUnique('sasaran_kegiatan', ['tahun', 'kode']);
        $this->dropUnique('iku', ['tahun', 'nomor']);

        Schema::table('sasaran_kegiatan', function (Blueprint $t) {
            $t->unique(['tahun', 'unit_id', 'kode'], 'sk_tahun_unit_kode_unique');
        });
        Schema::table('iku', function (Blueprint $t) {
            $t->unique(['sasaran_id', 'nomor'], 'iku_sasaran_nomor_unique');
        });
    }

    public function down(): void
    {
        Schema::table('iku', fn (Blueprint $t) => $t->dropUnique('iku_sasaran_nomor_unique'));
        Schema::table('sasaran_kegiatan', function (Blueprint $t) {
            $t->dropUnique('sk_tahun_unit_kode_unique');
            $t->dropConstrainedForeignId('unit_id');
        });
    }

    private function dropUnique(string $table, array $columns): void
    {
        foreach (Schema::getIndexes($table) as $idx) {
            if ($idx['unique'] && ! $idx['primary'] && $idx['columns'] === $columns) {
                Schema::table($table, fn (Blueprint $t) => $t->dropUnique($idx['name']));
            }
        }
    }
};
