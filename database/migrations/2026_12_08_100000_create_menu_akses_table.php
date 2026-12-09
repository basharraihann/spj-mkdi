<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan menu per role oleh super admin (App\Support\MenuAkses).
 * Satu baris per menu yang aturannya diubah; menu tanpa baris memakai aturan bawaan.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('menu_akses', function (Blueprint $table) {
            $table->id();
            $table->string('menu_key', 60)->unique();
            $table->json('roles');
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_akses');
    }
};
