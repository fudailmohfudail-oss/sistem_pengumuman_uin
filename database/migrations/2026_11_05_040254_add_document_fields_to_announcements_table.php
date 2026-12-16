<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::table('announcements', function (Blueprint $table) {
        $table->string('document_number')->nullable(); // Nomor Surat Edaran
        $table->string('publisher')->nullable(); // Instansi Penerbit
        $table->string('file_pdf')->nullable(); // Path file PDF
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            //
        });
    }
};
