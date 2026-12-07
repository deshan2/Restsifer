<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PropertyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Property::class);

        $user = $request->user();

        $query = $user->role === 'landlord'
            ? $user->ownedProperties()
            : $user->assignedProperties();

        $properties = $query
            ->with(['propertyType', 'city', 'area', 'amenities', 'images'])
            ->latest()
            ->paginate(15);

        return response()->json($properties);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Property::class);

        $validated = $this->validateProperty($request);

        $amenityIds = $validated['amenities'] ?? [];
        unset($validated['amenities']);

        $property = DB::transaction(function () use (
            $validated,
            $amenityIds,
            $request
        ): Property {
            $property = Property::create([
                ...$validated,
                'owner_id' => $request->user()->id,
            ]);

            if ($amenityIds !== []) {
                $property->amenities()->sync($amenityIds);
            }

            AuditLog::create([
                'actor_id' => $request->user()->id,
                'action' => 'property.submitted',
                'entity_type' => 'property',
                'entity_id' => $property->id,
                'description' => 'Property submitted for moderation.',
                'created_at' => now(),
            ]);

            return $property;
        });

        $property->refresh();

        $property->load([
            'propertyType',
            'city',
            'area',
            'amenities',
            'images',
        ]);

        return response()->json([
            'message' => 'Property draft created successfully.',
            'data' => $property,
        ], 201);
    }

    public function show(Property $property): JsonResponse
    {
        Gate::authorize('view', $property);

        $property->refresh();

        $property->load([
            'propertyType',
            'city',
            'area',
            'amenities',
            'images',
        ]);

        return response()->json([
            'data' => $property,
        ]);
    }

    public function update(Request $request, Property $property): JsonResponse
    {
        Gate::authorize('update', $property);

        $validated = $this->validateProperty($request, $property);

        $amenitiesProvided = array_key_exists('amenities', $validated);
        $amenityIds = $validated['amenities'] ?? [];

        unset($validated['amenities']);

        [$property, $propertyChanged, $amenitiesChanged] = DB::transaction(
            function () use (
                $request,
                $property,
                $validated,
                $amenitiesProvided,
                $amenityIds
            ): array {
                $lockedProperty = Property::query()
                    ->whereKey($property->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                Gate::authorize('update', $lockedProperty);

                $lockedProperty->fill($validated);

                $currentIds = [];

                if ($amenitiesProvided) {
                    $currentIds = $lockedProperty->amenities()
                        ->pluck('amenities.id')
                        ->map(fn ($id) => (int) $id)
                        ->sort()
                        ->values()
                        ->all();
                }

                $newIds = array_map('intval', $amenityIds);
                sort($newIds);

                $amenitiesChanged = $amenitiesProvided
                    && $currentIds !== $newIds;

                $propertyChanged = $lockedProperty->isDirty();

                if ($propertyChanged || $amenitiesChanged) {
                    $lockedProperty->forceFill([
                        'status' => 'pending',
                    ])->save();

                    if ($amenitiesChanged) {
                        $lockedProperty->amenities()->sync($amenityIds);
                    }

                    AuditLog::create([
                        'actor_id' => $request->user()->id,
                        'action' => 'property.resubmitted',
                        'entity_type' => 'property',
                        'entity_id' => $lockedProperty->id,
                        'description' => 'Property updated and resubmitted for moderation.',
                        'created_at' => now(),
                    ]);
                }

                return [
                    $lockedProperty,
                    $propertyChanged,
                    $amenitiesChanged,
                ];
            }
        );

        $property->refresh();

        $property->load([
            'propertyType',
            'city',
            'area',
            'amenities',
            'images',
        ]);

        return response()->json([
            'message' => ($propertyChanged || $amenitiesChanged)
                ? 'Property updated and submitted for moderation.'
                : 'No property changes were necessary.',
            'data' => $property,
        ]);
    }

    public function destroy(Property $property): JsonResponse
    {
        Gate::authorize('delete', $property);

        $property->forceFill([
            'status' => 'archived',
        ])->save();

        return response()->json([
            'message' => 'Property archived successfully.',
        ]);
    }

    public function assignAgent(Request $request, Property $property): JsonResponse
    {
        Gate::authorize('manageAgentAssignment', $property);

        $validated = $request->validate([
            'agent_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where(fn ($query) => $query
                        ->where('role', 'agent')
                        ->where('status', 'active')),
            ],
        ]);

        $agent = User::findOrFail($validated['agent_id']);

        Gate::authorize('assignAgent', [$property, $agent]);

        $property->forceFill([
            'agent_id' => $agent->id,
        ])->save();

        $property->load(['agent']);

        return response()->json([
            'message' => 'Property agent assigned successfully.',
            'data' => $property,
        ]);
    }

    public function unassignAgent(Property $property): JsonResponse
    {
        Gate::authorize('unassignAgent', $property);

        $property->forceFill([
            'agent_id' => null,
        ])->save();

        $property->load(['agent']);

        return response()->json([
            'message' => 'Property agent assignment removed successfully.',
            'data' => $property,
        ]);
    }

    private function validateProperty(
        Request $request,
        ?Property $property = null
    ): array {
        $creating = $property === null;

        $cityId = $request->input(
            'city_id',
            $property?->city_id
        );

        $areaRequired = $creating || $request->exists('city_id');
        $required = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'title' => [$required, 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'rules' => ['sometimes', 'nullable', 'string', 'max:10000'],

            'property_type_id' => [
                $required,
                'integer',
                Rule::exists('property_types', 'id')
                    ->where(fn ($query) => $query->where('active', true)),
            ],

            'rent' => [$required, 'numeric', 'gt:0'],
            'deposit' => ['sometimes', 'numeric', 'min:0'],
            'currency' => [
                'sometimes',
                'string',
                'size:3',
                'regex:/^[A-Z]{3}$/',
            ],
            'rent_period' => [
                'sometimes',
                Rule::in(['daily', 'weekly', 'monthly']),
            ],

            'city_id' => [
                $required,
                'integer',
                Rule::exists('cities', 'id'),
            ],

            'area_id' => [
                $areaRequired ? 'required' : 'sometimes',
                'integer',
                Rule::exists('areas', 'area_id')
                    ->where(fn ($query) => $query->where('city_id', $cityId)),
            ],

            'bedrooms' => ['sometimes', 'integer', 'min:0', 'max:255'],
            'bathrooms' => ['sometimes', 'integer', 'min:0', 'max:255'],
            'size' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
            'size_unit' => ['sometimes', Rule::in(['sqft', 'sqm'])],
            'is_furnished' => ['sometimes', 'boolean'],
            'available_from' => ['sometimes', 'nullable', 'date'],

            'amenities' => ['sometimes', 'array', 'max:30'],
            'amenities.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('amenities', 'id'),
            ],
        ]);
    }
}