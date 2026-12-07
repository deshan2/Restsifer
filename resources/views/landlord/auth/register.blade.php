@php
    $loginUrl    = Route::has('landlord.login') ? route('landlord.login') : url('/landlord/login');
    $registerUrl = Route::has('landlord.register') ? route('landlord.register') : url('/landlord/register');
    $homeUrl     = url('/');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Landlord Registration | Rentsifer</title>
    @vite(['resources/css/landlord.css', 'resources/js/landlord.js'])
</head>
<body class="landlord-body lauth-body">
    @include('landlord.auth._scene')

    <main class="lauth-shell lauth-shell-wide">
        <a class="lauth-back" href="{{ $homeUrl }}">&larr; Back to Rentsifer</a>

        <section class="lauth-card">
            <div class="lauth-brand">
                <span class="lauth-brand-mark">R</span>
                <div>
                    <strong>Rentsifer</strong>
                    <small>LANDLORD PORTAL</small>
                </div>
            </div>

            <div class="lauth-heading">
                <h1>Create your landlord account</h1>
                <p>List your properties, find verified tenants and collect rent in one place.</p>
            </div>

            <div class="lauth-approval-note">
                <strong>Accounts are reviewed before activation</strong>
                <span>After you register, our team checks your details. We will email you as soon as you are approved.</span>
            </div>

            @if ($errors->any())
                <div class="lauth-alert" role="alert">Please fix the highlighted fields and try again.</div>
            @endif

            <form id="lauth-register-form" class="lauth-form" method="POST" action="{{ $registerUrl }}" novalidate>
                @csrf

                <div class="lauth-row">
                    <div class="lauth-field">
                        <label for="name">Full name</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}"
                               placeholder="Your full name" autocomplete="name" required autofocus
                               class="@error('name') is-invalid @enderror">
                        @error('name') <small>{{ $message }}</small> @enderror
                    </div>

                    <div class="lauth-field">
                        <label for="phone">Phone number</label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone') }}"
                               placeholder="+94 77 123 4567" autocomplete="tel" required
                               class="@error('phone') is-invalid @enderror">
                        @error('phone') <small>{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="lauth-field">
                    <label for="email">Email address</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                           placeholder="you@example.com" autocomplete="email" required
                           class="@error('email') is-invalid @enderror">
                    @error('email') <small>{{ $message }}</small> @enderror
                </div>

                <div class="lauth-row">
                    <div class="lauth-field">
                        <label for="password">Password</label>
                        <div class="lauth-password-wrap">
                            <input id="password" type="password" name="password" data-lauth-strength
                                   placeholder="At least 8 characters" autocomplete="new-password" required
                                   class="@error('password') is-invalid @enderror">
                            <button type="button" class="lauth-password-toggle" data-lauth-toggle="password"
                                    aria-pressed="false">Show</button>
                        </div>
                        <div class="lauth-strength"><i></i></div>
                        <span class="lauth-strength-label"></span>
                        @error('password') <small>{{ $message }}</small> @enderror
                    </div>

                    <div class="lauth-field">
                        <label for="password_confirmation">Confirm password</label>
                        <div class="lauth-password-wrap">
                            <input id="password_confirmation" type="password" name="password_confirmation"
                                   placeholder="Repeat your password" autocomplete="new-password" required>
                            <button type="button" class="lauth-password-toggle"
                                    data-lauth-toggle="password_confirmation" aria-pressed="false">Show</button>
                        </div>
                    </div>
                </div>

                <label class="lauth-terms">
                    <input type="checkbox" name="terms" value="1" required {{ old('terms') ? 'checked' : '' }}>
                    <span>I agree to the <a href="{{ url('/terms') }}" target="_blank" rel="noopener">Terms of Service</a>
                    and <a href="{{ url('/privacy') }}" target="_blank" rel="noopener">Privacy Policy</a>.</span>
                </label>
                @error('terms') <small class="lauth-terms-error">{{ $message }}</small> @enderror

                <button type="submit" class="lauth-submit">
                    <span>Create account</span>
                    <span aria-hidden="true">&rarr;</span>
                </button>
            </form>

            <p class="lauth-switch">Already have an account?<a href="{{ $loginUrl }}">Sign in</a></p>

            <div class="lauth-footer">&copy; {{ date('Y') }} Rentsifer. All rights reserved.</div>
        </section>

        <p class="lauth-bottom-note">Your details are encrypted and never shared</p>
    </main>

    @include('landlord.auth._script')
</body>
</html>