@extends('public.layouts.app')

@section('title', 'Create Account | Rentsifer')

@section('content')
<div class="rg-page">

    <div class="rg-bg" aria-hidden="true">
        <span class="rg-grid"></span>
        <span class="rg-orb rg-orb-a"></span>
        <span class="rg-orb rg-orb-b"></span>
    </div>

    <div class="rg-container">

        <!-- LEFT VISUAL PANEL -->
        <section class="rg-visual">
            <div class="rg-visual-glow"></div>

            <div class="rg-visual-content">
                <span class="rg-eyebrow">
                    <span class="rg-eyebrow-dot"></span>
                    JOIN RENTSIFER
                </span>

                <h1>
                    A new home.<br>
                    A fresh<br>
                    <em>beginning.</em>
                </h1>

                <p>
                    Create your Rentsifer account and take the next
                    step towards finding a place that feels like home.
                </p>

                <ul class="rg-perks">
                    <li>
                        <span><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg></span>
                        Explore rental properties that fit your budget
                    </li>
                    <li>
                        <span><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg></span>
                        Understand every detail before you decide
                    </li>
                    <li>
                        <span><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg></span>
                        Connect through the available enquiry options
                    </li>
                </ul>

                <div class="rg-visual-note">
                    <div class="rg-note-mark">r<i>.</i></div>
                    <div>
                        <strong>Your journey starts here.</strong>
                        <small>Discover. Connect. Find your place.</small>
                    </div>
                </div>
            </div>
        </section>

        <!-- RIGHT FORM PANEL -->
        <section class="rg-form-panel">

            <div class="rg-heading">
                <a class="rg-brand" href="{{ route('home') }}" aria-label="Rentsifer home">
                    <span class="rg-brand-mark">r<i>.</i></span>
                    <span>rentsifer</span>
                </a>
                <span class="rg-kicker">CREATE YOUR ACCOUNT</span>
                <h2>Get <em>started.</em></h2>
                <p>Enter your details to create your free account.</p>
            </div>

            <div id="rg-alert" class="rg-alert"
                 role="alert" aria-live="polite" hidden></div>

            <form id="rg-register-form" class="rg-form" novalidate>

                <div class="rg-field">
                    <label for="rg-name">Full name</label>
                    <input
                        type="text"
                        id="rg-name"
                        name="name"
                        placeholder="Enter your full name"
                        autocomplete="name"
                        maxlength="150"
                        required
                    >
                    <span class="rg-error"></span>
                </div>

                <div class="rg-field">
                    <label for="rg-email">Email address</label>
                    <input
                        type="email"
                        id="rg-email"
                        name="email"
                        placeholder="you@example.com"
                        autocomplete="email"
                        maxlength="255"
                        required
                    >
                    <span class="rg-error"></span>
                </div>

                <div class="rg-field">
                    <label for="rg-phone">Phone number</label>
                    <input
                        type="tel"
                        id="rg-phone"
                        name="phone"
                        placeholder="+94 77 123 4567"
                        autocomplete="tel"
                        maxlength="20"
                        required
                    >
                    <span class="rg-error"></span>
                </div>

                <div class="rg-field">
                    <label for="rg-password">Password</label>

                    <div class="rg-password-wrap">
                        <input
                            type="password"
                            id="rg-password"
                            name="password"
                            placeholder="Create a password"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >

                        <button
                            type="button"
                            class="rg-toggle"
                            data-target="rg-password"
                            aria-label="Show password"
                            aria-pressed="false"
                        >Show</button>
                    </div>

                    <span class="rg-hint">
                        <span class="rg-meter" id="rg-meter" data-level="0" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                        <span class="rg-hint-row">
                            <span>Use at least 8 characters.</span>
                            <b id="rg-meter-label"></b>
                        </span>
                    </span>
                    <span class="rg-error"></span>
                </div>

                <div class="rg-field">
                    <label for="rg-confirm-password">
                        Confirm password
                    </label>

                    <div class="rg-password-wrap">
                        <input
                            type="password"
                            id="rg-confirm-password"
                            name="password_confirmation"
                            placeholder="Enter your password again"
                            autocomplete="new-password"
                            required
                        >

                        <button
                            type="button"
                            class="rg-toggle"
                            data-target="rg-confirm-password"
                            aria-label="Show confirm password"
                            aria-pressed="false"
                        >Show</button>
                    </div>

                    <span class="rg-error"></span>
                </div>

                <div class="rg-consent">
                    <input
                        type="checkbox"
                        id="rg-terms"
                        name="terms"
                        required
                    >

                    <label for="rg-terms">
                        I agree to the
                        <a href="{{ url('/legal/terms') }}" target="_blank" rel="noopener">Terms &amp; Conditions</a>
                        and
                        <a href="{{ url('/legal/privacy') }}" target="_blank" rel="noopener">Privacy Policy</a>.
                    </label>
                </div>

                <span id="rg-terms-error" class="rg-error"></span>

                <button type="submit" id="rg-submit" class="rg-submit">
                    <span class="rg-submit-text">Create my account</span>
                    <span class="rg-submit-arrow">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </span>
                </button>

            </form>

            <div class="rg-verification-info">
                <span class="rg-verification-icon" aria-hidden="true">✉</span>
                <div>
                    <strong>Email verification required</strong>
                    <p>After creating your account, we'll send a verification link to your email address. Verify it before signing in.</p>
                </div>
            </div>

            <div class="rg-login-prompt">
                <span>Already have an account?</span>
                <a href="{{ url('/login') }}">Sign in</a>
            </div>

            <p class="rg-security-note">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4"/></svg>
                Your information is handled securely.
                Keep your account credentials private.
            </p>

        </section>
    </div>

    <script>
    (function () {
        var pw = document.getElementById('rg-password');
        var meter = document.getElementById('rg-meter');
        var label = document.getElementById('rg-meter-label');
        if (!pw || !meter || !label) return;

        var names = ['', 'Weak', 'Fair', 'Good', 'Strong'];

        pw.addEventListener('input', function () {
            var v = pw.value, score = 0;
            if (v.length >= 8) score++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
            if (/\d/.test(v)) score++;
            if (/[^A-Za-z0-9]/.test(v) || v.length >= 14) score++;
            if (!v.length) score = 0;
            if (v.length && v.length < 8) score = Math.min(score, 1);
            meter.setAttribute('data-level', score);
            label.textContent = names[score];
        });
    })();
    </script>
</div>
@endsection