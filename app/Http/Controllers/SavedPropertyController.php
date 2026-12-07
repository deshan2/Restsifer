<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\SavedProperty;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SavedPropertyController extends Controller
{
    private function authorizeTenant(Request $request): void
    {
        abort_unless(
            $request->user()
                && $request->user()->status === 'active'
                && $request->user()->role === 'tenant',
            403,
            'Only active tenants can manage saved properties.'
        );
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorizeTenant($request);

        $savedProperties = SavedProperty::query()
            ->where('user_id', $request->user()->id)
            ->whereHas('property', function ($query) {
                $query->publiclyVisible()
                    ->whereHas('propertyType', function ($typeQuery) {
                        $typeQuery->where('active', true);
                    });
            })
            ->with([
                'property' => function ($query) {
                    $query->select([
                        'id',
                        'title',
                        'description',
                        'rules',
                        'property_type_id',
                        'rent',
                        'deposit',
                        'currency',
                        'rent_period',
                        'city_id',
                        'area_id',
                        'bedrooms',
                        'bathrooms',
                        'size',
                        'size_unit',
                        'is_furnished',
                        'available_from',
                        'created_at',
                    ])->with([
                        'propertyType:id,name',
                        'city:id,city_name',
                        'area:area_id,city_id,area_name',
                        'amenities:id,name',
                        'images:id,property_id,image_path,sort_order,alt_text',
                    ]);
                },
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $savedProperties->through(function (SavedProperty $saved) {
            return [
                'id' => $saved->id,
                'property_id' => $saved->property_id,
                'saved_at' => $saved->created_at,
                'property' => $saved->property,
            ];
        });

        return response()->json($savedProperties);
    }

    public function store(
        Request $request,
        Property $property
    ): JsonResponse {
        $this->authorizeTenant($request);

        abort_unless(
            $property->status === 'active'
                && $property->propertyType()
                    ->where('active', true)
                    ->exists(),
            404,
            'Property is not available.'
        );

        $created = DB::table('saved_properties')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'property_id' => $property->id,
            'created_at' => now(),
        ]);

        $savedProperty = SavedProperty::query()
            ->where('user_id', $request->user()->id)
            ->where('property_id', $property->id)
            ->firstOrFail();

        return response()->json([
            'message' => $created
                ? 'Property saved successfully.'
                : 'Property is already saved.',
            'data' => [
                'id' => $savedProperty->id,
                'property_id' => $savedProperty->property_id,
                'saved_at' => $savedProperty->created_at,
            ],
        ], $created ? 201 : 200);
    }

    public function destroy(
        Request $request,
        Property $property
    ): JsonResponse {
        $this->authorizeTenant($request);

        $deleted = SavedProperty::query()
            ->where('user_id', $request->user()->id)
            ->where('property_id', $property->id)
            ->delete();

        abort_unless(
            $deleted > 0,
            404,
            'Saved property was not found.'
        );

        return response()->json([
            'message' => 'Saved property removed successfully.',
        ]);
    }
}