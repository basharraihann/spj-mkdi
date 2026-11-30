<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Setiap pejabat menempel ke unit jabatannya. Hanya menambah kolom, data pejabat yang ada tidak diubah. */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('pejabat', function (Blueprint $t) {
            $t->foreignId('unit_id')->nullable()->after('id')->constrained('units')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pejabat', function (Blueprint $t) {
            $t->dropConstrainedForeignId('unit_id');
        });
    }
};
