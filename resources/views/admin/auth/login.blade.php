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
    <title>Administrator Sign In | Rentsifer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="admin-auth-body">
    <main class="auth-experience">
        <section class="auth-visual">
            <div class="auth-visual-overlay"></div>
            <div class="auth-visual-content">
                <a href="{{ url('/') }}" class="brand-lockup">
                    <span class="brand-symbol"><i class="bi bi-buildings"></i></span>
                    <span>RENTSIFER<span class="brand-period">.</span></span>
                </a>

                <div class="auth-editorial">
                    <span class="eyebrow-light">PROPERTY INTELLIGENCE / 01</span>
                    <h1>Every property.<br>Every decision.<br><em>In one place.</em></h1>
                    <p>A considered workspace for the people who keep Rentsifer moving.</p>
                </div>

                <div class="visual-footer">
                    <span>FIND A PLACE. FEEL AT HOME.</span>
                    <span>ADMINISTRATOR ACCESS</span>
                </div>
            </div>
        </section>

        <section class="auth-form-panel">
            <div class="auth-form-inner">
                <button type="button" class="auth-theme-toggle" data-theme-toggle aria-label="Switch theme">
                    <i class="bi bi-moon-stars" data-theme-icon></i>
                </button>
                <div class="auth-mobile-brand">
                    <span class="brand-symbol"><i class="bi bi-buildings"></i></span>
                    <span>RENTSIFER<span class="brand-period">.</span></span>
                </div>

                <div class="auth-heading">
                    <span class="eyebrow">SECURE ADMINISTRATION</span>
                    <h2>Welcome back<span class="heading-dot">.</span></h2>
                    <p>Sign in to access your operations workspace.</p>
                </div>

                @if ($errors->any())
                    <div class="auth-error" role="alert">
                        <i class="bi bi-exclamation-circle"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.login.submit') }}" class="auth-form">
                    @csrf

                    <div class="mb-4">
                        <label for="email" class="form-label admin-label">Administrator email</label>
                        <div class="admin-input-wrap">
                            <i class="bi bi-envelope"></i>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                class="form-control admin-input"
                                value="{{ old('email') }}"
                                placeholder="name@rentsifer.com"
                                autocomplete="username"
                                required
                                autofocus
                            >
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label for="password" class="form-label admin-label">Password</label>
                        </div>
                        <div class="admin-input-wrap">
                            <i class="bi bi-lock"></i>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                class="form-control admin-input"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >
                            <button class="password-toggle" type="button" data-password-toggle aria-label="Show password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn admin-primary-btn w-100">
                        <span>Enter workspace</span>
                        <i class="bi bi-arrow-up-right"></i>
                    </button>
                </form>

                <div class="auth-security-note">
                    <i class="bi bi-shield-check"></i>
                    <span>Protected administrator access. All sessions are monitored.</span>
                </div>

                <div class="auth-bottom">
                    <span>RENTSIFER OPERATIONS</span>
                    <span>© {{ date('Y') }} Rentsifer</span>
                </div>
            </div>
        </section>
    </main>


</body>
</html>