<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('disposisi_surat', function (Blueprint $t) {
            // Status tag: iku_id terisi = IKU; non_iku = true = Non-IKU; keduanya kosong = belum ditentukan
            $t->foreignId('iku_id')->nullable()->constrained('iku')->nullOnDelete();
            $t->boolean('non_iku')->default(false);
            $t->foreignId('iku_oleh')->nullable()->constrained('users')->nullOnDelete(); // siapa terakhir mengisi
            $t->timestamp('iku_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('disposisi_surat', function (Blueprint $t) {
            $t->dropConstrainedForeignId('iku_oleh');
            $t->dropConstrainedForeignId('iku_id');
            $t->dropColumn(['non_iku', 'iku_at']);
        });
    }
};
