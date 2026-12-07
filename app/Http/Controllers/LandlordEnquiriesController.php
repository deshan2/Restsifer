<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandlordEnquiriesController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless(
            $user && $user->status === 'active' && $user->role === 'landlord',
            403
        );

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:pending,responded,closed'],
            'property_id' => ['nullable', 'integer'],
        ]);

        $query = Enquiry::query()
            ->where('owner_id', $user->id)
            ->with([
                'property:id,title',
                'tenant:id,name',
            ])
            ->withMax('messages', 'sent_at');

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($builder) use ($search) {
                $builder->where('message', 'like', "%{$search}%")
                    ->orWhereHas('tenant', function ($tenantQuery) use ($search) {
                        $tenantQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('property', function ($propertyQuery) use ($search) {
                        $propertyQuery->where('title', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['property_id'])) {
            $query->whereHas('property', function ($propertyQuery) use ($user, $filters) {
                $propertyQuery
                    ->where('owner_id', $user->id)
                    ->whereKey($filters['property_id']);
            });
        }

        $enquiries = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $properties = Property::query()
            ->where('owner_id', $user->id)
            ->whereHas('enquiries')
            ->orderBy('title')
            ->get(['id', 'title']);

        $countsQuery = Enquiry::query()->where('owner_id', $user->id);

        $counts = [
            'total' => (clone $countsQuery)->count(),
            'pending' => (clone $countsQuery)->where('status', 'pending')->count(),
            'responded' => (clone $countsQuery)->where('status', 'responded')->count(),
            'closed' => (clone $countsQuery)->where('status', 'closed')->count(),
        ];

        return view('landlord.enquiries.index', [
            'user' => $user,
            'enquiries' => $enquiries,
            'properties' => $properties,
            'counts' => $counts,
            'filters' => $filters,
        ]);
    }
}