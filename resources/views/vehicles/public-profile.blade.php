<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Profile</title>
    <link rel="stylesheet" href="{{ asset('css/vehicle-public.css') }}">
</head>
<body>
    <div class="container">
        <img src="{{ asset('images/logo.png') }}" alt="Logo" class="logo">
        <h2>Vehicle Profile - {{ $vehicle->plate_number }}</h2>
        <p>Type: {{ $vehicle->vehicle_type }}</p>
        <p>Model: {{ $vehicle->classification_model }}</p>
        <p>Assigned: {{ $vehicle->assigned_to }}</p>
        <p>Status: {{ $vehicle->status }}</p>
        <h3>OR/CR and Registration History</h3>
        @foreach($vehicle->registrations as $r)
            <p>OR: {{ $r->or_number }} | CR: {{ $r->cr_number }} | {{ $r->issue_date }} - {{ $r->expiry_date }}</p>
        @endforeach
        <h3>Insurance History</h3>
        @foreach($vehicle->insurances as $i)
            <p>{{ $i->provider }} | {{ $i->policy_number }} | {{ $i->issue_date }} - {{ $i->expiry_date }}</p>
        @endforeach
    </div>
</body>
</html>
