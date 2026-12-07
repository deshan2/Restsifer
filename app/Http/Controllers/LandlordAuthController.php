<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LandlordAuthController extends Controller
{
    public function showLogin()
    {
        $user = Auth::guard('landlord')->user();

        if ($user && $user->role === 'landlord' && $user->status === 'active') {
            return redirect()->route('landlord.dashboard');
        }

        return view('landlord.auth.login');
    }

    public function showRegister(): View
    {
        return view('landlord.auth.register');
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms' => ['accepted'],
            'role' => ['prohibited'],
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => Str::lower(trim($validated['email'])),
            'phone' => trim($validated['phone']),
            'password_hash' => $validated['password'],
            'role' => 'landlord',
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'approval_required' => true,
            'message' => 'Your landlord application has been submitted. Your account is awaiting administrator approval.',
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'status' => $user->status,
            ],
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $key = Str::transliterate($email).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'message' => 'Too many login attempts. Please try again later.',
            ], 429);
        }

        $credentials = [
            'email' => $email,
            'password' => $validated['password'],
        ];

        if (!Auth::guard('landlord')->validate($credentials)) {
            RateLimiter::hit($key, 60);

            return response()->json([
                'message' => 'The email address or password is incorrect.',
            ], 401);
        }

        $user = User::where('email', $email)->first();

        if (!$user || $user->role !== 'landlord') {
            RateLimiter::hit($key, 60);

            return response()->json([
                'message' => 'The email address or password is incorrect.',
            ], 401);
        }

        RateLimiter::clear($key);

        if ($user->status === 'pending') {
            return response()->json([
                'code' => 'approval_pending',
                'message' => 'Your landlord account is awaiting administrator approval.',
            ], 403);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'message' => 'This landlord account is not currently active. Please contact support.',
            ], 403);
        }

        Auth::guard('landlord')->login($user);
        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'redirect' => route('landlord.dashboard'),
        ]);
    }

    /**
     * Sign out only the landlord guard.
     */
    public function logout(Request $request)
    {
        Auth::guard('landlord')->logout();
        $request->session()->regenerateToken();

        return redirect()
            ->route('landlord.login')
            ->with('status', 'You have been signed out.');
    }}