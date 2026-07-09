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
            'email.exists' => 'We could not find a user with that email address.',
        ]);

        $user = User::where('email', $request->email)->first();

        // Generate an 8-character random password
        $temporaryPassword = Str::random(8);

        // Update the user's password and set must_change_password to true
        $user->password = Hash::make($temporaryPassword);
        $user->must_change_password = true;
        $user->save();

        // Send email
        Mail::to($user->email)->send(new TemporaryPasswordMail($temporaryPassword, 'forgot_password'));

        return back()->with('status', 'A temporary password has been sent to your email address.');
    }
}
