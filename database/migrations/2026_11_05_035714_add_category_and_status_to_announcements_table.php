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
        $table->string('category')->default('Akademik'); // Akademik, Kemahasiswaan, Beasiswa, Umum
        $table->string('status')->default('published'); // draft, published
        $table->boolean('is_priority')->default(false); // True = Penting/Prioritas
        $table->dateTime('published_at')->nullable(); // Jadwal publikasi otomatis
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
