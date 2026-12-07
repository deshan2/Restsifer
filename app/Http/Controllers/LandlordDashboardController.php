<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Property;
use App\Models\ViewingRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandlordDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless(
            $user && $user->status === 'active' && $user->role === 'landlord',
            403
        );

        $properties = Property::query()
            ->where('owner_id', $user->id);

        $propertyStats = [
            'total' => (clone $properties)->count(),
            'active' => (clone $properties)->where('status', 'active')->count(),
            'pending' => (clone $properties)->where('status', 'pending')->count(),
            'rejected' => (clone $properties)->where('status', 'rejected')->count(),
            'rented' => (clone $properties)->where('status', 'rented')->count(),
            'paused' => (clone $properties)->where('status', 'paused')->count(),
            'archived' => (clone $properties)->where('status', 'archived')->count(),
        ];

        $enquiryQuery = Enquiry::query()
            ->where('owner_id', $user->id);

        $enquiryStats = [
            'total' => (clone $enquiryQuery)->count(),
            'new' => (clone $enquiryQuery)->where('status', 'pending')->count(),
            'open' => (clone $enquiryQuery)->where('status', '!=', 'closed')->count(),
        ];

        $viewingQuery = ViewingRequest::query()
            ->where('owner_id', $user->id);

        $upcomingViewings = (clone $viewingQuery)
            ->where('requested_at', '>=', now())
            ->whereIn('status', ['pending', 'confirmed'])
            ->with([
                'property:id,title',
                'tenant:id,name',
            ])
            ->orderBy('requested_at')
            ->limit(5)
            ->get();

        $upcomingViewingCount = (clone $viewingQuery)
            ->where('requested_at', '>=', now())
            ->whereIn('status', ['pending', 'confirmed'])
            ->count();

        $recentEnquiries = (clone $enquiryQuery)
            ->with([
                'property:id,title',
                'tenant:id,name',
            ])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $recentProperties = (clone $properties)
            ->with(['propertyType', 'city'])
            ->latest()
            ->limit(5)
            ->get();

        return view('landlord.dashboard', [
            'user' => $user,
            'propertyStats' => $propertyStats,
            'enquiryStats' => $enquiryStats,
            'upcomingViewings' => $upcomingViewings,
            'upcomingViewingCount' => $upcomingViewingCount,
            'recentEnquiries' => $recentEnquiries,
            'recentProperties' => $recentProperties,
        ]);
    }
}