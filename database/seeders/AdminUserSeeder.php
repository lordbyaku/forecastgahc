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

        $pin = (string) env('SEED_ADMIN_PIN', '');
        if (! preg_match('/^\d{5}$/', $pin)) {
            $pin = str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
        }

        User::create(['name' => 'Admin', 'role' => Role::Admin, 'password' => $pin, 'is_active' => true]);

        $this->command?->warn("User 'Admin' dibuat dengan PIN: {$pin} — segera ganti setelah login.");
    }
}
