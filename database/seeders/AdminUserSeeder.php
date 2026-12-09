<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Membuat user Admin pertama. PIN diambil dari SEED_ADMIN_PIN di .env,
 * jika kosong dibuat acak dan ditampilkan sekali di console.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('role', Role::Admin)->exists()) {
            $this->command?->info('Admin sudah ada, dilewati.');

            return;
        }

        // Lewat config (bukan env()) supaya tetap terbaca walau config sudah di-cache.
        $pin = (string) config('app.seed_admin_pin', '');
        if (! preg_match('/^\d{5}$/', $pin)) {
            // Tidak membuat PIN acak: PIN acak tidak pernah terlihat oleh siapa pun (output deploy disensor).
            $this->command?->error('Admin belum dibuat: isi SEED_ADMIN_PIN (5 digit) di .env lalu jalankan deploy lagi.');

            return;
        }

        User::create(['name' => 'Admin', 'role' => Role::Admin, 'password' => $pin, 'is_active' => true]);

        $this->command?->warn("User 'Admin' dibuat dengan PIN: {$pin} — segera ganti setelah login.");
    }
}
