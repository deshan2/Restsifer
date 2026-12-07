@extends('public.layouts.app')

@section('title', 'Forgot Password | Rentsifer')

@section('content')
<div class="pr-page">
    <div class="pr-container">

        <section class="pr-visual">
            <div class="pr-visual-glow"></div>
            <div class="pr-visual-content">
                <span class="pr-eyebrow"><span></span> ACCOUNT SECURITY</span>
                <h1>A fresh start<br>is just one step<br> <em>away.</em></h1>
                <p>Getting back into your Rentsifer account should be simple and secure. We'll help you get back on track.</p>

                <div class="pr-visual-note">
                    <div class="pr-mark">r<i>.</i></div>
                    <div>
                        <strong>Your next chapter starts here.</strong>
                        <small>Your home journey continues.</small>
                    </div>
                </div>
            </div>
        </section>

        <section class="pr-form-panel">
            <div class="pr-heading">
                <a class="pr-brand" href="{{ route('home') }}">
                    <span class="pr-brand-mark">r<i>.</i></span>
                    <span>rentsifer</span>
                </a>

                <span class="pr-kicker">ACCOUNT RECOVERY</span>
                <div class="pr-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <rect x="3" y="5" width="18" height="14" rx="3"/>
                        <path d="m4 7 8 6 8-6"/>
                        <path d="M16 3v4"/>
                    </svg>
                </div>

                <h2>Forgot your <em>password?</em></h2>
                <p>No worries. Enter the email address linked to your account and we'll send you a secure reset link.</p>
            </div>

            <div id="fp-alert" class="pr-alert" role="alert" aria-live="polite" hidden></div>

            <div id="fp-success" class="pr-success" role="status" aria-live="polite" hidden>
                <span class="pr-success-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                        <path d="m5 12 4 4L19 6"/>
                    </svg>
                </span>
                <div>
                    <strong>Check your inbox</strong>
                    <p>If an account exists for that email, a password reset link has been sent. Please also check your spam folder.</p>
                </div>
            </div>

            <form id="fp-form" class="pr-form" novalidate>
                <div class="pr-field">
                    <label for="fp-email">Email address</label>
                    <input
                        type="email"
                        id="fp-email"
                        name="email"
                        placeholder="you@example.com"
                        autocomplete="email"
                        required
                    >
                    <span class="pr-field-error" id="fp-email-error"></span>
                </div>

                <button type="submit" id="fp-submit" class="pr-submit">
                    <span id="fp-submit-text">Send reset link</span>
                    <span class="pr-submit-arrow">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14M13 6l6 6-6 6"/>
                        </svg>
                    </span>
                </button>
            </form>

            <div class="pr-back">
                <a href="{{ route('login') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5m7 7-7-7 7-7"/>
                    </svg>
                    Back to login
                </a>
            </div>

            <p class="pr-security">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6z"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>
                Your security matters. Reset links are private and time-limited.
            </p>
        </section>
    </div>
</div>
@endsection