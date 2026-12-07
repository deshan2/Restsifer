<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f5f7fb">
    <title>@yield('title', 'Owner Workspace | Rentsifer')</title>
    <script>
        (() => {
            try {
                document.documentElement.dataset.theme =
                    localStorage.getItem('rentsifer-landlord-theme') === 'dark' ? 'dark' : 'light';
            } catch (_) {
                document.documentElement.dataset.theme = 'light';
            }
        })();
    </script>
    @vite(['resources/css/landlord.css', 'resources/js/landlord.js'])
    @stack('styles')
</head>
<body class="landlord-body">
<div class="landlord-app" id="landlord-app">
    <aside class="landlord-sidebar" id="landlord-sidebar">
        <a href="{{ route('landlord.dashboard') }}" class="landlord-brand">
            <span class="landlord-brand-mark">R</span>
            <span><strong>rentsifer</strong><small>OWNER WORKSPACE</small></span>
        </a>

        <div class="landlord-nav-caption">WORKSPACE</div>
        <nav class="landlord-nav" aria-label="Owner navigation">
            <a href="{{ route('landlord.dashboard') }}"
               class="landlord-nav-link {{ request()->routeIs('landlord.dashboard') ? 'active' : '' }}">
                <span class="landlord-nav-icon">⌂</span> Dashboard
            </a>
            <a href="{{ route('landlord.properties.index') }}"
               class="landlord-nav-link {{ request()->routeIs('landlord.properties.index', 'landlord.properties.edit') ? 'active' : '' }}">
                <span class="landlord-nav-icon">▤</span> My properties
            </a>
            <a href="{{ route('landlord.properties.create') }}"
               class="landlord-nav-link {{ request()->routeIs('landlord.properties.create') ? 'active' : '' }}">
                <span class="landlord-nav-icon">＋</span> Add New Property
            </a>
            <a href="{{ route('landlord.enquiries.index') }}"
               class="landlord-nav-link {{ request()->routeIs('landlord.enquiries.*') ? 'active' : '' }}">
                <span class="landlord-nav-icon">✉</span> Listing enquiries
            </a>
            <a href="#upcoming-viewings" class="landlord-nav-link">
                <span class="landlord-nav-icon">◷</span> Viewing requests
            </a>
        </nav>

        <div class="landlord-nav-caption landlord-nav-spaced">ACCOUNT</div>
        <nav class="landlord-nav">
            <a href="{{ route('landlord.profile.show') }}"
               class="landlord-nav-link {{ request()->routeIs('landlord.profile.*') ? 'active' : '' }}">
                <span class="landlord-nav-icon">P</span> Profile &amp; Security
            </a>
            <a href="{{ url('/properties') }}" class="landlord-nav-link">
                <span class="landlord-nav-icon">↗</span> Public website
            </a>
        </nav>

        @php($sidebarUser = auth('landlord')->user())
        <div class="landlord-sidebar-bottom">
            <div class="landlord-sidebar-user">
                <span class="landlord-avatar">{{ strtoupper(substr($sidebarUser?->name ?? 'L', 0, 1)) }}</span>
                <span><strong>{{ $sidebarUser?->name ?? 'Landlord' }}</strong><small>Property owner</small></span>
            </div>

            <form method="POST" action="{{ route('landlord.logout') }}" style="margin-top: 12px;">
                @csrf
                <button type="submit" class="landlord-nav-link" style="width: 100%; border: 0; background: transparent; text-align: left; cursor: pointer;">
                    <span class="landlord-nav-icon">&#x21AA;</span> Sign out
                </button>
            </form>
        </div>
    </aside>

    <div class="landlord-main">
        <header class="landlord-topbar">
            <div class="landlord-topbar-start">
                <button class="landlord-menu-toggle" id="landlord-menu-toggle"
                        type="button" aria-label="Toggle navigation"
                        aria-controls="landlord-sidebar" aria-expanded="false">☰</button>
                <div class="landlord-breadcrumb">
                    <span>Workspace</span><span>/</span><strong>@yield('page-label', 'Dashboard')</strong>
                </div>
            </div>
            <div class="landlord-topbar-end">
                <button type="button" class="landlord-theme-toggle" id="landlord-theme-toggle"
        aria-label="Switch to dark mode" aria-pressed="false">
    <span class="landlord-theme-track" aria-hidden="true">
        <span class="landlord-theme-stars"><i></i><i></i><i></i><i></i></span>
        <span class="landlord-theme-clouds"><i></i><i></i></span>
        <span class="landlord-theme-thumb">
            <span class="landlord-theme-toggle-icon" id="landlord-theme-icon" aria-hidden="true">
                <span class="theme-sun">&#9728;</span>
                <span class="theme-moon">&#9790;</span>
            </span>
        </span>
    </span>
    <span class="landlord-theme-toggle-label" id="landlord-theme-label">Dark mode</span>
</button>
<span class="landlord-account-pill"><span></span> Owner account</span>
                <a href="{{ url('/') }}" class="landlord-site-link">Visit website ↗</a>
            </div>
        </header>

        <main class="landlord-content">
            @yield('content')
        </main>

        <footer class="landlord-footer">
            <span>© {{ date('Y') }} Rentsifer</span>
            <span>Your properties. Your business. One workspace.</span>
        </footer>
    </div>
</div>
<div class="landlord-overlay" id="landlord-overlay"></div>
@stack('scripts')
</body>
</html>