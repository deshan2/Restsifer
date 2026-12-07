@extends('public.layouts.app')

@section('title', 'Reset Password | Rentsifer')

@section('content')
<div class="pr-page">
    <div class="pr-container">

        <section class="pr-visual pr-visual-reset">
            <div class="pr-visual-glow"></div>
            <div class="pr-visual-content">
                <span class="pr-eyebrow"><span></span> SECURE YOUR ACCOUNT</span>
                <h1>Make it<br>stronger.<br><em>Move forward.</em></h1>
                <p>Create a new password to protect your account and continue your property journey with confidence.</p>

                <div class="pr-visual-note">
                    <div class="pr-mark">r<i>.</i></div>
                    <div>
                        <strong>A safer way back home.</strong>
                        <small>Simple. Secure. Rentsifer.</small>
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

                <span class="pr-kicker">NEW PASSWORD</span>
                <div class="pr-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <rect x="4" y="10" width="16" height="11" rx="2.5"/>
                        <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                        <path d="M12 14v3"/>
                    </svg>
                </div>

                <h2>Create a new <em>password.</em></h2>
                <p>Choose a strong password that you haven't used before.</p>
            </div>

            <div id="rp-alert" class="pr-alert" role="alert" aria-live="polite" hidden></div>

            <div id="rp-success" class="pr-success" role="status" aria-live="polite" hidden>
                <span class="pr-success-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                        <path d="m5 12 4 4L19 6"/>
                    </svg>
                </span>
                <div>
                    <strong>Password updated</strong>
                    <p>Your password has been changed successfully. You can now sign in with your new password.</p>
                </div>
            </div>

            <form id="rp-form" class="pr-form" novalidate>
                <input type="hidden" id="rp-token" value="{{ $token }}">

                <div class="pr-field">
                    <label for="rp-email">Email address</label>
                    <input
                        type="email"
                        id="rp-email"
                        name="email"
                        value="{{ $email }}"
                        placeholder="you@example.com"
                        autocomplete="email"
                        required
                    >
                    <span class="pr-field-error" id="rp-email-error"></span>
                </div>

                <div class="pr-field">
                    <label for="rp-password">New password</label>
                    <div class="pr-password-wrap">
                        <input
                            type="password"
                            id="rp-password"
                            name="password"
                            placeholder="At least 8 characters"
                            autocomplete="new-password"
                            required
                        >
                        <button type="button" class="pr-toggle" data-password-toggle="rp-password" aria-label="Show password">Show</button>
                    </div>
                    <span class="pr-field-error" id="rp-password-error"></span>
                    <small class="pr-hint">Use at least 8 characters for your password.</small>
                </div>

                <div class="pr-field">
                    <label for="rp-confirm">Confirm new password</label>
                    <div class="pr-password-wrap">
                        <input
                            type="password"
                            id="rp-confirm"
                            name="password_confirmation"
                            placeholder="Enter your new password again"
                            autocomplete="new-password"
                            required
                        >
                        <button type="button" class="pr-toggle" data-password-toggle="rp-confirm" aria-label="Show password">Show</button>
                    </div>
                    <span class="pr-field-error" id="rp-confirm-error"></span>
                </div>

                <button type="submit" id="rp-submit" class="pr-submit">
                    <span id="rp-submit-text">Update password</span>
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
                Never share your password or reset link with anyone.
            </p>
        </section>
    </div>
</div>
@endsection