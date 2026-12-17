<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Membuat akun Super Admin default hanya jika belum ada super_admin di tabel users.
 * Jalankan: php artisan db:seed --class=AdminAccountSeeder
 * Opsional: set SUPER_ADMIN_EMAIL dan SUPER_ADMIN_PASSWORD di .env sebelum seeding.
 */
class AdminAccountSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('role', 'super_admin')->exists()) {
            $this->command?->info('Akun Super Admin sudah ada, tidak dibuat ulang.');
            return;
        }

        $email       = strtolower(trim((string) env('SUPER_ADMIN_EMAIL', 'admin@uin.ac.id')));
        $envPassword = (string) env('SUPER_ADMIN_PASSWORD', '');
        $generated   = $envPassword === '';
        $password    = $generated ? Str::password(16) : $envPassword;

        $existing = User::where('email', $email)->first();
        if ($existing) {
            $existing->role     = 'super_admin';
            $existing->category = null;
            $existing->save();
            $this->command?->info("Akun {$email} diperbarui menjadi super_admin.");
            return;
        }

        $user           = new User();
        $user->name     = 'Super Administrator UIN';
        $user->email    = $email;
        $user->password = $password;
        $user->role     = 'super_admin';
        $user->category = null;
        $user->save();

        if ($generated) {
            $this->command?->warn('Akun Super Admin dibuat dengan sandi acak. CATAT sandi ini (hanya tampil sekali):');
            $this->command?->table(['Role', 'Email', 'Password'], [
                ['super_admin', $email, $password],
            ]);
        } else {
            $this->command?->info("Akun Super Admin ({$email}) berhasil dibuat menggunakan SUPER_ADMIN_PASSWORD dari environment.");
        }
    }
}
