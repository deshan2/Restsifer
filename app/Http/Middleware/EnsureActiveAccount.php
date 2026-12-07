<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        // Authenticate middleware selects the active guard for this request.
        $guard = Auth::getDefaultDriver();
        $user = $request->user($guard);

        if ($user !== null && $user->status !== 'active') {
            Auth::guard($guard)->logout();

            // Do not invalidate the shared session: other guards may be logged in.
            $request->session()->regenerateToken();

            return response()->json([
                'message' => 'Your account is inactive. Please contact support.',
            ], 401);
        }

        return $next($request);
    }
}