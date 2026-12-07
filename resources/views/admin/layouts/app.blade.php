<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>
        (() => {
            try {
                const saved = localStorage.getItem('rentsifer-admin-theme');
                const theme = saved === 'light' || saved === 'dark'
                    ? saved
                    : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-admin-theme', theme);
            } catch (error) {
                document.documentElement.setAttribute('data-admin-theme', 'light');
            }
        })();
    </script>
    <title>@yield('title', 'Admin Workspace') | Rentsifer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    @stack('head')
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar" id="adminSidebar">
            <a href="{{ route('admin.dashboard') }}" class="admin-brand">
                <span class="brand-symbol"><i class="bi bi-buildings"></i></span>
                <span class="brand-name">RENTSIFER<span>.</span><small>PROPERTY INTELLIGENCE</small></span>
            </a>

            <div class="sidebar-workspace">
                <span class="workspace-indicator"></span>
                <div><strong>Operations</strong><small>Administrator workspace</small></div>
                <i class="bi bi-chevron-down"></i>
            </div>

            <div class="sidebar-section-label">WORKSPACE</div>
            <nav class="admin-nav" aria-label="Main navigation">
                <a href="{{ route('admin.dashboard') }}" class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2"></i><span>Overview</span><span class="nav-active-mark"></span>
                </a>
                <div class="sidebar-section-label nav-section-spaced">MANAGEMENT</div>
                <a href="{{ route('admin.users.index') }}" class="admin-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}"><i class="bi bi-people"></i><span>Users</span><span class="nav-active-mark"></span></a>
                <a href="{{ route('admin.listings.index') }}" class="admin-nav-link {{ request()->routeIs('admin.listings.*') ? 'active' : '' }}"><i class="bi bi-buildings"></i><span>Listings</span><span class="nav-active-mark"></span></a>
                <a href="{{ route('admin.reports.index') }}" class="admin-nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}"><i class="bi bi-flag"></i><span>Reports</span><span class="nav-active-mark"></span></a>
                <a href="{{ route('admin.catalog.index') }}" class="admin-nav-link {{ request()->routeIs('admin.catalog.*') ? 'active' : '' }}"><i class="bi bi-sliders"></i><span>Categories & locations</span><span class="nav-active-mark"></span></a>
                <a href="{{ route('admin.support.index') }}" class="admin-nav-link {{ request()->routeIs('admin.support.*') ? 'active' : '' }}"><i class="bi bi-headset"></i><span>Support</span><span class="nav-active-mark"></span></a>
                <div class="sidebar-section-label nav-section-spaced">SYSTEM</div>
                <a href="{{ route('admin.settings.index') }}" class="admin-nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}"><i class="bi bi-gear"></i><span>Settings</span><span class="nav-active-mark"></span></a>
            </nav>

            <div class="sidebar-bottom">
                <div class="sidebar-help">
                    <span class="help-icon"><i class="bi bi-life-preserver"></i></span>
                    <strong>Need a hand?</strong>
                    <small>Operations workspace</small>
                </div>
                <div class="sidebar-user">
                    <span class="user-avatar">{{ strtoupper(substr(auth('admin')->user()->name, 0, 1)) }}</span>
                    <span class="sidebar-user-copy"><strong>{{ auth('admin')->user()->name }}</strong><small>Administrator</small></span>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="icon-button logout-button" title="Sign out" aria-label="Sign out">
                            <i class="bi bi-box-arrow-right"></i>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <div class="d-flex align-items-center gap-3">
                    <button class="mobile-menu-button" id="sidebarToggle" aria-label="Toggle navigation">
                        <i class="bi bi-list"></i>
                    </button>
                    <div class="breadcrumb-line"><span>Rentsifer</span><i class="bi bi-chevron-right"></i><strong>@yield('breadcrumb', 'Overview')</strong></div>
                </div>
                <div class="topbar-actions">
                    <span class="system-status"><span></span> System workspace</span>
                    <div class="topbar-divider"></div>
                    <button type="button" class="admin-theme-toggle" data-theme-toggle aria-label="Switch theme">
                        <i class="bi bi-moon-stars" data-theme-icon></i>
                        <span class="theme-toggle-label" data-theme-label>Dark mode</span>
                    </button>
                    <span class="topbar-date" id="adminLocalDate">{{ now()->format('D, d M Y') }}</span>
                    <span class="topbar-avatar">{{ strtoupper(substr(auth('admin')->user()->name, 0, 1)) }}</span>
                </div>
            </header>

            <main class="admin-content">
                @yield('content')
            </main>

            <footer class="admin-footer">
                <span>RENTSIFER <b>â€¢</b> PROPERTY INTELLIGENCE</span>
                <span>Built for better rental experiences.</span>
            </footer>
        </div>
    </div>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>