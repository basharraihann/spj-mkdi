<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    // Pilihan "Sudah termasuk PPN" di form nominatif custom sebelumnya tidak pernah tersimpan.
    public function up(): void
    {
        Schema::table('nominatif_items', function (Blueprint $table) {
            if (!Schema::hasColumn('nominatif_items', 'harga_termasuk_ppn')) {
                $table->boolean('harga_termasuk_ppn')->default(false)->after('satuan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('nominatif_items', function (Blueprint $table) {
            if (Schema::hasColumn('nominatif_items', 'harga_termasuk_ppn')) {
                $table->dropColumn('harga_termasuk_ppn');
            }
        });
    }
};
