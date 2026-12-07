<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#172b4d">
    <title>@yield('title', 'Landlord Portal | Rentsifer')</title>
    @vite(['resources/css/landlord.css', 'resources/js/landlord.js'])
    @stack('styles')
</head>
<body class="landlord-body lauth-body">
    <main class="lauth-shell">
        <a href="{{ url('/') }}" class="lauth-back">← Back to Rentsifer website</a>
        <section class="lauth-card">
            <div class="lauth-brand">
                <span class="lauth-brand-mark">R</span>
                <span><strong>rentsifer</strong><small>LANDLORD PORTAL</small></span>
            </div>
            @yield('content')
            <div class="lauth-footer">© {{ date('Y') }} Rentsifer. All rights reserved.</div>
        </section>
        <p class="lauth-bottom-note">A smarter space to manage your property business.</p>
    </main>
    @stack('scripts')
</body>
</html>