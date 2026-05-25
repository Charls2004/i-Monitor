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
<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">User Management</h2>
        <p class="text-sm text-gray-500 mt-1">Manage system access, roles, and staff accounts.</p>
    </div>
    <form method="GET" action="{{ route('users.index') }}" class="flex flex-col sm:flex-row gap-3 w-full md:w-auto items-stretch sm:items-center">
        <div class="relative">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search name or email..." class="w-full sm:w-64 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm pl-10 px-3 py-2 border">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
        </div>

        <select name="sort" onchange="this.form.submit()" class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border bg-white">
            <option value="name_asc" {{ ($sort ?? '') == 'name_asc' ? 'selected' : '' }}>Sort by Name (A-Z)</option>
            <option value="name_desc" {{ ($sort ?? '') == 'name_desc' ? 'selected' : '' }}>Sort by Name (Z-A)</option>
            <option value="email_asc" {{ ($sort ?? '') == 'email_asc' ? 'selected' : '' }}>Sort by Email (A-Z)</option>
            <option value="email_desc" {{ ($sort ?? '') == 'email_desc' ? 'selected' : '' }}>Sort by Email (Z-A)</option>
            <option value="role" {{ ($sort ?? '') == 'role' ? 'selected' : '' }}>Sort by Role</option>
        </select>

        @if($search ?? false)
            <a href="{{ route('users.index') }}" class="inline-flex items-center justify-center px-3 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">Clear</a>
        @endif

        <button type="submit" class="maint-search-btn inline-flex items-center justify-center px-3 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white">Search</button>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-1">
        <div class="maint-form-card">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon" aria-hidden="true">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                </div>
                <div>
                    <h3>Add New User</h3>
                    <p>Create staff or administrator accounts.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('users.store') }}" class="maint-record-form">
                @csrf
                <div class="maint-field">
                    <label class="maint-field__label">Full Name</label>
                    <div class="maint-field__box"><input type="text" name="name" required></div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Email Address</label>
                    <div class="maint-field__box"><input type="email" name="email" required></div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Password</label>
                    <div class="maint-field__box"><input type="password" name="password" required></div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Role</label>
                    <div class="maint-field__box maint-field__box--plain">
                        <select name="role" required>
                            <option value="admin">Administrator</option>
                            <option value="staff1">Staff 1 (Registration)</option>
                            <option value="staff2">Staff 2 (Maintenance)</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="maint-btn-submit">Create User</button>
            </form>
        </div>
    </div>

    <div class="lg:col-span-2">
        <div class="maint-table-card">
            <div class="maint-table-card__header">
                <h3>System Users</h3>
                <span class="maint-badge maint-badge--info">{{ $users->count() }} accounts</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Name</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Email</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Role</th>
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
                                    @elseif($u->role === 'staff1')
                                        <span class="maint-badge maint-badge--paid">Staff 1</span>
                                    @elseif($u->role === 'staff2')
                                        <span class="maint-badge maint-badge--success">Staff 2</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="maint-row-actions">
                                        <a href="{{ route('users.edit', $u) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit user" aria-label="Edit {{ $u->name }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                        @if(auth()->id() !== $u->user_id)
                                            <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Delete this user?');" class="inline">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="maint-icon-btn maint-icon-btn--delete" title="Delete user" aria-label="Delete {{ $u->name }}">@include('partials.action-icons', ['name' => 'delete'])</button>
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
