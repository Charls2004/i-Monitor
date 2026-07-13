<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileSettingsController extends Controller
{
    public function index()
    {
        return view('settings.index', [
            'user' => auth()->user(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $wasRequired = (bool) $user->must_change_password;
        $mustChange = $wasRequired;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->user_id, 'user_id')],
        ];

        if ($mustChange) {
            $rules['password'] = ['required', 'confirmed', Password::min(8)];
        } else {
            $rules['password'] = ['nullable', 'confirmed', Password::min(8)];
            $rules['current_password'] = ['required_with:password', 'current_password'];
        }

        $validated = $request->validate($rules);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
            $user->must_change_password = false;
            $user->temporary_password_expires_at = null;
            $user->previous_password = null;
        } elseif ($mustChange) {
            return back()
                ->withErrors(['password' => 'You must set a new password before continuing.'])
                ->withInput();
        }

        $user->save();

        $message = $mustChange || $request->filled('password')
            ? 'Profile updated and password changed successfully.'
            : 'Profile updated successfully.';

        return redirect()
            ->route($wasRequired ? 'dashboard' : 'settings.index')
            ->with('success', $message);
    }
}
