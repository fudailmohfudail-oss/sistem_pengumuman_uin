<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom role & category pada tabel users, HANYA jika belum ada
     * (aman jika database Anda sudah punya kolom 'role').
     * unique() pada category = 1 kategori hanya boleh punya 1 akun (NULL boleh banyak).
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->nullable()->after('password');
            });
        }

        if (! Schema::hasColumn('users', 'category')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('category')->nullable()->after('password');
            });
        }

        $hasUnique = collect(Schema::getIndexes('users'))
            ->contains(fn ($i) => $i['columns'] === ['category'] && $i['unique']);
        if (! $hasUnique) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('category');
            });
        }
    }

    public function down(): void
    {
        // Kolom 'role' sengaja tidak dihapus karena mungkin sudah ada sebelum migrasi ini.
        if (Schema::hasColumn('users', 'category')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['category']);
                $table->dropColumn('category');
            });
        }
    }
};
