@extends('public.layouts.app')

@section('title', 'Email Verified | Rentsifer')

@section('content')
<section class="ev-page ev-success-page">
    <div class="ev-glow ev-glow-a"></div>
    <div class="ev-glow ev-glow-b"></div>

    <div class="ev-card ev-success-card">
        <div class="ev-icon ev-success-icon" aria-hidden="true">
            <svg viewBox="0 0 64 64" fill="none">
                <circle cx="32" cy="32" r="23" stroke="currentColor" stroke-width="2.5"/>
                <path d="m20 32 8 8 17-18" stroke="#38c8bd" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>

        <span class="ev-kicker">YOU'RE ALL SET</span>
        <h1>Email <em>verified.</em></h1>

        <p class="ev-description">
            Your email address has been successfully verified.
            Your Rentsifer account is now ready to use.
        </p>

        <a href="{{ url('/login') }}" class="ev-submit ev-success-cta">
            <span>Continue to login</span>
            <span aria-hidden="true">→</span>
        </a>

        <a class="ev-back-link" href="{{ route('home') }}">Back to homepage</a>
    </div>
</section>
@endsection