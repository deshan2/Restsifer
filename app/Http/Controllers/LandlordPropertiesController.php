<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Amenity;
use App\Models\Area;
use App\Models\City;
use App\Models\PropertyType;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LandlordPropertiesController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless($user && $user->role === 'landlord', 403);

        $query = Property::query()
            ->where('owner_id', $user->id)
            ->with([
                'propertyType',
                'city',
                'area',
                'images',
            ])
            ->withCount('enquiries');

        $allowedStatuses = [
            'pending',
            'active',
            'rejected',
            'rented',
            'paused',
            'archived',
        ];

        $status = $request->query('status');

        if (in_array($status, $allowedStatuses, true)) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('title', 'like', '%' . $search . '%')
                    ->orWhereHas('city', function ($cityQuery) use ($search) {
                        $cityQuery->where('city_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('area', function ($areaQuery) use ($search) {
                        $areaQuery->where('area_name', 'like', '%' . $search . '%');
                    });
            });
        }

        $properties = $query
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('landlord.properties.index', [
            'user' => $user,
            'properties' => $properties,
            'selectedStatus' => $status,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        abort_unless($user && $user->role === 'landlord', 403);

        return view('landlord.properties.create', [
            'user' => $user,
            'propertyTypes' => PropertyType::query()
                ->where('active', true)
                ->orderBy('name')
                ->get(),
            'cities' => City::query()
                ->orderBy('city_name')
                ->get(),
            'areas' => Area::query()
                ->orderBy('area_name')
                ->get(),
            'amenities' => Amenity::query()
                ->orderBy('name')
                ->get(),
        ]);
    }
    public function edit(Request $request, Property $property): View
    {
        $user = $request->user();

        abort_unless($user && $user->role === 'landlord', 403);
        abort_unless((int) $property->owner_id === (int) $user->id, 404);

        $property->load(['propertyType', 'city', 'area', 'amenities', 'images']);

        return view('landlord.properties.edit', [
            'property' => $property,
            'propertyTypes' => PropertyType::query()->where('active', true)->orderBy('name')->get(),
            'cities' => City::query()->orderBy('city_name')->get(),
            'areas' => Area::query()->orderBy('area_name')->get(),
            'amenities' => Amenity::query()->orderBy('name')->get(),
        ]);
    }
    public function pause(Request $request, Property $property): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user
            && $user->role === 'landlord'
            && (int) $property->owner_id === (int) $user->id,
            403
        );

        DB::transaction(function () use ($property, $user): void {
            $lockedProperty = Property::query()
                ->whereKey($property->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                (int) $lockedProperty->owner_id === (int) $user->id,
                403
            );

            abort_unless(
                $lockedProperty->status === 'active',
                409,
                'Only active listings can be paused.'
            );

            $lockedProperty->forceFill([
                'status' => 'paused',
            ])->save();

            AuditLog::create([
                'actor_id' => $user->id,
                'action' => 'property.paused_by_owner',
                'entity_type' => 'property',
                'entity_id' => $lockedProperty->id,
                'description' => 'Property listing paused by its owner.',
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Property listing paused successfully.',
        ]);
    }
}