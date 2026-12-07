<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f3f6fa">

    <title>@yield('title', 'Tenant Portal | Rentsifer')</title>

    @vite(['resources/css/tenant.css', 'resources/js/tenant.js'])
    @stack('styles')
</head>
<body class="tenant-body">

    <div class="tenant-app" id="tenant-app">

        <aside class="tenant-sidebar" id="tenant-sidebar">
            <a href="{{ route('tenant.dashboard') }}" class="tenant-brand">
                <span class="tenant-brand-mark">R</span>
                <span class="tenant-brand-copy">
                    <strong>rentsifer</strong>
                    <small>Tenant Portal</small>
                </span>
            </a>

            <div class="tenant-sidebar-label">WORKSPACE</div>

            <nav class="tenant-navigation" aria-label="Tenant navigation">
                <a href="{{ route('tenant.dashboard') }}"
                   class="tenant-nav-link {{ request()->routeIs('tenant.dashboard') ? 'is-active' : '' }}"
                   @if(request()->routeIs('tenant.dashboard')) aria-current="page" @endif>
                    <span class="tenant-nav-icon">⌂</span>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('tenant.profile') }}"
   class="tenant-nav-link {{ request()->routeIs('tenant.profile') ? 'is-active' : '' }}"
   @if(request()->routeIs('tenant.profile')) aria-current="page" @endif>
    <span class="tenant-nav-icon">P</span>
    <span>My Profile</span>
</a>
<a href="{{ url('/properties') }}" class="tenant-nav-link">
                    <span class="tenant-nav-icon">⌕</span>
                    <span>Explore properties</span>
                </a>

                <div class="tenant-sidebar-label tenant-sidebar-label-spaced">MY ACTIVITY</div>

                <a href="{{ route('tenant.saved-properties') }}"
                   class="tenant-nav-link {{ request()->routeIs('tenant.saved-properties') ? 'is-active' : '' }}"
                   @if(request()->routeIs('tenant.saved-properties')) aria-current="page" @endif>
                    <span class="tenant-nav-icon">♡</span>
                    <span>Saved properties</span>
                </a>

                <a href="{{ route('tenant.enquiries') }}"
                   class="tenant-nav-link {{ request()->routeIs('tenant.enquiries*') ? 'is-active' : '' }}"
                   @if(request()->routeIs('tenant.enquiries*')) aria-current="page" @endif>
                    <span class="tenant-nav-icon">E</span>
                    <span>My enquiries</span>
                </a>

                <a href="{{ route('tenant.viewing-requests') }}"
                   class="tenant-nav-link {{ request()->routeIs('tenant.viewing-requests') ? 'is-active' : '' }}"
                   @if(request()->routeIs('tenant.viewing-requests')) aria-current="page" @endif>
                    <span class="tenant-nav-icon">◷</span>
                    <span>Viewing requests</span>
                </a>

                <a href="{{ route('tenant.notifications') }}"
                   class="tenant-nav-link {{ request()->routeIs('tenant.notifications') ? 'is-active' : '' }}">
                    <span class="tenant-nav-icon" aria-hidden="true">♧</span>
                    <span>Notifications</span>
                    <small id="tn-nav-count" class="tn-nav-count" hidden></small>
                </a>
            </nav>

            <div class="tenant-sidebar-bottom">
                <a href="{{ url('/') }}" class="tenant-back-link">
                    <span aria-hidden="true">←</span>
                    Back to website
                </a>
            </div>
        </aside>

        <div class="tenant-main">
            <header class="tenant-topbar">
                <div class="tenant-topbar-left">
                    <button type="button"
                            class="tenant-menu-toggle"
                            id="tenant-menu-toggle"
                            aria-label="Toggle navigation"
                            aria-controls="tenant-sidebar"
                            aria-expanded="false">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>

                    <div class="tenant-breadcrumb">
                        <span>Tenant Portal</span>
                        <span aria-hidden="true">/</span>
                        <strong>@yield('page-label', 'Dashboard')</strong>
                    </div>
                </div>

                <div class="tenant-topbar-right">
                    <button type="button"
                            class="tenant-theme-toggle"
                            id="tenant-theme-toggle"
                            aria-label="Switch to dark mode"
                            title="Switch theme"
                            data-state="light">
                        <span class="tenant-theme-track" aria-hidden="true">
                            <span class="tenant-theme-stars"><i></i><i></i><i></i><i></i></span>
                            <span class="tenant-theme-clouds"><i></i><i></i></span>
                            <span class="tenant-theme-thumb">
                                <span id="tenant-theme-icon" aria-hidden="true">&#9790;</span>
                            </span>
                        </span>
                        <span class="tenant-theme-label">Dark mode</span>
                    </button>
                    <!-- TENANT THEME SYNC -->
                    <script>
                    (function () {
                        var btn = document.getElementById('tenant-theme-toggle');
                        if (!btn) return;
                        var icon = document.getElementById('tenant-theme-icon');
                        var label = btn.querySelector('.tenant-theme-label');
                        var root = document.documentElement;

                        function isDark() {
                            var a = btn.getAttribute('aria-label') || '';
                            if (/light/i.test(a)) return true;
                            if (/dark/i.test(a)) return false;

                            var t = label ? label.textContent : '';
                            if (/light/i.test(t)) return true;
                            if (/dark/i.test(t)) return false;

                            var attr = root.getAttribute('data-theme') || root.getAttribute('data-bs-theme') ||
                                       (document.body && document.body.getAttribute('data-theme')) || '';
                            if (attr) return /dark/i.test(attr);

                            return !!(icon && /\u2600/.test(icon.textContent));
                        }

                        function sync() {
                            var s = isDark() ? 'dark' : 'light';
                            if (btn.getAttribute('data-state') !== s) btn.setAttribute('data-state', s);
                        }

                        sync();
                        new MutationObserver(sync).observe(btn, {
                            attributes: true, attributeFilter: ['aria-label'],
                            childList: true, subtree: true, characterData: true
                        });
                        new MutationObserver(sync).observe(root, {
                            attributes: true, attributeFilter: ['class', 'data-theme', 'data-bs-theme']
                        });
                        if (document.body) {
                            new MutationObserver(sync).observe(document.body, {
                                attributes: true, attributeFilter: ['class', 'data-theme']
                            });
                        }
                    })();
                    </script>
                    <!-- END TENANT THEME SYNC -->
                    <a href="{{ url('/properties') }}" class="tenant-topbar-explore">
                        Explore homes
                    </a>

                    <div class="tenant-user-chip">
                        <span class="tenant-user-avatar">
                            @if($user->profile?->photo_path)
                                <img src="{{ asset('storage/' . $user->profile->photo_path) }}" alt="{{ $user->name }} profile photo">
                            @else
                                {{ strtoupper(substr($user->name ?? 'T', 0, 1)) }}
                            @endif
                        </span>
                        <span class="tenant-user-details">
                            <strong>{{ $user->name ?? 'Tenant' }}</strong>
                            <small>Tenant account</small>
                        </span>
                    </div>
                </div>
            </header>

            <main class="tenant-content" id="tenant-content">
                @yield('content')
            </main>

            <footer class="tenant-footer">
                <span>© {{ date('Y') }} Rentsifer</span>
                <span>Find a place to call home.</span>
            </footer>
        </div>
    </div>

    <div class="tenant-sidebar-overlay" id="tenant-sidebar-overlay"></div>

    @stack('scripts')
</body>
</html>