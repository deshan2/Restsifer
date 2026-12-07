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
    <title>Landlord Login | Rentsifer</title>
    @vite(['resources/css/landlord.css', 'resources/js/landlord.js'])
</head>
<body class="landlord-body lauth-body">
    @include('landlord.auth._scene')

    <main class="lauth-shell">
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
                <h1>Welcome back</h1>
                <p>Sign in to manage your properties, tenants and rent payments.</p>
            </div>

            @if (session('status'))
                <div class="lauth-alert is-success" role="status">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="lauth-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            <form id="lauth-login-form" class="lauth-form" method="POST" action="{{ $loginUrl }}" novalidate>
                @csrf

                <div class="lauth-field">
                    <label for="email">Email address</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}"
                           placeholder="you@example.com" autocomplete="email" required autofocus
                           class="@error('email') is-invalid @enderror">
                    @error('email') <small>{{ $message }}</small> @enderror
                </div>

                <div class="lauth-field">
                    <label for="password">Password</label>
                    <div class="lauth-password-wrap">
                        <input id="password" type="password" name="password"
                               placeholder="Enter your password" autocomplete="current-password" required
                               class="@error('password') is-invalid @enderror">
                        <button type="button" class="lauth-password-toggle" data-lauth-toggle="password"
                                aria-pressed="false">Show</button>
                    </div>
                    @error('password') <small>{{ $message }}</small> @enderror
                </div>

                <div class="lauth-options">
                    <label class="lauth-terms lauth-remember">
                        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        <span>Keep me signed in</span>
                    </label>
                    @if (Route::has('password.request'))
                        <a class="lauth-forgot" href="{{ route('password.request') }}">Forgot password?</a>
                    @endif
                </div>

                <button type="submit" id="lauth-login-submit" class="lauth-submit">
                    <span id="lauth-login-submit-text">Sign in</span>
                    <span aria-hidden="true">&rarr;</span>
                </button>
            </form>

            <p class="lauth-switch">New to Rentsifer?<a href="{{ $registerUrl }}">Create a landlord account</a></p>

            <div class="lauth-footer">&copy; {{ date('Y') }} Rentsifer. All rights reserved.</div>
        </section>

        <p class="lauth-bottom-note">Secured with encrypted sign-in</p>
    </main>

    @include('landlord.auth._script')
</body>
</html>