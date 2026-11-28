@extends('layouts.app')
@section('title', 'Access Review')

@section('content')
<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">Access Review</h2>
        <p class="text-sm text-gray-500">Review account roles, departments, and coverage.</p>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
    <div class="maint-panel-card p-4">
        <p class="text-sm text-gray-500">Total accounts</p>
        <p class="text-2xl font-bold text-gray-900">{{ $users->count() }}</p>
    </div>
    <div class="maint-panel-card p-4">
        <p class="text-sm text-gray-500">Departments without an active head</p>
        <p class="text-2xl font-bold {{ $departmentsWithoutHead->isEmpty() ? 'text-green-700' : 'text-amber-700' }}">{{ $departmentsWithoutHead->count() }}</p>
    </div>
</div>

<div class="maint-panel-card mb-6">
    <div class="maint-panel-card__header"><h3>Departments without an active Department Head</h3></div>
    <div class="maint-panel-card__body">
        @forelse($departmentsWithoutHead as $department)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 py-2 last:border-0">
                <span class="font-medium text-gray-800">{{ $department->name }}</span>
                <a class="text-sm font-semibold text-blue-700 underline" href="{{ route('department-users.index', ['department' => $department->name]) }}">Add Department Head</a>
            </div>
        @empty
            <p class="text-sm text-green-700">Every active department has an active Department Head.</p>
        @endforelse
    </div>
</div>

@php
    $roleLabels = [
        'admin' => 'Administrators',
        'staff1' => 'Registration Staff',
        'staff2' => 'Maintenance Staff',
        'fuel_staff' => 'Fuel Staff',
        'department_head' => 'Department Heads',
        'driver' => 'Drivers',
    ];
@endphp
@foreach($roleLabels as $role => $label)
    @if(isset($usersByRoleAndDepartment[$role]))
        <div class="maint-panel-card mb-6">
            <div class="maint-panel-card__header">
                <h3>{{ $label }}</h3>
                <span class="maint-badge maint-badge--info">{{ $usersByRoleAndDepartment[$role]->flatten(1)->count() }} accounts</span>
            </div>
            @foreach($usersByRoleAndDepartment[$role] as $departmentName => $departmentUsers)
                <div class="border-t border-gray-200">
                    <h4 class="px-4 py-2 text-sm font-semibold text-gray-700 bg-gray-50">{{ $departmentName }}</h4>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-sm">
                            <thead><tr class="text-left text-gray-500"><th class="px-4 py-2">Name</th><th class="px-4 py-2">Email</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Action</th></tr></thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($departmentUsers as $account)
                                    <tr id="user-{{ $account->user_id }}">
                                        <td class="px-4 py-2 font-medium text-gray-900">{{ $account->name }}</td>
                                        <td class="px-4 py-2 text-gray-700">{{ $account->email }}</td>
                                        <td class="px-4 py-2">{{ $account->is_active ? 'Active' : 'Inactive' }}</td>
                                        <td class="px-4 py-2">
                                            @if($role === 'department_head')
                                                <a class="font-semibold text-blue-700 underline" href="{{ route('department-users.edit', $account) }}">Edit</a>
                                            @elseif($role === 'driver')
                                                <span class="text-gray-500">Managed by Department Head</span>
                                            @else
                                                <a class="font-semibold text-blue-700 underline" href="{{ route('users.edit', $account) }}">Edit</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endforeach
@endsection
