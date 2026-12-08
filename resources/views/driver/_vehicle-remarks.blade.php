@php
    $unserviceableHistory = $vehicle->status === 'unserviceable'
        && $vehicle->latestStatusHistory?->new_status === 'unserviceable'
        ? $vehicle->latestStatusHistory
        : null;
@endphp
@if(filled($vehicle->remarks))
    <span class="block">{{ $vehicle->remarks }}</span>
@elseif(!$unserviceableHistory)
    <span>—</span>
@endif
@if($unserviceableHistory)
    <span class="block text-xs text-orange-700">Reason: {{ $unserviceableHistory->reason }}@if(filled($unserviceableHistory->details)): {{ $unserviceableHistory->details }}@endif</span>
@endif
