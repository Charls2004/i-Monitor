<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    private const STATUS_MESSAGE = 'If that email address exists in our system, a temporary password has been sent to it. Please check your spam or junk folder if you do not see it.';

    public function showForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = Str::lower($validated['email']);
        $limiterKey = 'password-reset.'.$email;
        $maxAttempts = 5;
        $decaySeconds = 300;

        if (RateLimiter::tooManyAttempts($limiterKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($limiterKey);
            $minutes = max(1, (int) ceil($seconds / 60));

            return back()
                ->withErrors(['email' => "Too many reset attempts. Please try again in {$minutes} minute(s)."])
                ->onlyInput('email');
        }

        RateLimiter::hit($limiterKey, $decaySeconds);

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user) {
            $temporaryPassword = temporary_password();

            if (! send_temporary_password_mail($user->email, $temporaryPassword, 'forgot_password')) {
                return back()->with('status', self::STATUS_MESSAGE);
            }

            $user->previous_password = null;
            $user->password = Hash::make($temporaryPassword);
            $user->must_change_password = true;
            $user->temporary_password_expires_at = now()->addMinutes(10);
            $user->setRememberToken(Str::random(60));
            $user->save();

            $this->invalidateDatabaseSessions($user);
        }

        return back()->with('status', self::STATUS_MESSAGE);
    }

    private function invalidateDatabaseSessions(User $user): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        $table = (string) config('session.table', 'sessions');
        if ($table !== '' && Schema::hasTable($table)) {
            DB::table($table)->where('user_id', $user->getAuthIdentifier())->delete();
        }
    }
}
