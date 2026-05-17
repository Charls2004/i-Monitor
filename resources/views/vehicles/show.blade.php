@extends('layouts.app')
@section('title', 'Vehicle Profile')
@section('page_css', asset('css/vehicle-profile.css'))
@section('content')
<section class="profile-card">
    <h3>Vehicle Profile: {{ $vehicle->plate_number }}</h3>
    <p><strong>Type:</strong> {{ $vehicle->vehicle_type }}</p>
    <p><strong>Model:</strong> {{ $vehicle->classification_model }}</p>
    <p><strong>Assigned:</strong> {{ $vehicle->assigned_to }}</p>
    <p><strong>Specifications:</strong> {{ $vehicle->specifications }}</p>
    <p><strong>Status:</strong> {{ $vehicle->status }}</p>
    @if($vehicle->qr_code_url)
        <img src="{{ $vehicle->qr_code_url }}" class="qr-large" alt="Vehicle QR">
    @endif
</section>

<section class="history-card">
    <h4>Registration History</h4>
    @foreach($vehicle->registrations as $item)
        <p>OR: {{ $item->or_number }}, CR: {{ $item->cr_number }}, Expiry: {{ $item->expiry_date }}</p>
    @endforeach

    <h4>Insurance History</h4>
    @foreach($vehicle->insurances as $item)
        <p>Provider: {{ $item->provider }}, Policy: {{ $item->policy_number }}, Expiry: {{ $item->expiry_date }}</p>
    @endforeach
</section>
@endsection
