<?php

use App\Http\Controllers\DeployHookController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Deploy otomatis (dipanggil GitHub Actions). Sengaja di luar grup "web":
            // saat deploy pertama tabel sessions/cache belum ada, jadi hook tidak boleh
            // memakai sesi, cookie, CSRF, atau throttle (cache database). Dilindungi DEPLOY_HOOK_KEY.
            Route::post('/deploy/hook', DeployHookController::class)->name('deploy.hook');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);
        $middleware->web(append: [
            EnsureActiveUser::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
