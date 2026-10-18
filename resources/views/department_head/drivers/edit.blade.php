@extends('layouts.app')
@section('title', 'Edit Driver')

@section('content')
@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Edit Driver</h2>
        <p class="text-sm text-gray-500 mt-1">Update account details for {{ $driver->name }}</p>
    </div>
    <a href="{{ route('department-head.drivers.index') }}" class="maint-btn-action">← Back to Drivers</a>
</div>

<div class="maint-panel-card w-full">
    <div class="maint-panel-card__header">
        <div class="maint-form-card__icon" aria-hidden="true">
            <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
        </div>
        <div>
            <h3>Update Driver Account</h3>
            <p>Leave password blank to keep the current password.</p>
        </div>
    </div>
    <form method="POST" action="{{ route('department-head.drivers.update', $driver) }}">
        @csrf
        @method('PUT')
        <div class="maint-panel-card__body space-y-4">
            <div class="maint-field">
                <label class="maint-field__label">Full Name</label>
                <div class="maint-field__box">
                    <input type="text" name="name" value="{{ old('name', $driver->name) }}" data-uppercase-name required>
                </div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Email Address</label>
                <div class="maint-field__box">
                    <input type="email" name="email" value="{{ old('email', $driver->email) }}" required>
                </div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Department</label>
                <div class="maint-field__box">
                    <input type="text" value="{{ $department }}" disabled class="bg-gray-50 text-gray-500">
                </div>
                <p class="maint-field__hint">Department is set by your account and cannot be changed here.</p>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">New Password</label>
                <div class="maint-field__box">
                    <input type="password" name="password" placeholder="Optional — min. 8 characters" autocomplete="new-password">
                </div>
                <p class="maint-field__hint">If you set a new password, this driver must change it on their next login.</p>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Account Status</label>
                <div class="maint-field__box maint-field__box--plain">
                    <select name="is_active">
                        <option value="1" {{ old('is_active', $driver->is_active ? '1' : '0') == '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ old('is_active', $driver->is_active ? '1' : '0') == '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="maint-modal__footer">
            <a href="{{ route('department-head.drivers.index') }}" class="maint-btn-cancel">Cancel</a>
            <button type="submit" class="maint-btn-confirm">Save Changes</button>
        </div>
    </form>
</div>
@endsection
