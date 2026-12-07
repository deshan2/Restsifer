<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#081426">
    <meta name="description" content="Find a place that feels like home. Explore rental homes and properties with Rentsifer.">
    <title>@yield('title', 'Rentsifer - Find a place to call home')</title>
    @vite(['resources/css/public.css', 'resources/js/public.js'])
</head>
<body>
    <div class="site-shell">

        <div class="rs-backdrop" id="rs-backdrop" aria-hidden="true"></div>

        <header class="rs-header" id="rs-header">
            <a class="rs-brand" href="{{ route('home') }}" aria-label="Rentsifer home">
                <span class="rs-brand-mark">r<span>.</span></span>
                <span class="rs-brand-name">rentsifer</span>
            </a>

            <button class="rs-toggle" id="rs-toggle" type="button"
                aria-label="Toggle navigation"
                aria-expanded="false"
                aria-controls="rs-nav">
                <span class="rs-toggle-bar"></span>
                <span class="rs-toggle-bar"></span>
                <span class="rs-toggle-bar"></span>
            </button>

            <nav class="rs-nav" id="rs-nav" aria-label="Main navigation">
                <div class="rs-links">
                    <a class="rs-link {{ request()->routeIs('home') ? 'is-active' : '' }}"
                        href="{{ route('home') }}" style="--i:0">Home</a>
                    <a class="rs-link {{ request()->is('properties*') ? 'is-active' : '' }}"
                        href="{{ url('/properties') }}" style="--i:1">Find Properties</a>
                    <a class="rs-link {{ request()->is('about') ? 'is-active' : '' }}"
                        href="{{ route('about') }}" style="--i:2">About Us</a>
                    <a class="rs-link {{ request()->is('contact') ? 'is-active' : '' }}"
                        href="{{ url('/contact') }}" style="--i:3">Contact</a>
                    <a class="rs-link {{ request()->is('faq') ? 'is-active' : '' }}"
                        href="{{ url('/faq') }}" style="--i:4">FAQ</a>
                    <a class="rs-link {{ request()->is('landlord*') ? 'is-active' : '' }}"
                        href="{{ route('landlord.login') }}" style="--i:5">For Landlords</a>
                </div>

                <div class="rs-actions">
                    <a class="rs-login {{ request()->is('login') ? 'is-active' : '' }}"
                        href="{{ url('/login') }}" style="--i:6">Login</a>
                    <a class="rs-cta {{ request()->is('register') ? 'is-active' : '' }}"
                        href="{{ url('/register') }}" style="--i:7">
                        <span>Register</span>
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                            stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M7 17 17 7M8 7h9v9"/>
                        </svg>
                    </a>
                </div>
            </nav>
        </header>

        <main>
            @yield('content')
        </main>

        <footer class="rs-footer">
            <div class="rs-footer-glow" aria-hidden="true"></div>

            <div class="rs-footer-main">
                <div class="rs-footer-brand">
                    <a class="rs-brand" href="{{ route('home') }}" aria-label="Rentsifer home">
                        <span class="rs-brand-mark">r<span>.</span></span>
                        <span class="rs-brand-name">rentsifer</span>
                    </a>
                    <p>Making the search for your next place feel a little more like coming home.</p>
                    <a class="rs-footer-mail" href="mailto:hello@rentsifer.com">hello@rentsifer.com</a>
                </div>

                <div class="rs-footer-col">
                    <span class="rs-footer-heading">Discover</span>
                    <a href="{{ url('/properties') }}">Find properties</a>
                    <a href="{{ route('about') }}">About Rentsifer</a>
                    <a href="{{ url('/faq') }}">FAQ</a>
                </div>

                <div class="rs-footer-col">
                    <span class="rs-footer-heading">Your account</span>
                    <a href="{{ url('/login') }}">Log in</a>
                    <a href="{{ url('/register') }}">Create account</a>
                    <a href="{{ url('/forgot-password') }}">Forgot password?</a>
                </div>

                <div class="rs-footer-col">
                    <span class="rs-footer-heading">Get in touch</span>
                    <a href="{{ url('/contact') }}">Contact us</a>
                    <a href="mailto:hello@rentsifer.com">Email us</a>
                    <span class="rs-footer-muted">Here to help you find home.</span>
                </div>
            </div>

            <div class="rs-footer-legal">
                <a href="{{ url('/legal/terms') }}">Terms of Service</a>
                <a href="{{ url('/legal/privacy') }}">Privacy Policy</a>
                <a href="{{ url('/legal/cookies') }}">Cookie Notice</a>
                <a href="{{ url('/legal/listing-rules') }}">Listing Rules</a>
                <a href="{{ url('/legal/prohibited-content') }}">Prohibited Content</a>
                <a href="{{ url('/legal/disclaimer') }}">Disclaimer</a>
            </div>

            <div class="rs-footer-bottom">
                <span>&copy; {{ date('Y') }} Rentsifer. All rights reserved.</span>
                <span>Find your place. Feel at home.</span>
            </div>
        </footer>
    </div>

    <script>
    (function () {
        var header   = document.getElementById('rs-header');
        var toggle   = document.getElementById('rs-toggle');
        var nav      = document.getElementById('rs-nav');
        var backdrop = document.getElementById('rs-backdrop');
        if (!header || !toggle || !nav) return;

        var desktop = window.matchMedia('(min-width: 981px)');

        function setOpen(open) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            nav.classList.toggle('is-open', open);
            toggle.classList.toggle('is-open', open);
            if (backdrop) backdrop.classList.toggle('is-open', open);
            document.documentElement.classList.toggle('rs-lock', open);
        }

        toggle.addEventListener('click', function () {
            setOpen(toggle.getAttribute('aria-expanded') !== 'true');
        });

        if (backdrop) backdrop.addEventListener('click', function () { setOpen(false); });

        nav.addEventListener('click', function (e) {
            if (e.target.closest('a')) setOpen(false);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && nav.classList.contains('is-open')) {
                setOpen(false);
                toggle.focus();
            }
        });

        var onChange = function (e) { if (e.matches) setOpen(false); };
        if (desktop.addEventListener) desktop.addEventListener('change', onChange);
        else desktop.addListener(onChange);

        var ticking = false;
        function onScroll() {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(function () {
                header.classList.toggle('is-scrolled', window.scrollY > 8);
                ticking = false;
            });
        }
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    })();
    </script>
</body>
</html>