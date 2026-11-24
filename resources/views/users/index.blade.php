@extends('layouts.app')
@section('title', 'User Management')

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
        <h2 class="text-2xl font-bold text-gray-900">User Management</h2>
        <p class="text-sm text-gray-500">Manage system access, roles, and staff accounts.</p>
    </div>
    @include('partials.list-filter-open', [
        'action' => route('users.index'),
        'search' => $search ?? '',
        'searchPlaceholder' => 'Search name or email...',
        'liveSearch' => true,
        'liveSearchResults' => '#usersLiveResults',
        'liveSearchDefaults' => ['sort' => 'name_asc'],
    ])
        <select name="sort" onchange="this.form.submit()" class="im-filter-select">
            <option value="name_asc" {{ ($sort ?? '') == 'name_asc' ? 'selected' : '' }}>Sort by Name (A-Z)</option>
            <option value="name_desc" {{ ($sort ?? '') == 'name_desc' ? 'selected' : '' }}>Sort by Name (Z-A)</option>
            <option value="email_asc" {{ ($sort ?? '') == 'email_asc' ? 'selected' : '' }}>Sort by Email (A-Z)</option>
            <option value="email_desc" {{ ($sort ?? '') == 'email_desc' ? 'selected' : '' }}>Sort by Email (Z-A)</option>
            <option value="role" {{ ($sort ?? '') == 'role' ? 'selected' : '' }}>Sort by Role</option>
        </select>
    @include('partials.list-filter-close', [
        'action' => route('users.index'),
        'search' => $search ?? '',
        'clearUrl' => route('users.index'),
        'liveSearch' => true,
    ])
</div>

<div class="flex flex-col lg:flex-row items-start gap-6">
    <div class="dept-form-col w-full lg:w-[260px] shrink-0" style="flex: 0 0 260px;">
        <div class="maint-form-card">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon" aria-hidden="true">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                </div>
                <div>
                    <h3>Add New User</h3>
                    <p>Create staff or administrator accounts (not drivers).</p>
                </div>
            </div>
            <form method="POST" action="{{ route('users.store') }}" class="maint-record-form">
                @csrf
                <div class="maint-field">
                    <label class="maint-field__label">Full Name</label>
                    <div class="maint-field__box"><input type="text" name="name" data-uppercase-name required></div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Email Address</label>
                    <div class="maint-field__box"><input type="email" name="email" required></div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">Role</label>
                    <div class="maint-field__box maint-field__box--plain">
                        <select name="role" required>
                            <option value="admin">Administrator</option>
                            <option value="staff1">Registration</option>
                            <option value="staff2">Maintenance</option>
                            <option value="fuel_staff">Fuel Staff</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="maint-btn-submit">Create User</button>
            </form>
        </div>
    </div>

    <div id="usersLiveResults" class="flex-1 w-full min-w-0" style="flex: 1 1 0%; min-width: 0;">
        <div class="maint-table-card">
            <div class="maint-table-card__header">
                <h3>System Users</h3>
                <span class="maint-badge maint-badge--info">{{ $users->count() }} accounts</span>
            </div>
            <div class="maint-table-card__scroll overflow-x-auto w-full">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Name</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Email</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Role</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Assign as OIC</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($users as $u)
                            <tr class="hover:bg-gray-50/80 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="h-8 w-8 rounded-full bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center text-slate-600 font-bold text-sm">{{ substr($u->name, 0, 1) }}</div>
                                        <div class="text-sm font-medium text-gray-900">{{ $u->name }}</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $u->email }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($u->role === 'admin')
                                        <span class="maint-badge maint-badge--info">Admin</span>
                                        @if($u->canSwitchRole())
                                            <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold bg-blue-100 text-blue-800 border border-blue-300 ml-1">DUAL ROLE</span>
                                        @endif
                                    @elseif($u->role === 'staff1')
                                        <span class="maint-badge maint-badge--paid">Registration</span>
                                    @elseif($u->role === 'staff2')
                                        <span class="maint-badge maint-badge--success">Maintenance</span>
                                    @elseif($u->role === 'fuel_staff')
                                        <span class="maint-badge maint-badge--repair">Fuel Staff</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if(auth()->id() !== $u->user_id)
                                        <form method="POST" action="{{ route('users.toggle-active', $u) }}" class="user-oic-form">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="user-oic-switch" role="switch" aria-checked="{{ $u->is_active ? 'true' : 'false' }}" aria-label="{{ $u->is_active ? 'Remove' : 'Assign' }} {{ $u->name }} {{ $u->is_active ? 'from' : 'as' }} OIC" title="{{ $u->is_active ? 'Remove OIC assignment' : 'Assign as OIC' }}">
                                                <span class="user-oic-switch__track" aria-hidden="true"><span class="user-oic-switch__thumb"></span></span>
                                                <span class="user-oic-switch__text">{{ $u->is_active ? 'Assigned' : 'Not assigned' }}</span>
                                            </button>
                                        </form>
                                    @else
                                        <span class="user-oic-switch user-oic-switch--disabled" role="switch" aria-checked="{{ $u->is_active ? 'true' : 'false' }}" aria-label="Your OIC assignment cannot be changed here" aria-disabled="true" title="You cannot change your own OIC assignment">
                                            <span class="user-oic-switch__track" aria-hidden="true"><span class="user-oic-switch__thumb"></span></span>
                                            <span class="user-oic-switch__text">{{ $u->is_active ? 'Assigned' : 'Not assigned' }}</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="maint-row-actions flex-nowrap">
                                        <a href="{{ route('users.edit', $u) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit user" aria-label="Edit {{ $u->name }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                        @if(auth()->id() !== $u->user_id)
                                            <form
                                                method="POST"
                                                action="{{ route('users.destroy', $u) }}"
                                                class="confirm-action inline"
                                                data-confirm-title="Delete this item?"
                                                data-confirm-message="This action cannot be undone."
                                                data-confirm-text="Delete"
                                                data-cancel-text="Cancel"
                                                data-confirm-variant="danger"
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
@endsection
