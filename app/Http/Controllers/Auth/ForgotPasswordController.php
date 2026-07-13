<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Mail\TemporaryPasswordMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ForgotPasswordController extends Controller
{
    public function showForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ], [
            'email.exists' => 'If that email address exists in our system, a temporary password has been sent to it. Please check your spam or junk folder if you do not see it.',
        ]);

        $user = User::where('email', $request->email)->first();

        // If user exists, generate and send a temporary password
        if ($user) {
            $temporaryPassword = Str::random(8);

            // Save the old password in case the temporary password expires unused
            $user->previous_password = $user->password;

            $user->password = Hash::make($temporaryPassword);
            $user->must_change_password = true;
            $user->temporary_password_expires_at = now()->addMinutes(10);
            $user->save();

            // Send email
            Mail::to($user->email)->send(new TemporaryPasswordMail($temporaryPassword, 'forgot_password'));
        }

        return back()->with('status', 'If that email address exists in our system, a temporary password has been sent to it. Please check your spam or junk folder if you do not see it.');
    }
}
