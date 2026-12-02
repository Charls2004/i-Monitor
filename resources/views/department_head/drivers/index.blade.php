@extends('layouts.app')
@section('title', 'My Department Drivers')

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
@if($existingDriver ?? null)
    <div class="mb-4 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
        <p><strong>Existing driver:</strong> {{ $existingDriver->name }} uses {{ $existingDriver->email }}.</p>
        <a href="{{ route('department-head.drivers.edit', $existingDriver) }}" class="font-semibold underline">Edit this account</a>
    </div>
@endif
<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">My Department Drivers</h2>
        <p class="text-sm text-gray-500">Manage drivers assigned to <strong>{{ $department }}</strong>.</p>
    </div>
    @include('partials.list-filter-open', [
        'action' => route('department-head.drivers.index'),
        'search' => $search ?? '',
        'searchPlaceholder' => 'Search name or email...',
        'liveSearch' => true,
        'liveSearchResults' => '#departmentDriversLiveResults',
        'liveSearchDefaults' => ['sort' => 'name_asc'],
    ])
        <select name="sort" onchange="this.form.submit()" class="im-filter-select">
            <option value="name_asc"  {{ ($sort ?? '') == 'name_asc'   ? 'selected' : '' }}>Sort by Name (A-Z)</option>
            <option value="name_desc" {{ ($sort ?? '') == 'name_desc'  ? 'selected' : '' }}>Sort by Name (Z-A)</option>
            <option value="email_asc" {{ ($sort ?? '') == 'email_asc'  ? 'selected' : '' }}>Sort by Email (A-Z)</option>
            <option value="email_desc"{{ ($sort ?? '') == 'email_desc' ? 'selected' : '' }}>Sort by Email (Z-A)</option>
        </select>
    @include('partials.list-filter-close', [
        'action' => route('department-head.drivers.index'),
        'search' => $search ?? '',
        'clearUrl' => route('department-head.drivers.index'),
        'liveSearch' => true,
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
                    <h3>Add New Driver</h3>
                    <p>Create a driver account for <strong>{{ $department }}</strong>.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('department-head.drivers.store') }}" class="maint-record-form">
                @csrf
                <div class="maint-field">
                    <label class="maint-field__label">Full Name</label>
                    <div class="maint-field__box"><input type="text" name="name" value="{{ old('name') }}" data-uppercase-name required></div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Email Address</label>
                    <div class="maint-field__box"><input type="email" name="email" value="{{ old('email') }}" required></div>
                </div>
                <p class="maint-field__hint mt-1">The driver will be automatically assigned to the <strong>{{ $department }}</strong> department.</p>
                <button type="submit" class="maint-btn-submit mt-3">Create Driver</button>
            </form>
        </div>
    </div>

    <div id="departmentDriversLiveResults" class="lg:col-span-2">
        <div class="maint-table-card">
            <div class="maint-table-card__header">
                <h3>Department Drivers</h3>
                <span class="maint-badge maint-badge--info">{{ $drivers->count() }} drivers</span>
            </div>
            <div class="maint-table-card__scroll overflow-x-auto w-full">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Name</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($drivers as $driver)
                            <tr class="hover:bg-gray-50/80 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="h-8 w-8 rounded-full bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center text-slate-600 font-bold text-sm">{{ substr($driver->name, 0, 1) }}</div>
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">{{ $driver->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $driver->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($driver->is_active)
                                        <span class="maint-badge maint-badge--success">Active</span>
                                    @else
                                        <span class="maint-badge maint-badge--danger">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="maint-row-actions">
                                        <a href="{{ route('department-head.drivers.vehicles', $driver) }}" class="maint-btn-action text-xs">Vehicles</a>
                                        <a href="{{ route('department-head.drivers.edit', $driver) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit driver" aria-label="Edit {{ $driver->name }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                        <form method="POST" action="{{ route('department-head.drivers.toggle-active', $driver) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="maint-icon-btn {{ $driver->is_active ? 'maint-icon-btn--deactivate' : 'maint-icon-btn--restore' }}" title="{{ $driver->is_active ? 'Deactivate' : 'Activate' }} driver" aria-label="{{ $driver->is_active ? 'Deactivate' : 'Activate' }} {{ $driver->name }}">
                                                @if($driver->is_active)
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                @else
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                @endif
                                            </button>
                                        </form>
                                        <form
                                            method="POST"
                                            action="{{ route('department-head.drivers.destroy', $driver) }}"
                                            class="confirm-action inline"
                                            data-confirm-title="Delete this item?"
                                            data-confirm-message="This action cannot be undone."
                                            data-confirm-text="Delete"
                                            data-cancel-text="Cancel"
                                            data-confirm-variant="danger"
                                            data-record="{{ $driver->name }}"
                                        >
                                            @csrf @method('DELETE')
                                            <button type="submit" class="maint-icon-btn maint-icon-btn--delete" title="Delete driver" aria-label="Delete {{ $driver->name }}">
                                                @include('partials.action-icons', ['name' => 'delete'])
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-10 text-center text-sm text-gray-400">No drivers found for your department.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
