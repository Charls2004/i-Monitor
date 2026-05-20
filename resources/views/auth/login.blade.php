@extends('layouts.auth')

@section('title', 'Login')
@section('css_file', asset('css/login.css'))
@section('body_class', 'auth-page-login')
@section('wrapper_class', 'auth-wrapper--split')
@section('hide_card_branding', true)

@section('head_extras')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">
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
                <label for="password">Password</label>
                <input type="password" name="password" id="password" placeholder="••••••••" required autocomplete="current-password">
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
