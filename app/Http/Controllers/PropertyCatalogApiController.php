<?php

namespace App\Http\Controllers;

use App\Models\Amenity;
use App\Models\Area;
use App\Models\City;
use App\Models\PropertyType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PropertyCatalogApiController extends Controller
{
    private function authorizeCatalog(): void
    {
        Gate::authorize('manage-property-catalog');
    }

    public function index(): JsonResponse
    {
        $this->authorizeCatalog();

        return response()->json([
            'data' => [
                'property_types' => PropertyType::query()
                    ->orderBy('name')
                    ->get(),

                'cities' => City::query()
                    ->with(['areas' => fn ($query) => $query->orderBy('area_name')])
                    ->orderBy('city_name')
                    ->get(),

                'areas' => Area::query()
                    ->with('city:id,city_name')
                    ->orderBy('area_name')
                    ->get(),

                'amenities' => Amenity::query()
                    ->withCount('properties')
                    ->orderBy('name')
                    ->get(),
            ],
        ]);
    }

    // --------------------------------------------------------
    // PROPERTY TYPES
    // --------------------------------------------------------

    public function storePropertyType(Request $request): JsonResponse
    {
        $this->authorizeCatalog();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:property_types,name'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $item = PropertyType::create([
            'name' => $validated['name'],
            'active' => $validated['active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Property type created successfully.',
            'data' => $item,
        ], 201);
    }

    public function updatePropertyType(Request $request, int $id): JsonResponse
    {
        $this->authorizeCatalog();

        $item = PropertyType::findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('property_types', 'name')->ignore($item->id),
            ],
            'active' => ['sometimes', 'boolean'],
        ]);

        $item->update($validated);

        return response()->json([
            'message' => 'Property type updated successfully.',
            'data' => $item->fresh(),
        ]);
    }

    public function deletePropertyType(int $id): JsonResponse
    {
        $this->authorizeCatalog();

        $item = PropertyType::findOrFail($id);

        if ($item->properties()->exists()) {
            return response()->json([
                'message' => 'This property type is currently used by properties and cannot be deleted.',
            ], 409);
        }

        $item->delete();

        return response()->json([
            'message' => 'Property type deleted successfully.',
        ]);
    }

    // --------------------------------------------------------
    // CITIES
    // --------------------------------------------------------

    public function storeCity(Request $request): JsonResponse
    {
        $this->authorizeCatalog();

        $validated = $request->validate([
            'city_name' => ['required', 'string', 'max:100', 'unique:cities,city_name'],
        ]);

        $item = City::create($validated);

        return response()->json([
            'message' => 'City created successfully.',
            'data' => $item,
        ], 201);
    }

    public function updateCity(Request $request, int $id): JsonResponse
    {
        $this->authorizeCatalog();

        $item = City::findOrFail($id);

        $validated = $request->validate([
            'city_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('cities', 'city_name')->ignore($item->id),
            ],
        ]);

        $item->update($validated);

        return response()->json([
            'message' => 'City updated successfully.',
            'data' => $item->fresh(),
        ]);
    }

    public function deleteCity(int $id): JsonResponse
    {
        $this->authorizeCatalog();

        $item = City::findOrFail($id);

        if ($item->properties()->exists() || $item->areas()->exists()) {
            return response()->json([
                'message' => 'This city has properties or areas linked to it and cannot be deleted.',
            ], 409);
        }

        $item->delete();

        return response()->json([
            'message' => 'City deleted successfully.',
        ]);
    }

    // --------------------------------------------------------
    // AREAS
    // --------------------------------------------------------

    public function storeArea(Request $request): JsonResponse
    {
        $this->authorizeCatalog();

        $validated = $request->validate([
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'area_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('areas', 'area_name')
                    ->where(fn ($query) => $query->where('city_id', $request->input('city_id'))),
            ],
        ]);

        $item = Area::create($validated);
        $item->load('city:id,city_name');

        return response()->json([
            'message' => 'Area created successfully.',
            'data' => $item,
        ], 201);
    }

    public function updateArea(Request $request, int $id): JsonResponse
    {
        $this->authorizeCatalog();

        $item = Area::findOrFail($id);

        $validated = $request->validate([
            'city_id' => ['sometimes', 'required', 'integer', 'exists:cities,id'],
            'area_name' => ['sometimes', 'required', 'string', 'max:100'],
        ]);

        $cityId = $validated['city_id'] ?? $item->city_id;
        $areaName = $validated['area_name'] ?? $item->area_name;

        validator(
            ['area_name' => $areaName],
            [
                'area_name' => [
                    Rule::unique('areas', 'area_name')
                        ->where(fn ($query) => $query->where('city_id', $cityId))
                        ->ignore($item->area_id, 'area_id'),
                ],
            ]
        )->validate();

        if ((int) $cityId !== (int) $item->city_id
            && $item->properties()->exists()) {
            return response()->json([
                'message' => 'This area cannot be moved to another city while properties are linked to it.',
            ], 409);
        }

        $item->update([
            'city_id' => $cityId,
            'area_name' => $areaName,
        ]);

        $item->load('city:id,city_name');

        return response()->json([
            'message' => 'Area updated successfully.',
            'data' => $item,
        ]);
    }

    public function deleteArea(int $id): JsonResponse
    {
        $this->authorizeCatalog();

        $item = Area::findOrFail($id);

        if ($item->properties()->exists()) {
            return response()->json([
                'message' => 'This area is currently used by properties and cannot be deleted.',
            ], 409);
        }

        $item->delete();

        return response()->json([
            'message' => 'Area deleted successfully.',
        ]);
    }

    // --------------------------------------------------------
    // AMENITIES
    // --------------------------------------------------------

    public function storeAmenity(Request $request): JsonResponse
    {
        $this->authorizeCatalog();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:amenities,name'],
        ]);

        $item = Amenity::create($validated);

        return response()->json([
            'message' => 'Amenity created successfully.',
            'data' => $item,
        ], 201);
    }

    public function updateAmenity(Request $request, int $id): JsonResponse
    {
        $this->authorizeCatalog();

        $item = Amenity::findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('amenities', 'name')->ignore($item->id),
            ],
        ]);

        $item->update($validated);

        return response()->json([
            'message' => 'Amenity updated successfully.',
            'data' => $item->fresh(),
        ]);
    }

    public function deleteAmenity(int $id): JsonResponse
    {
        $this->authorizeCatalog();

        $item = Amenity::findOrFail($id);

        if ($item->properties()->exists()) {
            return response()->json([
                'message' => 'This amenity is currently linked to properties and cannot be deleted.',
            ], 409);
        }

        $item->delete();

        return response()->json([
            'message' => 'Amenity deleted successfully.',
        ]);
    }
}