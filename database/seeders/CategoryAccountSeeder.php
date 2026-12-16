<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Membuat 1 akun perwakilan per kategori/fakultas.
 * Jalankan:  php artisan db:seed --class=CategoryAccountSeeder
 * Aman dijalankan berulang: akun yang sudah ada tidak diubah/di-reset passwordnya.
 */
class CategoryAccountSeeder extends Seeder
{
    public function run(): void
    {
        // Nilai kunci HARUS persis sama dengan nilai 'category' yang dipakai di pengumuman.
        // Tambahkan/ubah baris sesuai daftar kategori/fakultas Anda.
        $accounts = [
            'Akademik'      => 'akademik@uin.ac.id',
            'Kemahasiswaan' => 'kemahasiswaan@uin.ac.id',
            'Beasiswa'      => 'beasiswa@uin.ac.id',
            'Umum'          => 'umum@uin.ac.id',
        ];

        $rows = [];
        foreach ($accounts as $category => $email) {
            if (User::where('category', $category)->orWhere('email', $email)->exists()) {
                continue; // sudah ada, lewati
            }
            $plain = Str::random(10);
            User::create([
                'name'     => 'Perwakilan ' . $category,
                'email'    => $email,
                'password' => $plain, // otomatis di-hash oleh cast 'hashed' di model User
                'role'     => 'category_admin',
                'category' => $category,
            ]);
            $rows[] = [$category, $email, $plain];
        }

        if ($rows) {
            $this->command->info('Akun dibuat. CATAT password ini (hanya tampil sekali):');
            $this->command->table(['Kategori', 'Email', 'Password'], $rows);
        } else {
            $this->command->info('Tidak ada akun baru (semua sudah ada).');
        }
    }
}
