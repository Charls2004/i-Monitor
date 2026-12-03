<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $vehicle->vehicle_display_identifier }} — i-Monitor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/imonitor-theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/vehicle-profile.css') }}">
    <style>
        body.public-vehicle-profile {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: linear-gradient(180deg, #f8fafc 0%, #eef2f7 100%);
            color: #1e293b;
        }
        .public-profile-wrap {
            max-width: 40rem;
            width: 100%;
            box-sizing: border-box;
            margin: 0 auto;
            padding: 1.5rem 1rem 2rem;
            overflow-wrap: anywhere;
        }
        .public-profile-brand {
            text-align: center;
            margin-bottom: 1rem;
        }
        .public-profile-brand img {
            height: 3rem;
            width: auto;
        }
    </style>
</head>
<body class="public-vehicle-profile">
    <div class="public-profile-wrap">
        <div class="public-profile-brand">
            <img src="{{ asset('images/logo.png') }}" alt="i-Monitor">
        </div>

        <div class="maint-panel-card">
            <div class="maint-panel-card__header">
                <div>
                    <h3>Vehicle Profile</h3>
                    <p>GSO Carmen · Public record</p>
                </div>
            </div>
            <div class="maint-panel-card__body">
                <h1 class="vehicle-profile__plate">{{ $vehicle->vehicle_display_identifier }}</h1>
                <p class="vehicle-profile__meta">
                    {{ ucfirst(str_replace('_', ' ', $vehicle->vehicle_type)) }} · {{ $vehicle->classification_model }}<br>
                    Assigned to <strong>{{ $vehicle->assigned_to }}</strong>
                </p>
                <div class="vehicle-profile__badges">
                    <span class="maint-badge {{ $vehicle->status === 'serviceable' ? 'maint-badge--success' : 'maint-badge--danger' }}">
                        {{ ucfirst($vehicle->status) }}
                    </span>
                </div>
            </div>
        </div>

        @if($vehicle->registrations->isNotEmpty())
        <div class="maint-table-card" style="margin-top: 1rem;">
            <div class="maint-table-card__header"><h3>Registration</h3></div>
            <div class="maint-panel-card__body" style="padding-top: 0;">
                @foreach($vehicle->registrations->sortByDesc('expiry_date') as $r)
                    <p class="text-sm text-gray-700 mb-2">
                        @if($r->or_number === $r->cr_number)
                            <strong>Registration No.</strong> {{ $r->or_number }}<br>
                        @else
                            <strong>OR</strong> {{ $r->or_number }} · <strong>CR</strong> {{ $r->cr_number }}<br>
                        @endif
                        <span class="text-xs text-gray-500">{{ $r->issue_date }} — {{ $r->expiry_date }}</span>
                    </p>
                @endforeach
            </div>
        </div>
        @endif

        @if($vehicle->insurances->isNotEmpty())
        <div class="maint-table-card" style="margin-top: 1rem;">
            <div class="maint-table-card__header"><h3>Insurance</h3></div>
            <div class="maint-panel-card__body" style="padding-top: 0;">
                @foreach($vehicle->insurances->sortByDesc('expiry_date') as $i)
                    <p class="text-sm text-gray-700 mb-2">
                        <strong>{{ $i->provider }}</strong> · {{ $i->policy_number }}<br>
                        <span class="text-xs text-gray-500">{{ $i->issue_date }} — {{ $i->expiry_date }}</span>
                    </p>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</body>
</html>
