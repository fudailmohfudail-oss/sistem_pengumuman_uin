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
            $plain          = Str::password(14);
            $user           = new User();
            $user->name     = 'Perwakilan ' . $category;
            $user->email    = $email;
            $user->password = $plain; // otomatis di-hash oleh cast 'hashed' di model User
            $user->role     = 'category_admin';
            $user->category = $category;
            $user->save();
            $rows[]         = [$category, $email, $plain];
        }

        if ($rows) {
            $this->command->info('Akun dibuat. CATAT password ini (hanya tampil sekali):');
            $this->command->table(['Kategori', 'Email', 'Password'], $rows);
        } else {
            $this->command->info('Tidak ada akun baru (semua sudah ada).');
        }
    }
}
