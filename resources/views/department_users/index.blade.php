@extends('layouts.app')
@section('title', 'Department User Management')

@section('page_css')
<style>
/* Stack panels on tablet/mobile */
@media (max-width: 1023px) {
    .dept-layout-row { flex-direction: column !important; }
    .dept-layout-row .dept-form-col { width: 100% !important; flex: none !important; }
}
</style>
@endsection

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
        <p class="text-sm text-gray-500">Manage Department Heads and assign their departments. Drivers are managed by their Department Head.</p>
    </div>
    @include('partials.list-filter-open', [
        'action' => route('department-users.index'),
        'search' => $search ?? '',
        'searchPlaceholder' => 'Search name, email, or dept...',
        'liveSearch' => true,
        'liveSearchResults' => '#departmentUsersLiveResults',
        'liveSearchDefaults' => ['sort' => 'name_asc'],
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
        'liveSearch' => true,
    ])
</div>

<div class="dept-layout-row" style="display:flex; flex-direction:row; align-items:flex-start; gap:1.5rem;">
    <div class="dept-form-col" style="flex: 0 0 260px; width:260px; min-width:260px; max-width:260px;">
        <div class="maint-form-card">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon" aria-hidden="true">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                </div>
                <div>
                    <h3>Add New Department Head</h3>
                    <p>Create a Department Head account and assign a department.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('department-users.store') }}" class="maint-record-form" id="add-user-form">
                @csrf
                <div class="maint-field">
                    <label class="maint-field__label">Full Name</label>
                    <div class="maint-field__box"><input type="text" name="name" value="{{ old('name') }}" data-uppercase-name required></div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Email Address</label>
                    <div class="maint-field__box"><input type="email" name="email" value="{{ old('email') }}" required></div>
                </div>

                <input type="hidden" name="role" value="department_head">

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

                <button type="submit" class="maint-btn-submit mt-2">Create Department Head</button>
            </form>
        </div>
    </div>

    <div id="departmentUsersLiveResults" style="flex:1; min-width:0;">
        <div class="maint-table-card">
            <div class="maint-table-card__header">
                <h3>Department Users</h3>
                <span class="maint-badge maint-badge--info">{{ $users->count() }} accounts</span>
            </div>
            <div class="maint-table-card__scroll w-full">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Name</th>
                            <th scope="col" class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Role</th>
                            <th scope="col" class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Department</th>
                            <th scope="col" class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Assigned Vehicles</th>
                            <th scope="col" class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-3 py-3 text-right text-xs font-medium uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($users as $u)
                            @php
                                $deptVehicles = $allVehicles->filter(fn($v) => strtolower(trim($v->department ?? '')) === strtolower(trim($u->department ?? '')));
                            @endphp
                            <tr class="hover:bg-gray-50/80 transition-colors cursor-pointer" onclick="toggleDeptAccordion('dept-row-{{ $u->user_id }}', event)">
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-3">
                                        <button type="button" class="text-gray-400 hover:text-gray-600 transition-transform duration-200" id="chevron-{{ $u->user_id }}">
                                            <svg class="h-4 w-4 transform transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                        <div class="h-8 w-8 rounded-full bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center text-slate-600 font-bold text-sm">{{ substr($u->name, 0, 1) }}</div>
                                        <div>
                                            <div class="text-sm font-semibold text-gray-900">{{ $u->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $u->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    @if($u->canSwitchRole())
                                        <span class="maint-badge maint-badge--paid">DEPT HEAD</span>
                                        <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold bg-blue-100 text-blue-800 border border-blue-300 ml-1">DUAL ROLE</span>
                                    @elseif($u->role === 'department_head')
                                        <span class="maint-badge maint-badge--paid">DEPT HEAD</span>
                                    @elseif($u->role === 'driver')
                                        <span class="maint-badge maint-badge--info">Driver</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-sm font-semibold text-gray-800">{{ $u->department ?: '—' }}</td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200/60 shadow-sm">
                                        <svg class="h-3.5 w-3.5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
                                            <circle cx="7" cy="17" r="2"/>
                                            <path d="M9 17h6"/>
                                            <circle cx="17" cy="17" r="2"/>
                                        </svg>
                                        {{ $deptVehicles->count() }} vehicles
                                    </span>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    @if($u->is_active)
                                        <span class="maint-badge maint-badge--success">ACTIVE</span>
                                    @else
                                        <span class="maint-badge maint-badge--danger">INACTIVE</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-right" onclick="event.stopPropagation()">
                                    <div class="maint-row-actions">
                                        <a href="{{ route('department-users.edit', $u) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit user" aria-label="Edit {{ $u->name }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                        @if(auth()->id() !== $u->user_id)
                                            <form method="POST" action="{{ route('department-users.toggle-active', $u) }}" class="inline">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="maint-icon-btn {{ $u->is_active ? 'maint-icon-btn--deactivate' : 'maint-icon-btn--restore' }}" title="{{ $u->is_active ? 'Deactivate' : 'Activate' }} user" aria-label="{{ $u->is_active ? 'Deactivate' : 'Activate' }} {{ $u->name }}">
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

                            {{-- EXPANDABLE VEHICLE DROPDOWN TABLE ROW --}}
                            <tr id="dept-row-{{ $u->user_id }}" class="hidden bg-slate-50/70 border-t border-b border-slate-200/80 transition-all">
                                <td colspan="6" class="p-4 sm:p-6">
                                    <div class="bg-white rounded-xl border border-slate-200/90 shadow-sm p-4 sm:p-5">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
                                            <div>
                                                <h4 class="text-sm font-bold text-slate-900 tracking-tight uppercase">
                                                    VEHICLES ASSIGNED TO {{ strtoupper($u->department ?: 'UNASSIGNED') }}
                                                </h4>
                                            </div>
                                            @if($u->department)
                                                <button type="button" 
                                                        onclick="openAssignVehicleModal('{{ $u->department }}', '{{ $u->name }}')" 
                                                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 transition-colors shadow-sm">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                                    + Assign Vehicle
                                                </button>
                                            @endif
                                        </div>

                                        @if($deptVehicles->count() > 0)
                                            <div class="overflow-x-auto rounded-lg border border-slate-100">
                                                <table class="min-w-full divide-y divide-slate-100">
                                                    <thead class="bg-slate-50/80">
                                                        <tr>
                                                            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Vehicle</th>
                                                            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Model</th>
                                                            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Plate No.</th>
                                                            <th scope="col" class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                                                            <th scope="col" class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Action</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="bg-white divide-y divide-slate-100">
                                                        @foreach($deptVehicles as $v)
                                                            <tr class="hover:bg-slate-50/50 transition-colors">
                                                                <td class="px-4 py-3 whitespace-nowrap">
                                                                    <div class="flex items-center gap-3">
                                                                        <div class="h-8 w-8 rounded-lg bg-blue-50 border border-blue-200/50 flex items-center justify-center text-blue-600">
                                                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
                                                                                <circle cx="7" cy="17" r="2"/>
                                                                                <path d="M9 17h6"/>
                                                                                <circle cx="17" cy="17" r="2"/>
                                                                            </svg>
                                                                        </div>
                                                                        <span class="text-sm font-semibold text-slate-900">{{ $v->specific_vehicle_type ?: ucfirst($v->vehicle_type) }}</span>
                                                                    </div>
                                                                </td>
                                                                <td class="px-4 py-3 whitespace-nowrap text-sm text-slate-600">{{ $v->specific_vehicle_type ?: ucfirst($v->vehicle_type) }}</td>
                                                                <td class="px-4 py-3 text-sm font-semibold text-slate-700 break-words">{{ $v->vehicle_display_identifier }}</td>
                                                                <td class="px-4 py-3 whitespace-nowrap">
                                                                    @if(strtolower($v->status) === 'available' || strtolower($v->status) === 'active')
                                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                                                            Available
                                                                        </span>
                                                                    @elseif(strtolower($v->status) === 'in maintenance' || strtolower($v->status) === 'maintenance')
                                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200/60">
                                                                            In Maintenance
                                                                        </span>
                                                                    @else
                                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                                                            {{ ucfirst($v->status ?? 'Available') }}
                                                                        </span>
                                                                    @endif
                                                                </td>
                                                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                                                    <form method="POST" action="{{ route('department-users.remove-vehicle', $v->vehicle_id) }}" class="inline confirm-action" data-confirm-title="Remove this vehicle?" data-confirm-message="It will be removed from the department's vehicle list." data-confirm-text="Remove" data-cancel-text="Cancel" data-confirm-variant="danger" data-record="{{ $v->vehicle_display_identifier }}">
                                                                        @csrf @method('DELETE')
                                                                        <button type="submit" class="maint-icon-btn maint-icon-btn--delete maint-icon-btn--labeled" title="Remove vehicle" aria-label="Remove {{ $v->vehicle_display_identifier }} from department">
                                                                            Remove
                                                                        </button>
                                                                    </form>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <div class="py-6 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-lg">
                                                No vehicles assigned to {{ $u->department ?: 'this department' }} yet.
                                            </div>
                                        @endif

                                        <div class="mt-3 flex items-center gap-1.5 text-[0.72rem] text-slate-400">
                                            <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                            <span>Only Admin can assign, reassign, or remove vehicles from a department.</span>
                                        </div>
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

{{-- ASSIGN VEHICLE MODAL --}}
<div id="assignVehicleModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-100 transform transition-all">
        <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
            <h3 class="text-base font-bold text-slate-900">Assign Vehicle to Department</h3>
            <button type="button" onclick="closeAssignVehicleModal()" class="text-slate-400 hover:text-slate-600 p-1">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="POST" action="{{ route('department-users.assign-vehicle') }}">
            @csrf
            <input type="hidden" name="department" id="assign_modal_department">

            <div class="mb-4">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Department</label>
                <input type="text" id="assign_modal_department_display" readonly class="w-full px-3 py-2 text-sm bg-slate-100 text-slate-700 rounded-lg border border-slate-200 font-medium">
            </div>

            <div class="mb-6">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Select Vehicle *</label>
                <select name="vehicle_id" required class="w-full px-3 py-2 text-sm bg-white text-slate-800 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Choose a vehicle --</option>
                    @foreach($allVehicles as $v)
                        <option value="{{ $v->vehicle_id }}">
                            {{ $v->specific_vehicle_type ?: ucfirst($v->vehicle_type) }} ({{ $v->vehicle_display_identifier }}) {{ $v->department ? '— Currently: ' . $v->department : '— Unassigned' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" onclick="closeAssignVehicleModal()" class="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">Cancel</button>
                <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors shadow-sm">Assign Vehicle</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleAddDeptHead() {
    const form = document.getElementById('add-dept-head-form');
    const chevron = document.getElementById('add-dept-head-chevron');
    const isHidden = form.classList.contains('hidden');
    form.classList.toggle('hidden');
    chevron.style.transform = isHidden ? 'rotate(180deg)' : 'rotate(0deg)';
}

function toggleDeptAccordion(rowId, event) {
    const row = document.getElementById(rowId);
    if (!row) return;
    const isHidden = row.classList.contains('hidden');
    
    // Close all open rows first if desired or just toggle this one
    row.classList.toggle('hidden');
    
    const userId = rowId.replace('dept-row-', '');
    const chevron = document.getElementById('chevron-' + userId);
    if (chevron) {
        chevron.style.transform = isHidden ? 'rotate(180deg)' : 'rotate(0deg)';
    }
}

function openAssignVehicleModal(department, headName) {
    document.getElementById('assign_modal_department').value = department;
    document.getElementById('assign_modal_department_display').value = department + ' (Head: ' + headName + ')';
    document.getElementById('assignVehicleModal').classList.remove('hidden');
}

function closeAssignVehicleModal() {
    document.getElementById('assignVehicleModal').classList.add('hidden');
}
</script>

@include('vehicles._managed_option_script')
@endsection
