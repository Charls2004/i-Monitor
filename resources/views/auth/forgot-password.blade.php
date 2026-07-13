@extends('layouts.auth')

@section('title', 'Forgot Password')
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
        <h2 class="auth-login-intro__title">Reset Password</h2>
        <p class="auth-login-intro__text">Enter your email address and we will send you a temporary password.</p>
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
            <h2 class="auth-brand-headline">Get back to monitoring your fleet quickly.</h2>
        </div>
        <svg class="auth-wave-divider auth-wave-divider--vertical" viewBox="0 0 160 1080" preserveAspectRatio="none" aria-hidden="true">
            <path d="M160,0 L160,1080 L0,1080 C20,1020 110,960 80,860 C40,720 130,620 90,480 C50,340 130,290 100,180 C70,55 30,110 0,0 Z" fill="currentColor"/>
        </svg>
    </aside>
@endsection

@section('content')
    <div class="auth-login-card">
        @if (session('status'))
            <div style="background-color: #eff6ff; border: 1px solid #93c5fd; color: #1e40af; padding: 14px 18px; border-radius: 8px; margin-bottom: 24px; font-weight: 500; font-size: 14.5px; text-align: justify; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="auth-form">
            @csrf

            <div class="auth-field">
                <label for="email">Email address</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="you@example.com" required autocomplete="email">
            </div>

            <button type="submit" class="auth-submit">
                <span>Send Temporary Password</span>
                <svg class="auth-submit__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>

            <div style="text-align: center; margin-top: 1.5rem;">
                <a href="{{ route('login') }}" style="font-size: 0.9rem; color: var(--secondary, #0f6e8c); text-decoration: none;">&larr; Back to login</a>
            </div>
        </form>

        <p class="auth-login-footnote">GSO Carmen · Secure fleet monitoring</p>
    </div>
@endsection
