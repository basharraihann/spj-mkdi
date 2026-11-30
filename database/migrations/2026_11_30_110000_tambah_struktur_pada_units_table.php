<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Struktur bertingkat untuk units. Hanya MENAMBAH kolom: id, kode, dan nama yang sudah ada tidak diubah,
 * jadi semua unit_id di users, agendas, memo_entries, dst tetap valid.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('units', function (Blueprint $t) {
            $t->foreignId('parent_id')->nullable()->after('id')->constrained('units')->nullOnDelete();
            $t->string('jenis', 30)->nullable();               // menteri, deputi, biro, asdep, ...
            $t->unsignedSmallInteger('urutan')->default(0);    // urutan tampil
            $t->string('path', 255)->nullable()->index();      // jalur induk, mis. /11/16/20/ (termasuk dirinya)
        });

        // Unit yang sudah ada: belum punya induk, jalurnya cuma dirinya sendiri
        DB::table('units')->whereNull('path')->update(['path' => DB::raw("CONCAT('/', id, '/')")]);
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $t) {
            $t->dropConstrainedForeignId('parent_id');
            $t->dropColumn(['jenis', 'urutan', 'path']);
        });
    }
};
