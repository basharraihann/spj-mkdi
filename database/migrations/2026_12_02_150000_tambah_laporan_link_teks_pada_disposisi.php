<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('disposisi')) {
            return;
        }

        Schema::table('disposisi', function (Blueprint $t) {
            if (!Schema::hasColumn('disposisi', 'laporan_link')) {
                $t->string('laporan_link', 500)->nullable()->after('laporan');
            }
            if (!Schema::hasColumn('disposisi', 'laporan_file_teks')) {
                $t->longText('laporan_file_teks')->nullable()->after('laporan_file_name');
            }
            if (!Schema::hasColumn('disposisi', 'selesai_oleh_id')) {
                $t->unsignedBigInteger('selesai_oleh_id')->nullable()->after('selesai_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('disposisi')) {
            return;
        }

        Schema::table('disposisi', function (Blueprint $t) {
            foreach (['laporan_link', 'laporan_file_teks', 'selesai_oleh_id'] as $c) {
                if (Schema::hasColumn('disposisi', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
    }
};
