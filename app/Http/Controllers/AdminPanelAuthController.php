<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class AdminPanelAuthController extends Controller
{
    /**
     * Show the real administrator login page.
     */
    public function showLogin()
    {
        if (Auth::guard('admin')->check()) {
            $user = Auth::guard('admin')->user();

            if ($user->role === 'administrator' && $user->status === 'active') {
                return redirect()->route('admin.dashboard');
            }

            Auth::guard('admin')->logout();
        }

        return view('admin.auth.login');
    }

    /**
     * Handle real database-backed administrator authentication.
     */
    public function login(Request $request)
    {
        if ($request->isMethod('GET')) {
            return $this->showLogin();
        }

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $throttleKey = Str::transliterate($email . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Try again in {$seconds} seconds.",
            ]);
        }

        $authenticated = Auth::guard('admin')->attempt([
            'email' => $email,
            'password' => $validated['password'],
            'role' => 'administrator',
            'status' => 'active',
        ], $request->boolean('remember'));

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'The provided credentials are invalid or this account is not permitted to access the admin panel.',
            ]);
        }

        $user = Auth::guard('admin')->user();

        // Extra authorization check before allowing access.
        if (
            ! $user ||
            $user->role !== 'administrator' ||
            $user->status !== 'active'
        ) {
            Auth::guard('admin')->logout();
            $request->session()->regenerateToken();

            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'This account is not authorized to access the admin panel.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        return redirect()
            ->intended(route('admin.dashboard'))
            ->with('status', 'Successfully signed in.');
    }

    /**
     * Protected admin dashboard entry point.
     */
    public function dashboard()
    {
        $user = Auth::guard('admin')->user();

        abort_unless(
            $user &&
            $user->role === 'administrator' &&
            $user->status === 'active',
            403
        );

        Gate::authorize('view-admin-reports');

        return view('admin.dashboard');
    }

    /**
     * Securely terminate the authenticated session.
     */
    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();

        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->with('status', 'You have been signed out.');
    }

    // Compatibility aliases for common route action names.
    public function create()
    {
        return $this->showLogin();
    }

    public function authenticate(Request $request)
    {
        return $this->login($request);
    }
}