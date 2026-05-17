@extends('layouts.auth')

@section('title', 'Login')
@section('css_file', asset('css/login.css'))
@section('body_class', 'auth-page-login')
@section('wrapper_class', 'auth-wrapper--split')

@section('head_extras')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">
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
            <path d="M0,0 C35,110 75,55 105,200 C135,345 55,390 95,530 C135,670 45,760 85,900 C115,1000 20,1045 160,1080 L160,1080 L0,1080 Z" fill="currentColor"/>
        </svg>
        <svg class="auth-wave-divider auth-wave-divider--horizontal" viewBox="0 0 1080 120" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,0 C90,40 180,95 300,55 C420,15 500,105 620,75 C740,45 860,20 980,60 C1040,78 1060,90 1080,100 L1080,120 L0,120 Z" fill="currentColor"/>
        </svg>
    </aside>
@endsection

@section('content')
    <form action="{{ route('login.attempt') }}" method="POST" class="auth-form">
        @csrf
        <label for="email">Email</label>
        <input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="email">

        <label for="password">Password</label>
        <input type="password" name="password" id="password" required autocomplete="current-password">

        <label class="checkbox">
            <input type="checkbox" name="remember">
            Remember me
        </label>

        <button type="submit">Login</button>
    </form>
@endsection
