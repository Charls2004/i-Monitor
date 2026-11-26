@extends('layouts.app')
@section('title', 'Account Settings')

@section('content')
{{-- Navy page header — matches Dashboard design system --}}
<div class="im-navy-page-header mb-6">
    <div>
        <h2 class="im-navy-page-header__title">Account Settings</h2>
        <p class="im-navy-page-header__sub">Update your profile information and change your password.</p>
    </div>
    <div class="im-header-date flex-shrink-0">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
        </svg>
        <span>{{ now()->format('l, F j, Y') }}</span>
    </div>
</div>


@if($user->must_change_password)
    <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <strong>Action required:</strong> Set a new password to finish activating your account. You cannot use other pages until this is complete.
    </div>
@endif

<div class="maint-panel-card w-full">
    <div class="maint-panel-card__header">
        <div class="maint-form-card__icon" aria-hidden="true">
            <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </div>
        <div>
            <h3>My Account</h3>
            <p>
                @if($user->role === 'admin') Administrator
                @elseif($user->role === 'staff1') Staff · Registration
                @else Staff · Maintenance
                @endif
            </p>
        </div>
    </div>

    <form method="POST" action="{{ route('settings.update') }}">
        @csrf
        @method('PUT')
        <div class="maint-panel-card__body space-y-6">
            <div class="maint-form-section">
                <p class="maint-form-section__title">Profile Information</p>
                <div class="space-y-4">
                    <div class="maint-field">
                        <label class="maint-field__label">Full Name</label>
                        <div class="maint-field__box @error('name') maint-field__box--error @enderror">
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" data-uppercase-name required>
                        </div>
                        @error('name')
                            <p class="maint-field__error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Email Address</label>
                        <div class="maint-field__box @error('email') maint-field__box--error @enderror">
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="email">
                        </div>
                        @error('email')
                            <p class="maint-field__error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Role</label>
                        <div class="maint-field__box">
                            @php $departmentName = $user->currentRole() === 'department_head' ? trim((string) ($user->department ?: $user->departmentRecord?->name)) : ''; @endphp
                            <input type="text" disabled value="{{ match($user->currentRole()) { 'admin' => 'Administrator', 'staff1' => 'OIC - Registration', 'staff2' => 'OIC - Maintenance', 'fuel_staff' => 'OIC - Fuel', 'department_head' => ($departmentName !== '' ? $departmentName.' - ' : '').'Department Head', 'driver' => 'Driver', default => ucfirst(str_replace('_', ' ', $user->currentRole())) } }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="maint-form-section">
                <p class="maint-form-section__title">Change Password</p>
                @unless($user->must_change_password)
                    <div class="maint-field mb-4">
                        <label class="maint-field__label">Current Password</label>
                        <div class="maint-field__box @error('current_password') maint-field__box--error @enderror">
                            <input type="password" name="current_password" autocomplete="current-password" placeholder="Required when setting a new password">
                        </div>
                        @error('current_password')
                            <p class="maint-field__error">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <p class="maint-field__hint mb-3">Choose a new password (minimum 8 characters). You logged in with a temporary password from your administrator.</p>
                @endunless
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="maint-field">
                        <label class="maint-field__label">New Password</label>
                        <div class="maint-field__box @error('password') maint-field__box--error @enderror">
                            <input type="password" name="password" {{ $user->must_change_password ? 'required' : '' }} autocomplete="new-password" placeholder="Min. 8 characters">
                        </div>
                        @error('password')
                            <p class="maint-field__error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Confirm New Password</label>
                        <div class="maint-field__box @error('password_confirmation') maint-field__box--error @enderror">
                            <input type="password" name="password_confirmation" {{ $user->must_change_password ? 'required' : '' }} autocomplete="new-password">
                        </div>
                        @error('password_confirmation')
                            <p class="maint-field__error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap justify-end gap-3 pt-2">
                @unless($user->must_change_password)
                    <a href="{{ route('dashboard') }}" class="maint-btn-cancel inline-flex items-center">Cancel</a>
                @endunless
                <button type="submit" class="maint-btn-confirm">
                    {{ $user->must_change_password ? 'Save & continue' : 'Save changes' }}
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
