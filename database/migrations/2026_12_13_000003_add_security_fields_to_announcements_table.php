<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            if (! Schema::hasColumn('announcements', 'file_hash')) {
                $table->string('file_hash', 64)->nullable()->after('file_pdf');
            }
            if (! Schema::hasColumn('announcements', 'reference_url')) {
                $table->string('reference_url', 500)->nullable()->after('file_pdf');
            }
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            if (Schema::hasColumn('announcements', 'reference_url')) {
                $table->dropColumn('reference_url');
            }
            if (Schema::hasColumn('announcements', 'file_hash')) {
                $table->dropColumn('file_hash');
            }
        });
    }
};
