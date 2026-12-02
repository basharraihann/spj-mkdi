<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kinerja_ringkasan')) {
            return;
        }

        Schema::create('kinerja_ringkasan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('unit_id')->nullable()->index();
            $t->unsignedSmallInteger('tahun')->index();
            $t->string('judul', 150);
            $t->json('surat_ids');
            $t->longText('isi')->nullable();
            $t->unsignedBigInteger('dibuat_oleh')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kinerja_ringkasan');
    }
};
