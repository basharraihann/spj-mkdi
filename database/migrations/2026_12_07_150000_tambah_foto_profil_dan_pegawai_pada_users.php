<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Profil di sidebar:
 * - foto_profil : path foto di disk "public" (storage/app/public/foto-profil/...). Kosong = pakai avatar biasa.
 * - pegawai_id  : akun ini milik pegawai yang mana. Jabatan di sidebar diambil dari pegawai.jabatan.
 * Hanya menambah kolom, data user yang ada tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'foto_profil')) {
                $table->string('foto_profil')->nullable()->after('avatar_seed');
            }
            if (! Schema::hasColumn('users', 'pegawai_id')) {
                $table->foreignId('pegawai_id')->nullable()->after('unit_id')
                    ->constrained('pegawai')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'pegawai_id')) {
                $table->dropConstrainedForeignId('pegawai_id');
            }
            if (Schema::hasColumn('users', 'foto_profil')) {
                $table->dropColumn('foto_profil');
            }
        });
    }
};
