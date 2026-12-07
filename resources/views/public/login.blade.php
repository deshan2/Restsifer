@extends('public.layouts.app')

@section('title', 'Login | Rentsifer')

@section('content')
<div class="lg-page">

    <div class="lg-bg" aria-hidden="true">
        <span class="lg-grid"></span>
        <span class="lg-orb lg-orb-a"></span>
        <span class="lg-orb lg-orb-b"></span>
    </div>

    <div class="lg-container">

        <!-- LEFT VISUAL PANEL -->
        <section class="lg-visual">
            <div class="lg-visual-glow"></div>

            <div class="lg-visual-content">
                <span class="lg-eyebrow">
                    <span class="lg-eyebrow-dot"></span>
                    WELCOME TO RENTSIFER
                </span>

                <h1>
                    Find your<br>
                    place to<br>
                    <em>belong.</em>
                </h1>

                <p>
                    Discover a better way to find your next home.
                    Sign in and continue your property journey with Rentsifer.
                </p>

                <ul class="lg-steps" aria-hidden="true">
                    <li><span>1</span> Discover</li>
                    <li><span>2</span> Connect</li>
                    <li><span>3</span> Move in</li>
                </ul>

                <div class="lg-visual-note">
                    <div class="lg-note-mark">r<i>.</i></div>
                    <div>
                        <strong>Your next chapter starts here.</strong>
                        <small>Discover. Connect. Move in.</small>
                    </div>
                </div>
            </div>
        </section>

        <!-- RIGHT LOGIN PANEL -->
        <section class="lg-form-panel">

            <div class="lg-form-heading">
                <a class="lg-brand" href="{{ route('home') }}" aria-label="Rentsifer home">
                    <span class="lg-brand-mark">r<i>.</i></span>
                    <span>rentsifer</span>
                </a>
                <span class="lg-form-kicker">YOUR ACCOUNT</span>
                <h2>Welcome <em>back.</em></h2>
                <p>Enter your details to sign in to your account.</p>
            </div>

            <div id="lg-alert" class="lg-alert" role="alert" aria-live="polite" hidden></div>

            <form id="lg-login-form" class="lg-form" novalidate>

                <div class="lg-field">
                    <label for="lg-email">Email address</label>

                    <input
                        type="email"
                        id="lg-email"
                        name="email"
                        placeholder="you@example.com"
                        autocomplete="email"
                        required
                    >

                    <span class="lg-field-error"></span>
                </div>

                <div class="lg-field">

                    <div class="lg-password-label">
                        <label for="lg-password">Password</label>
                        <a href="{{ url('/forgot-password') }}">Forgot password?</a>
                    </div>

                    <div class="lg-password-wrap">
                        <input
                            type="password"
                            id="lg-password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            id="lg-password-toggle"
                            class="lg-password-toggle"
                            aria-label="Show password"
                            aria-pressed="false"
                        >
                            Show
                        </button>
                    </div>

                    <span class="lg-caps" id="lg-caps" hidden>Caps Lock is on</span>
                    <span class="lg-field-error"></span>
                </div>

                <button type="submit" id="lg-submit" class="lg-submit">
                    <span class="lg-submit-text">Sign in to your account</span>
                    <span class="lg-submit-arrow">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </span>
                </button>

            </form>

            <div class="lg-register-prompt">
                <span>Don't have an account?</span>
                <a href="{{ url('/register') }}">Create an account</a>
            </div>

            <p class="lg-security-note">
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4"/></svg>
                Your account security matters. Always keep your login
                credentials private and secure.
            </p>

        </section>
    </div>

    <script>
    (function () {
        var pw = document.getElementById('lg-password');
        var caps = document.getElementById('lg-caps');
        if (!pw || !caps) return;
        function check(e) {
            if (e.getModifierState) caps.hidden = !e.getModifierState('CapsLock');
        }
        pw.addEventListener('keydown', check);
        pw.addEventListener('keyup', check);
        pw.addEventListener('blur', function () { caps.hidden = true; });
    })();
    </script>
</div>
@endsection