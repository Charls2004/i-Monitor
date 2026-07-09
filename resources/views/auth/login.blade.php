@extends('layouts.auth')

@section('title', 'Login')
@section('css_file', asset('css/login.css'))
@section('body_class', 'auth-page-login')
@section('wrapper_class', 'auth-wrapper--split')
@section('hide_card_branding', true)

@section('head_extras')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
@endsection

@section('login_header')
    <header class="auth-login-intro">
        <h2 class="auth-login-intro__title">Welcome back</h2>
        <p class="auth-login-intro__text">Enter your credentials to access the dashboard.</p>
    </header>
@endsection

@section('split_brand')
    <aside class="auth-brand-panel">
        <div class="auth-brand-bg">
            <span class="auth-brand-orb auth-brand-orb--1"></span>
            <span class="auth-brand-orb auth-brand-orb--2"></span>
            <span class="auth-brand-orb auth-brand-orb--3"></span>
        </div>
        <div class="auth-brand-logo-wrap">
            <span class="auth-brand-logo-backdrop" aria-hidden="true"></span>
            <img src="{{ asset('images/logo.png') }}" alt="i-Monitor" class="auth-brand-logo">
        </div>
        <div class="auth-brand-content">
            <p class="auth-brand-eyebrow">Fleet operations, simplified</p>
            <h2 class="auth-brand-headline">Track every vehicle transaction and maintenance record in one place.</h2>
            <ul class="auth-brand-features">
                <li>Real-time maintenance logs</li>
                <li>Transaction history at a glance</li>
                <li>Secure role-based access</li>
            </ul>
        </div>
        <svg class="auth-wave-divider auth-wave-divider--vertical" viewBox="0 0 160 1080" preserveAspectRatio="none" aria-hidden="true">
            <path d="M160,0 L160,1080 L0,1080 C20,1020 110,960 80,860 C40,720 130,620 90,480 C50,340 130,290 100,180 C70,55 30,110 0,0 Z" fill="currentColor"/>
        </svg>
        <svg class="auth-wave-divider auth-wave-divider--horizontal" viewBox="0 0 1080 120" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,120 L1080,120 L1080,0 C980,60 860,20 740,45 620,75 500,105 380,55 260,95 140,40 0,0 Z" fill="currentColor"/>
        </svg>
    </aside>
@endsection

@section('content')
    <div class="auth-login-card">
        <form action="{{ route('login.attempt') }}" method="POST" class="auth-form">
            @csrf

            <div class="auth-field">
                <label for="email">Email address</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="email">
            </div>

            <div class="auth-field">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <label for="password" style="margin-bottom: 0;">Password</label>
                    <a href="{{ route('password.request') }}" class="auth-forgot-link" style="font-size: 0.85rem; color: var(--secondary, #0f6e8c); text-decoration: none;">Forgot password?</a>
                </div>
                <div class="auth-password-wrap">
                    <input type="password" name="password" id="password" placeholder="••••••••" required autocomplete="current-password">
                    <button type="button" id="togglePassword" class="auth-password-toggle" aria-label="Toggle password visibility">
                        {{-- Eye icon (shown when password is hidden) --}}
                        <svg id="icon-eye" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        {{-- Eye-off icon (shown when password is visible) --}}
                        <svg id="icon-eye-off" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none;">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                            <line x1="1" y1="1" x2="23" y2="23"/>
                        </svg>
                    </button>
                </div>
            </div>

            <label class="checkbox">
                <input type="checkbox" name="remember">
                <span>Remember me on this device</span>
            </label>

            <button type="submit" class="auth-submit">
                <span>Sign in</span>
                <svg class="auth-submit__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </form>

        <p class="auth-login-footnote">GSO Carmen · Secure fleet monitoring</p>
    </div>
@endsection

@push('styles')
<style>
/* ── Password toggle wrapper ─────────────────────────────── */
.auth-password-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.auth-password-wrap input[type="password"],
.auth-password-wrap input[type="text"] {
    width: 100%;
    padding-right: 2.75rem; /* room for the toggle button */
}

.auth-password-toggle {
    position: absolute;
    right: 0.6rem;
    top: 50%;
    transform: translateY(-50%);
    display: flex;
    align-items: center;
    justify-content: center;
    width: 2rem;
    height: 2rem;
    padding: 0;
    border: none;
    background: transparent;
    cursor: pointer;
    color: #94a3b8;
    border-radius: 6px;
    transition: color 0.18s ease, background 0.18s ease;
    flex-shrink: 0;
    line-height: 1;
}

.auth-password-toggle:hover {
    color: var(--secondary, #0f6e8c);
    background: rgba(15, 110, 140, 0.08);
}

.auth-password-toggle:focus-visible {
    outline: 2px solid var(--secondary, #0f6e8c);
    outline-offset: 2px;
}

.auth-password-toggle svg {
    display: block;
    pointer-events: none;
}
</style>
@endpush

@push('scripts')
<script>
(function () {
    var btn   = document.getElementById('togglePassword');
    var input = document.getElementById('password');
    var eyeOn  = document.getElementById('icon-eye');
    var eyeOff = document.getElementById('icon-eye-off');

    if (!btn || !input) return;

    btn.addEventListener('click', function () {
        var isHidden = input.type === 'password';
        input.type   = isHidden ? 'text' : 'password';
        eyeOn.style.display  = isHidden ? 'none'  : '';
        eyeOff.style.display = isHidden ? ''      : 'none';
        btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
    });
})();
</script>
@endpush
