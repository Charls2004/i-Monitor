@php($details = $notification->data['details'] ?? [])
<div class="text-sm text-gray-600 mt-1 whitespace-normal break-words">
    @foreach([
        'Slip' => 'slip_number', 'Creator' => 'creator', 'Creator department' => 'creator_department',
        'Driver' => 'driver', 'Driver home' => 'home_department', 'Requesting department' => 'requesting_department',
        'Vehicle' => 'vehicle', 'Vehicle department' => 'vehicle_department', 'Passenger' => 'passenger_name', 'Places' => 'destinations',
        'Purpose' => 'purpose', 'Quantity' => 'quantity', 'Charged to' => 'charged_to', 'Status' => 'status',
    ] as $label => $key)
        @if(filled($details[$key] ?? null))
            <span>{{ $label }}: <strong>{{ $details[$key] }}</strong></span>@if(!$loop->last) <span aria-hidden="true">&middot;</span> @endif
        @endif
    @endforeach
</div>
