<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\SystemStatusSynchronizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    public function loginForm()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $throttleKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors([
                    'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
                ])
                ->onlyInput('email');
        }

        $authenticated = Auth::attempt([
            'email'    => $request->email,
            'password' => $request->password,
            'status'   => 'active',
        ]);

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            Log::warning('Failed login attempt', [
                'email' => $request->email,
                'ip'    => $request->ip(),
            ]);

            return back()
                ->withErrors(['email' => 'Email atau Password salah.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);

        // Regenerate first so the new session is safe even if anything below fails.
        $request->session()->regenerate();

        if (Auth::user()->hasGlobalAccess()) {
            $this->refreshSystemStatuses();
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * A failure here must never block an admin from logging in.
     * The nightly scheduler will catch up, and the error is logged.
     */
    private function refreshSystemStatuses(): void
    {
        try {
            app(SystemStatusSynchronizer::class)->sync();
        } catch (\Throwable $e) {
            Log::error('System status refresh after login failed', [
                'user_id'   => Auth::id(),
                'message'   => $e->getMessage(),
                'exception' => $e,
            ]);
        }
    }

    private function throttleKey(Request $request): string
    {
        return Str::transliterate(Str::lower((string) $request->input('email')) . '|' . $request->ip());
    }
}