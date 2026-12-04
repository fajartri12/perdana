<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah kolom password_hash untuk migrasi bertahap dari md5 ke bcrypt.
 * Kolom lama `password` varchar(32) tetap dipakai sebagai fallback legacy.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || Schema::hasColumn('users', 'password_hash')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('password_hash', 255)->nullable()->after('password');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'password_hash')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('password_hash');
            });
        }
    }
};
