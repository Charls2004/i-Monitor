@extends('layouts.app')
@section('title', 'Department User Management')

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

<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">Department User Management</h2>
        <p class="text-sm text-gray-500">Manage Department Heads and Drivers, and assign their departments.</p>
    </div>
    @include('partials.list-filter-open', [
        'action' => route('department-users.index'),
        'search' => $search ?? '',
        'searchPlaceholder' => 'Search name, email, or dept...',
    ])
        <select name="sort" onchange="this.form.submit()" class="im-filter-select">
            <option value="name_asc" {{ ($sort ?? '') == 'name_asc' ? 'selected' : '' }}>Sort by Name (A-Z)</option>
            <option value="name_desc" {{ ($sort ?? '') == 'name_desc' ? 'selected' : '' }}>Sort by Name (Z-A)</option>
            <option value="department_asc" {{ ($sort ?? '') == 'department_asc' ? 'selected' : '' }}>Sort by Department (A-Z)</option>
            <option value="department_desc" {{ ($sort ?? '') == 'department_desc' ? 'selected' : '' }}>Sort by Department (Z-A)</option>
            <option value="role" {{ ($sort ?? '') == 'role' ? 'selected' : '' }}>Sort by Role</option>
        </select>
    @include('partials.list-filter-close', [
        'action' => route('department-users.index'),
        'search' => $search ?? '',
        'clearUrl' => route('department-users.index'),
    ])
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-1">
        <div class="maint-form-card">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon" aria-hidden="true">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                </div>
                <div>
                    <h3>Add New Department User</h3>
                    <p>Create a Department Head or Driver account.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('department-users.store') }}" class="maint-record-form" id="add-user-form">
                @csrf
                <div class="maint-field">
                    <label class="maint-field__label">Full Name</label>
                    <div class="maint-field__box"><input type="text" name="name" value="{{ old('name') }}" required></div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Email Address</label>
                    <div class="maint-field__box"><input type="email" name="email" value="{{ old('email') }}" required></div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label" for="add-role">Role</label>
                    <div class="maint-field__box maint-field__box--plain">
                        <select name="role" id="add-role" required onchange="handleRoleChange(this)">
                            <option value="department_head" {{ old('role') === 'department_head' ? 'selected' : '' }}>Department Head</option>
                            <option value="driver" {{ old('role') === 'driver' ? 'selected' : '' }}>Driver</option>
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
                    'value' => old('department'),
                    'placeholder' => 'Select a department',
                    'inputPlaceholder' => 'Add a new department',
                    'hint' => 'All drivers assigned to the same department will report to the Department Head of that department.',
                ])

                <button type="submit" class="maint-btn-submit mt-2">Create User</button>
            </form>
        </div>
    </div>

    <div class="lg:col-span-2">
        <div class="maint-table-card">
            <div class="maint-table-card__header">
                <h3>Department Users</h3>
                <span class="maint-badge maint-badge--info">{{ $users->count() }} accounts</span>
            </div>
            <div class="maint-table-card__scroll overflow-x-auto w-full">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Name</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Role</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Department</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($users as $u)
                            <tr class="hover:bg-gray-50/80 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="h-8 w-8 rounded-full bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center text-slate-600 font-bold text-sm">{{ substr($u->name, 0, 1) }}</div>
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">{{ $u->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $u->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($u->role === 'department_head')
                                        <span class="maint-badge maint-badge--paid">Dept Head</span>
                                    @elseif($u->role === 'driver')
                                        <span class="maint-badge maint-badge--info">Driver</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $u->department ?: '—' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($u->is_active)
                                        <span class="maint-badge maint-badge--success">Active</span>
                                    @else
                                        <span class="maint-badge maint-badge--danger">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="maint-row-actions">
                                        <a href="{{ route('department-users.edit', $u) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit user" aria-label="Edit {{ $u->name }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                        @if(auth()->id() !== $u->user_id)
                                            <form method="POST" action="{{ route('department-users.toggle-active', $u) }}" class="inline">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="maint-icon-btn" title="{{ $u->is_active ? 'Deactivate' : 'Activate' }} user" aria-label="{{ $u->is_active ? 'Deactivate' : 'Activate' }} {{ $u->name }}">
                                                    @if($u->is_active)
                                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                    @else
                                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    @endif
                                                </button>
                                            </form>
                                            <form
                                                method="POST"
                                                action="{{ route('department-users.destroy', $u) }}"
                                                class="confirm-action inline"
                                                data-title="Confirm Delete"
                                                data-message="Are you sure you want to delete {{ $u->name }}? This action cannot be undone."
                                                data-confirm-text="Delete"
                                                data-record="{{ $u->name }}"
                                            >
                                                @csrf @method('DELETE')
                                                <button type="submit" class="maint-icon-btn maint-icon-btn--delete" title="Delete user" aria-label="Delete {{ $u->name }}">
                                                    @include('partials.action-icons', ['name' => 'delete'])
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function handleRoleChange(selectEl) {
    const form = selectEl.closest('form');
    const hint = form.querySelector('.department-dropdown-wrapper .maint-field__hint');
    const footer = form.querySelector('.department-dropdown-wrapper .vehicle-option-manager__footer');

    if (selectEl.value === 'driver') {
        if (hint) hint.textContent = 'Choose the department this driver belongs to. They will report to that department\'s Head.';
        if (footer) footer.style.display = 'none';
    } else {
        if (hint) hint.textContent = 'All drivers assigned to the same department will report to the Department Head of that department.';
        if (footer) footer.style.display = 'block';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const roleSelect = document.getElementById('add-role');
    if (roleSelect) handleRoleChange(roleSelect);
});
</script>

@include('vehicles._managed_option_script')
@endsection
