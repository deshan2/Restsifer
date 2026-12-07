<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Return the CSRF token for session-based API requests.
     */
    public function csrfToken(Request $request): JsonResponse
    {
        return response()->json([
            'csrf_token' => csrf_token(),
        ]);
    }

    /**
     * Register a new tenant account.
     * Account roles are assigned by the server, never by public input.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s()]{7,20}$/',
                'unique:users,phone',
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['prohibited'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => Str::lower($validated['email']),
            'phone' => $validated['phone'],
            'password_hash' => $validated['password'],
            'role' => 'tenant',
            'status' => 'active',
        ]);

        $verificationEmailSent = true;

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $exception) {
            $verificationEmailSent = false;
            report($exception);
        }

        return response()->json([
            'message' => $verificationEmailSent
                ? 'Your account has been created. Please verify your email address.'
                : 'Your account has been created, but the verification email could not be sent. Please request another link.',
            'user' => $user,
            'verification_required' => true,
            'verification_email_sent' => $verificationEmailSent,
        ], 201);
    }

    /**
     * Authenticate an existing active account.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $email = Str::lower($validated['email']);

        $throttleKey = Str::transliterate(
            Str::lower($email . '|' . $request->ip())
        );

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return response()->json([
                'message' => 'Too many login attempts. Please try again later.',
                'retry_after' => RateLimiter::availableIn($throttleKey),
            ], 429);
        }

        $credentials = [
            'email' => $email,
            'password' => $validated['password'],
            'status' => 'active',
        ];

        $authenticated = Auth::guard('web')->validate($credentials);

        if (! $authenticated) {
            RateLimiter::hit($throttleKey, 60);

            return response()->json([
                'message' => 'Invalid credentials or inactive account.',
            ], 401);
        }

        $user = User::where('email', $email)
            ->where('status', 'active')
            ->firstOrFail();

        if (! $user->hasVerifiedEmail()) {
            return response()->json([
                'code' => 'email_not_verified',
                'message' => 'Please verify your email address before signing in.',
                'email' => $email,
            ], 403);
        }

        Auth::guard('web')->login($user);

        RateLimiter::clear($throttleKey);

        $request->session()->regenerate();

        return response()->json([
            'message' => 'Login successful.',
            'user' => Auth::guard('web')->user(),
        ]);
    }

    /**
     * Return the currently authenticated user.
     */
    /**
     * Send a password reset link without revealing whether an account exists.
     */
    public function sendResetLink(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $status = Password::sendResetLink([
            'email' => Str::lower($validated['email']),
        ]);

        if ($status === Password::RESET_THROTTLED) {
            return response()->json([
                'message' => 'Please wait before requesting another reset link.',
            ], 429);
        }

        return response()->json([
            'message' => 'If an account exists for that email, a password reset link has been sent.',
        ]);
    }

    /**
     * Reset the account password using Laravel's secure reset token broker.
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $validated['email'] = Str::lower($validated['email']);

        $status = Password::reset(
            $validated,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password_hash' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'Your password has been reset successfully.',
            ]);
        }

        return response()->json([
            'message' => 'This password reset link is invalid or has expired. Please request a new link.',
        ], 422);
    }
    public function me(): JsonResponse
    {
        return response()->json([
            'user' => Auth::guard('web')->user(),
        ]);
    }

    /**
     * Log out the authenticated user and invalidate the session.
     */
    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        // Preserve other authenticated guards in the same browser session.
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logout successful.',
        ]);
    }
}