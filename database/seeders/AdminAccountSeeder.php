<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Membuat akun Super Admin default hanya jika belum ada super_admin di tabel users.
 * Jalankan: php artisan db:seed --class=AdminAccountSeeder
 */
class AdminAccountSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('role', 'super_admin')->exists()) {
            $this->command?->info('Akun Super Admin sudah ada, tidak dibuat ulang.');
            return;
        }

        $email    = 'admin@uin.ac.id';
        $password = 'Admin@UIN2026!';

        if (User::where('email', $email)->exists()) {
            User::where('email', $email)->update(['role' => 'super_admin', 'category' => null]);
            $this->command?->info("Akun {$email} diperbarui menjadi super_admin.");
            return;
        }

        User::create([
            'name'     => 'Super Administrator UIN',
            'email'    => $email,
            'password' => $password,
            'role'     => 'super_admin',
            'category' => null,
        ]);

        $this->command?->info('Akun Super Admin berhasil dibuat:');
        $this->command?->table(['Role', 'Email', 'Password'], [
            ['super_admin', $email, $password],
        ]);
    }
}
