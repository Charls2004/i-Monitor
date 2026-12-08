@extends('layouts.app')
@section('title', 'Account Settings')

@section('page_css')
<style>
.account-settings-layout { display: grid; grid-template-columns: minmax(210px, 260px) minmax(0, 1fr); align-items: start; gap: 1.25rem; }
.account-settings-summary, .account-settings-form { min-width: 0; }
.account-settings-summary .maint-panel-card__header { flex-direction: column; align-items: center; text-align: center; }
.account-settings-avatar { width: 64px; height: 64px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: 700; }
.account-settings-summary h3, .account-settings-summary p { overflow-wrap: anywhere; }
.account-settings-facts { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 0.75rem; font-size: 0.8rem; }
.account-settings-facts dd { text-align: right; overflow-wrap: anywhere; }
.account-settings-status--active { color: #15803d; font-weight: 600; }
.account-settings-status--inactive { color: #b91c1c; font-weight: 600; }
.account-settings-locked-label { display: inline-flex; align-items: center; gap: 0.35rem; }
.account-settings-locked-label svg { width: 0.85rem; height: 0.85rem; flex-shrink: 0; }
.account-settings-form { display: grid; gap: 1rem; }
.account-settings-form .maint-form-section { margin: 0; padding-top: 0; border-top: 0; }
.account-settings-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
.account-settings-fields .maint-field { min-width: 0; }
@media (max-width: 767px) {
    .account-settings-layout { grid-template-columns: minmax(0, 1fr); }
    .account-settings-summary .maint-panel-card__header { flex-direction: row; text-align: left; }
    .account-settings-avatar { flex-shrink: 0; }
}
@media (max-width: 479px) {
    .account-settings-fields { grid-template-columns: minmax(0, 1fr); }
    .account-settings-form .maint-panel-card__body { padding: 1rem; }
}
</style>
@endsection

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

@php
    $departmentName = trim((string) ($user->department ?: $user->departmentRecord?->name));
    $roleLabel = match($user->currentRole()) {
        'admin' => 'Administrator', 'staff1' => 'OIC - Registration', 'staff2' => 'OIC - Maintenance',
        'fuel_staff' => 'OIC - Fuel', 'department_head' => ($departmentName !== '' ? $departmentName.' - ' : '').'Department Head',
        'driver' => 'Driver', default => ucfirst(str_replace('_', ' ', $user->currentRole())),
    };
@endphp
<div class="account-settings-layout">
    <aside class="maint-panel-card account-settings-summary" aria-label="Account summary">
        <div class="maint-panel-card__header">
            <div class="maint-form-card__icon account-settings-avatar" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</div>
            <div>
                <h3>{{ $user->name }}</h3>
                <p>{{ $user->email }}</p>
                <p>{{ $roleLabel }}</p>
            </div>
        </div>
        <div class="maint-panel-card__body">
            <dl class="account-settings-facts">
                <dt>Department</dt><dd>{{ $departmentName ?: '—' }}</dd>
                <dt>Status</dt><dd class="account-settings-status--{{ $user->is_active ? 'active' : 'inactive' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</dd>
                <dt>Last login</dt>
                <dd>
                    @if($user->last_login_at)
                        <time datetime="{{ $user->last_login_at->toIso8601String() }}">{{ $user->last_login_at->format('M d, Y g:i A') }} PHT</time>
                    @else
                        Not recorded
                    @endif
                </dd>
            </dl>
        </div>
    </aside>

    <form method="POST" action="{{ route('settings.update') }}" class="account-settings-form">
        @csrf
        @method('PUT')
        <section class="maint-panel-card" aria-label="Profile information">
        <div class="maint-panel-card__body">
            <div class="maint-form-section">
                <p class="maint-form-section__title">Profile Information</p>
                <div class="account-settings-fields">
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
                        <label class="maint-field__label account-settings-locked-label"><x-icon name="lock" size="sm" /> Role</label>
                        <div class="maint-field__box">
                            <input type="text" disabled value="{{ $roleLabel }}">
                        </div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label account-settings-locked-label"><x-icon name="lock" size="sm" /> Department</label>
                        <div class="maint-field__box">
                            <input type="text" disabled value="{{ $departmentName ?: '—' }}">
                        </div>
                    </div>
                </div>
            </div>

        </div>
        </section>

        <section class="maint-panel-card" aria-label="Change password">
        <div class="maint-panel-card__body">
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
        </section>
    </form>
</div>
@endsection
