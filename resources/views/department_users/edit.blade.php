@extends('layouts.app')
@section('title', 'Edit Department User')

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
        <h2 class="text-2xl font-bold text-gray-900">Edit Department User</h2>
        <p class="text-sm text-gray-500 mt-1">Update account details for {{ $user->name }}</p>
    </div>
    <a href="{{ route('department-users.index') }}" class="maint-btn-action">← Back to Department Users</a>
</div>

<div class="maint-panel-card w-full">
    <div class="maint-panel-card__header">
        <div class="maint-form-card__icon" aria-hidden="true">
            <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
        </div>
        <div>
            <h3>Update Account</h3>
            <p>Leave password blank to keep the current password.</p>
        </div>
    </div>
    <form method="POST" action="{{ route('department-users.update', $user) }}">
        @csrf
        @method('PUT')
        <div class="maint-panel-card__body space-y-4">
            <div class="maint-field">
                <label class="maint-field__label">Full Name</label>
                <div class="maint-field__box">
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required>
                </div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Email Address</label>
                <div class="maint-field__box">
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required>
                </div>
            </div>

            <div class="maint-field">
                <label class="maint-field__label" for="edit-role">Role</label>
                <div class="maint-field__box maint-field__box--plain">
                    <select name="role" id="edit-role" required onchange="handleEditRoleChange(this)">
                        <option value="department_head" {{ old('role', $user->role) === 'department_head' ? 'selected' : '' }}>Department Head</option>
                        <option value="driver" {{ old('role', $user->role) === 'driver' ? 'selected' : '' }}>Driver</option>
                    </select>
                </div>
            </div>

            @include('vehicles._managed_option_field', [
                'name' => 'department',
                'wrapperClass' => 'department-dropdown-wrapper',
                'label' => 'Department / Office Name',
                'required' => true,
                'category' => 'department_name',
                'options' => $departments,
                'value' => old('department', $user->department),
                'placeholder' => 'Select a department',
                'inputPlaceholder' => 'Add a new department',
                'hint' => old('role', $user->role) === 'driver' ? "Choose the department this driver belongs to. They will report to that department's Head." : 'All drivers assigned to the same department will report to this Department Head.',
            ])

            <div class="maint-field">
                <label class="maint-field__label">New Password</label>
                <div class="maint-field__box">
                    <input type="password" name="password" placeholder="Optional — min. 8 characters" autocomplete="new-password">
                </div>
                <p class="maint-field__hint">If you set a new password, this user must change it on their next login.</p>
            </div>
            @if(auth()->id() !== $user->user_id)
            <div class="maint-field">
                <label class="maint-field__label">Account Status</label>
                <div class="maint-field__box maint-field__box--plain">
                    <select name="is_active">
                        <option value="1" {{ old('is_active', $user->is_active ? '1' : '0') == '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ old('is_active', $user->is_active ? '1' : '0') == '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
            </div>
            @endif
        </div>
        <div class="maint-modal__footer">
            <a href="{{ route('department-users.index') }}" class="maint-btn-cancel">Cancel</a>
            <button type="submit" class="maint-btn-confirm">Save Changes</button>
        </div>
    </form>
</div>

<script>
function handleEditRoleChange(selectEl) {
    const form = selectEl.closest('form');
    const hint = form.querySelector('.department-dropdown-wrapper .maint-field__hint');
    const footer = form.querySelector('.department-dropdown-wrapper .vehicle-option-manager__footer');

    if (selectEl.value === 'driver') {
        if (hint) hint.textContent = "Choose the department this driver belongs to. They will report to that department's Head.";
        if (footer) footer.style.display = 'none';
    } else {
        if (hint) hint.textContent = 'All drivers assigned to the same department will report to this Department Head.';
        if (footer) footer.style.display = 'block';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const roleSelect = document.getElementById('edit-role');
    if (roleSelect) handleEditRoleChange(roleSelect);
});
</script>

@include('vehicles._managed_option_script')
@endsection
