<?php

namespace App\Providers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));
        // Aman untuk MySQL/MariaDB lama dengan utf8mb4 (batas index 767 byte).
        Schema::defaultStringLength(191);
        Paginator::useTailwind();

        // Manager punya akses yang sama dengan Admin, KECUALI kelola pengguna (tambah user, role, reset PIN).
        Gate::define('write', fn (User $user) => $user->canWrite());
        Gate::define('manage-revenue', fn (User $user) => $user->isManagerOrAdmin());
        Gate::define('unlock-revenue', fn (User $user) => $user->isManagerOrAdmin());
        Gate::define('manage-share', fn (User $user) => $user->isManagerOrAdmin());
        Gate::define('manage-theme', fn (User $user) => $user->isManagerOrAdmin());
        Gate::define('manage-master', fn (User $user) => $user->isManagerOrAdmin());
        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
        Gate::define('view-logs', fn (User $user) => $user->isManagerOrAdmin());
    }
}
