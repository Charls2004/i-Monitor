@php
    $details = is_array($notification->data) ? $notification->data : [];
    $changes = is_array($details['changes'] ?? null) ? $details['changes'] : [];
@endphp

<div class="text-sm text-gray-600 mt-0.5 whitespace-normal break-words">
    <strong>{{ $details['editor_role'] ?? 'User' }} {{ $details['editor_name'] ?? 'Unknown' }}</strong>
    edited request <strong>{{ $details['reference'] ?? 'N/A' }}</strong>
    for vehicle <strong>{{ $details['vehicle'] ?? 'N/A' }}</strong>.

    @if($changes !== [])
        <ul class="mt-1 space-y-0.5">
            @foreach($changes as $change)
                <li>
                    <strong>{{ $change['label'] ?? 'Field' }}</strong>:
                    {{ $change['old'] ?? 'None' }} &rarr; {{ $change['new'] ?? 'None' }}
                </li>
            @endforeach
        </ul>
    @endif
</div>
