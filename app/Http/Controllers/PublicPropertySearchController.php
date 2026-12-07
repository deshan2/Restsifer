<?php

namespace App\Http\Controllers;

use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PublicPropertySearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'city_id' => ['sometimes', 'integer', Rule::exists('cities', 'id')],
            'area_id' => ['sometimes', 'integer', Rule::exists('areas', 'area_id')],
            'property_type_id' => [
                'sometimes',
                'integer',
                Rule::exists('property_types', 'id')->where(
                    fn ($query) => $query->where('active', true)
                ),
            ],

            'min_rent' => ['sometimes', 'numeric', 'gt:0'],
            'max_rent' => ['sometimes', 'numeric', 'gt:0', 'gte:min_rent'],

            'currency' => [
                'required_with:min_rent,max_rent',
                'required_if:sort,rent_asc,rent_desc',
                'string',
                'size:3',
                'regex:/^[A-Z]{3}$/',
            ],

            'rent_period' => [
                'required_with:min_rent,max_rent',
                'required_if:sort,rent_asc,rent_desc',
                Rule::in(['daily', 'weekly', 'monthly']),
            ],

            'min_bedrooms' => ['sometimes', 'integer', 'min:0', 'max:255'],
            'min_bathrooms' => ['sometimes', 'integer', 'min:0', 'max:255'],

            'min_size' => ['sometimes', 'numeric', 'gt:0'],
            'max_size' => ['sometimes', 'numeric', 'gt:0', 'gte:min_size'],
            'size_unit' => [
                'required_with:min_size,max_size',
                Rule::in(['sqft', 'sqm']),
            ],

            'is_furnished' => ['sometimes', 'boolean'],

            'amenities' => ['sometimes', 'array', 'min:1', 'max:30'],
            'amenities.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('amenities', 'id'),
            ],

            'available_on' => ['sometimes', 'date'],
            'posted_within_days' => ['sometimes', 'integer', 'min:1', 'max:365'],

            'sort' => [
                'sometimes',
                Rule::in(['newest', 'rent_asc', 'rent_desc']),
            ],

            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        // Record only aggregate search dimensions. No IP address,
        // account ID, email, phone number or raw query is stored.
        DB::table('property_search_logs')->insert([
            'city_id' => $validated['city_id'] ?? null,
            'property_type_id' => $validated['property_type_id'] ?? null,
            'searched_at' => now(),
        ]);

        $query = Property::query()
            ->publiclyVisible()
            ->whereHas('propertyType', function ($typeQuery) {
                $typeQuery->where('active', true);
            })
            ->select([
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
            ])
            ->with([
                'propertyType:id,name',
                'city:id,city_name',
                'area:area_id,city_id,area_name',
                'amenities:id,name',
                'images:id,property_id,image_path,sort_order,alt_text',
            ]);

        if (isset($validated['city_id'])) {
            $query->where('city_id', $validated['city_id']);
        }

        if (isset($validated['area_id'])) {
            $query->where('area_id', $validated['area_id']);
        }

        if (isset($validated['property_type_id'])) {
            $query->where('property_type_id', $validated['property_type_id']);
        }

        if (isset($validated['min_rent'])) {
            $query->where('rent', '>=', $validated['min_rent']);
        }

        if (isset($validated['max_rent'])) {
            $query->where('rent', '<=', $validated['max_rent']);
        }

        if (isset($validated['currency'])) {
            $query->where('currency', $validated['currency']);
        }

        if (isset($validated['rent_period'])) {
            $query->where('rent_period', $validated['rent_period']);
        }

        if (isset($validated['min_bedrooms'])) {
            $query->where('bedrooms', '>=', $validated['min_bedrooms']);
        }

        if (isset($validated['min_bathrooms'])) {
            $query->where('bathrooms', '>=', $validated['min_bathrooms']);
        }

        if (isset($validated['min_size'])) {
            $query->where('size', '>=', $validated['min_size']);
        }

        if (isset($validated['max_size'])) {
            $query->where('size', '<=', $validated['max_size']);
        }

        if (isset($validated['size_unit'])) {
            $query->where('size_unit', $validated['size_unit']);
        }

        if (isset($validated['is_furnished'])) {
            $query->where('is_furnished', $validated['is_furnished']);
        }

        if (isset($validated['amenities'])) {
            $amenityIds = array_map('intval', $validated['amenities']);

            $query->whereHas(
                'amenities',
                fn ($amenityQuery) => $amenityQuery->whereIn(
                    'amenities.id',
                    $amenityIds
                ),
                '=',
                count($amenityIds)
            );
        }

        if (isset($validated['available_on'])) {
            $query->where(function ($availabilityQuery) use ($validated) {
                $availabilityQuery
                    ->whereNull('available_from')
                    ->orWhereDate(
                        'available_from',
                        '<=',
                        $validated['available_on']
                    );
            });
        }

        if (isset($validated['posted_within_days'])) {
            $query->where(
                'created_at',
                '>=',
                now()->subDays($validated['posted_within_days'])
            );
        }

        $sort = $validated['sort'] ?? 'newest';

        if ($sort === 'rent_asc') {
            $query->orderBy('rent')->orderByDesc('id');
        } elseif ($sort === 'rent_desc') {
            $query->orderByDesc('rent')->orderByDesc('id');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $properties = $query->paginate(
            $validated['per_page'] ?? 15
        )->withQueryString();

        return response()->json($properties);
    }
}