<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Notification;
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

    /**
     * Switch the active role for a dual-role account.
     *
     * Eligibility and the requested role value are verified entirely on the
     * server. The session ID is regenerated to prevent session-fixation
     * attacks. Non-eligible users and invalid role values receive a 403.
     */
    public function switchRole(Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();

        // Server-side eligibility check — never trust the browser.
        if (! $user->canSwitchRole()) {
            abort(403, 'You are not eligible to switch roles.');
        }

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in($user->availableRoles())],
        ]);

        $newRole    = $validated['role'];
        $previousRole = $user->currentRole();

        // Update the session active role and regenerate the session ID.
        $request->session()->put('active_role', $newRole);
        $request->session()->regenerate();

        // Activity log entry.
        ActivityLog::create([
            'user_id'     => $user->user_id,
            'action'      => 'role_switch',
            'description' => "Switched active role from {$previousRole} to {$newRole}.",
        ]);

        // Redirect to the appropriate dashboard for the newly active role.
        $route = match ($newRole) {
            'admin' => 'dashboard',
            'department_head' => Notification::query()->unreadForDepartmentHead($user)->exists()
                ? 'notifications.index'
                : 'fuel.dashboard',
            default => 'dashboard',
        };

        return redirect()->route($route)
            ->with('success', 'You are now acting as ' . ucwords(str_replace('_', ' ', $newRole)) . '.');
    }
}
