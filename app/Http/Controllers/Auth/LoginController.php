<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function show(): \Illuminate\View\View
    {
        return view('auth.login');
    }

    public function login(Request $request): \Illuminate\Http\RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Rate limiter key per account (case-insensitive email)
        $email = Str::lower($request->input('email', ''));
        $limiterKey = 'login.attempts.' . $email;
        $maxAttempts = 5;
        $decaySeconds = 300; // 5 minutes

        // If the account is currently locked, block login attempts
        if (RateLimiter::tooManyAttempts($limiterKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($limiterKey);
            $minutes = ceil($seconds / 60);
            return back()
                ->withErrors(['email' => "Too many failed login attempts. Your account has been temporarily locked for {$minutes} minute(s)."])
                ->onlyInput('email');
        }

        // Handle temporary password logic
        $user = \App\Models\User::where('email', $credentials['email'])->first();
        if ($user && $user->must_change_password && $user->previous_password) {
            if (\Illuminate\Support\Facades\Hash::check($credentials['password'], $user->previous_password)) {
                // They entered their old password! Revert to it.
                $user->password = $user->previous_password;
                $user->must_change_password = false;
                $user->temporary_password_expires_at = null;
                $user->previous_password = null;
                $user->save();
            } elseif ($user->temporary_password_expires_at && $user->temporary_password_expires_at->isPast()) {
                // Temporary password expired, revert to previous password
                $user->password = $user->previous_password;
                $user->must_change_password = false;
                $user->temporary_password_expires_at = null;
                $user->previous_password = null;
                $user->save();
            }
        }

        // Attempt login
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            // Register a failed attempt
            RateLimiter::hit($limiterKey, $decaySeconds);
            Log::warning('Authentication failed', [
                'email_fingerprint' => hash('sha256', $email),
                'user_id' => $user?->getAuthIdentifier(),
                'ip' => $request->ip(),
            ]);

            // If this attempt caused lockout, show lockout message
            if (RateLimiter::tooManyAttempts($limiterKey, $maxAttempts)) {
                $seconds = RateLimiter::availableIn($limiterKey);
                $minutes = ceil($seconds / 60);
                return back()
                    ->withErrors(['email' => "Too many failed login attempts. Your account has been temporarily locked for {$minutes} minute(s)."])
                    ->onlyInput('email');
            }

            return back()
                ->withErrors(['email' => 'Invalid email or password.'])
                ->onlyInput('email');
        }

        // Successful login: clear failed attempts and regenerate session
        RateLimiter::clear($limiterKey);
        $request->session()->regenerate();

        if (! $request->user()->is_active) {
            Log::warning('Inactive account login blocked', [
                'user_id' => $request->user()->getAuthIdentifier(),
                'ip' => $request->ip(),
            ]);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'Your account has been deactivated. Please contact an administrator.'])
                ->onlyInput('email');
        }

        $user = $request->user();

        // Seed the active role in the session so that all role checks go
        // through currentRole() from this point on. Dual-role accounts
        // always default to their primary stored role (admin) on fresh login.
        $request->session()->put('active_role', $user->role);

        if ($user->must_change_password) {
            return redirect()
                ->route('settings.index')
                ->with('error', 'Please update your profile and set a new password before continuing.');
        }

        if ($user->hasRole('admin')) {
            return redirect()->route('dashboard');
        }

        if ($user->hasRole('staff2')) {
            return redirect()->route('dashboard');
        }

        // Check for unread notifications
        $hasUnreadNotifications = \App\Models\Notification::where('user_id', $user->user_id)
            ->where('is_read', false)
            ->exists();

        if ($hasUnreadNotifications) {
            return redirect()->route('notifications.index');
        }

        if ($user->hasRole('fuel_staff')) {
            return redirect()->route('fuel.dashboard');
        }

        if ($user->hasRole('driver')) {
            return redirect()->route('fuel.dashboard');
        }

        if ($user->hasRole('department_head')) {
            return redirect()->route('driver.defects.index');
        }

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): \Illuminate\Http\RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
