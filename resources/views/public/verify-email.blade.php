@extends('public.layouts.app')

@section('title', 'Verify Your Email | Rentsifer')

@section('content')
<section class="ev-page">
    <div class="ev-glow ev-glow-a"></div>
    <div class="ev-glow ev-glow-b"></div>

    <div class="ev-card">
        <div class="ev-icon" aria-hidden="true">
            <svg viewBox="0 0 64 64" fill="none">
                <rect x="9" y="15" width="46" height="34" rx="8" stroke="currentColor" stroke-width="2.5"/>
                <path d="m12 20 20 16 20-16" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="49" cy="46" r="10" fill="#102641" stroke="#38c8bd" stroke-width="2.5"/>
                <path d="m45 46 3 3 5-6" stroke="#38c8bd" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>

        <span class="ev-kicker">ONE LAST STEP</span>
        <h1>Verify your <em>email.</em></h1>

        <p class="ev-description">
            Your Rentsifer account is almost ready. Open the verification link
            we sent to your email address to activate your account.
        </p>

        @if(request('status') === 'invalid')
            <div class="ev-notice ev-notice-warning" role="alert">
                This verification link is invalid or has expired. Request a new link below.
            </div>
        @endif

        <div id="ev-alert" class="ev-notice ev-notice-warning" role="alert" aria-live="polite" hidden></div>
        <div id="ev-success" class="ev-notice ev-notice-success" role="status" aria-live="polite" hidden></div>

        <div class="ev-divider"><span>Didn't receive the email?</span></div>

        <form id="ev-form" class="ev-form" novalidate>
            <div class="ev-field">
                <label for="ev-email">Email address</label>
                <input
                    type="email"
                    id="ev-email"
                    name="email"
                    placeholder="you@example.com"
                    autocomplete="email"
                    required
                >
                <span id="ev-email-error" class="ev-field-error"></span>
            </div>

            <button type="submit" id="ev-submit" class="ev-submit">
                <span id="ev-submit-text">Resend verification email</span>
                <span aria-hidden="true">→</span>
            </button>
        </form>

        <p class="ev-footnote">
            For your security, verification links are temporary. If the link expires,
            you can request another one here.
        </p>

        <a class="ev-back-link" href="{{ url('/login') }}">Already verified? Sign in</a>
    </div>
</section>
@endsection