<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /** Maksimal salah PIN per nama + IP sebelum dikunci. */
    public const MAX_ATTEMPTS = 5;

    /** Lama penguncian dalam detik (15 menit). */
    public const LOCK_SECONDS = 900;

    /** Batas percobaan per IP (mencegah tebak banyak nama sekaligus). */
    // Longgar karena semua komputer kantor keluar lewat satu IP publik yang sama.
    public const MAX_ATTEMPTS_PER_IP = 60;

    public function show(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'pin' => ['required', 'digits:5'],
        ], [
            'pin.digits' => 'PIN harus 5 digit angka.',
        ]);

        $userKey = 'login:'.Str::lower(trim($data['name'])).'|'.$request->ip();
        $ipKey = 'login-ip:'.$request->ip();

        foreach ([[$userKey, self::MAX_ATTEMPTS], [$ipKey, self::MAX_ATTEMPTS_PER_IP]] as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
                throw ValidationException::withMessages([
                    'pin' => "Terlalu banyak percobaan. Coba lagi dalam {$minutes} menit.",
                ]);
            }
        }

        $user = User::query()
            ->whereRaw('LOWER(name) = ?', [Str::lower(trim($data['name']))])
            ->where('is_active', true)
            ->first();

        if (! $user || ! Auth::getProvider()->validateCredentials($user, ['password' => $data['pin']])) {
            RateLimiter::hit($userKey, self::LOCK_SECONDS);
            RateLimiter::hit($ipKey, self::LOCK_SECONDS);

            throw ValidationException::withMessages(['pin' => 'Nama atau PIN salah.']);
        }

        RateLimiter::clear($userKey);
        Auth::login($user);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        ActivityLog::record('login', $user);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        ActivityLog::record('logout', $request->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
