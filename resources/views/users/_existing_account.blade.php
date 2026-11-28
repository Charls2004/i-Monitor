@if($existingAccount)
    @php
        $roleLabel = match ($existingAccount->role) {
            'admin' => 'Administrator',
            'staff1' => 'Registration',
            'staff2' => 'Maintenance',
            'fuel_staff' => 'Fuel Staff',
            'department_head' => 'Department Head',
            'driver' => 'Driver',
            default => ucfirst(str_replace('_', ' ', $existingAccount->role)),
        };
        $editUrl = match ($existingAccount->role) {
            'department_head' => route('department-users.edit', $existingAccount),
            'driver' => null,
            default => route('users.edit', $existingAccount),
        };
    @endphp
    <div class="mb-4 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
        <p><strong>Existing account:</strong> {{ $existingAccount->name }} ({{ $roleLabel }}) uses {{ $existingAccount->email }}.</p>
        @if($editUrl)
            <a href="{{ $editUrl }}" class="font-semibold underline">Edit this account</a>
        @else
            <p>The driver's Department Head manages this account{{ $existingAccount->department ? ' in '.$existingAccount->department : '' }}.</p>
            <a href="{{ route('access-review.index') }}#user-{{ $existingAccount->user_id }}" class="font-semibold underline">View in Access Review</a>
        @endif
    </div>
@endif
