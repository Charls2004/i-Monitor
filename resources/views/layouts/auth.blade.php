<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') - i-Monitor</title>
    <link rel="stylesheet" href="@yield('css_file')">
    @yield('head_extras')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif; }
        button, input, select, textarea { font-family: inherit; }
    </style>
    @stack('styles')
</head>
<body @hasSection('body_class') class="@yield('body_class')" @endif>
    <div class="auth-wrapper @yield('wrapper_class')">
        @yield('split_brand')
        @hasSection('split_brand')
        <div class="auth-panel">
        @endif
            <div class="auth-card">
            @if (! View::hasSection('hide_card_branding'))
                <div class="logo-container">
                    <img src="{{ asset('images/logo.png') }}" alt="i-Monitor Logo" class="logo-image">
                </div>

                <h1>i-Monitor</h1>
            @endif
            @hasSection('login_header')
                @yield('login_header')
            @else
                <p class="subtitle">@yield('auth_subtitle', 'Vehicle Transaction and Maintenance Tracking System')</p>
            @endif

            @if (session('success'))
                <div class="alert-success">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert-error">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
            </div>
        @hasSection('split_brand')
        </div>
        @endif
    </div>
    @stack('scripts')
</body>
</html>
