<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TenantEnquiryDetailsPageController extends Controller
{
    public function show(Request $request, int $enquiry): View|RedirectResponse
    {
        $user = Auth::guard('web')->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->status !== 'active') {
            Auth::guard('web')->logout();
            // Preserve other authenticated guards in the same browser session.
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        abort_unless($user->role === 'tenant', 403);

        return view('tenant.enquiry-details', [
            'user' => $user,
            'enquiryId' => $enquiry,
        ]);
    }
}