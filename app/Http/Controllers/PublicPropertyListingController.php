<?php

namespace App\Http\Controllers;

use App\Models\Amenity;
use App\Models\Area;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicPropertyListingController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')],
            'area_id' => ['nullable', 'integer', Rule::exists('areas', 'area_id')],
            'currency' => ['nullable', Rule::in(['LKR', 'USD'])],
            'min_rent' => ['nullable', 'numeric', 'min:0'],
            'max_rent' => ['nullable', 'numeric', 'gt:0', 'gte:min_rent'],
            'property_type_id' => [
                'nullable',
                'integer',
                Rule::exists('property_types', 'id')->where(
                    fn ($query) => $query->where('active', true)
                ),
            ],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:255'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:255'],
            'furnished' => ['nullable', Rule::in(['furnished', 'unfurnished'])],
            'amenities' => ['nullable', 'array', 'max:30'],
            'amenities.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('amenities', 'id'),
            ],
            'sort' => [
                'nullable',
                Rule::in(['newest', 'rent_asc', 'rent_desc']),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $currency = $validated['currency'] ?? 'LKR';

        $query = Property::query()
            ->publiclyVisible()
            ->where('currency', $currency)
            ->whereHas('propertyType', function ($typeQuery) {
                $typeQuery->where('active', true);
            })
            ->select([
                'id',
                'title',
                'description',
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
                'images:id,property_id,image_path,sort_order,alt_text',
                'amenities:id,name',
            ]);

        if (!empty($validated['q'])) {
            $term = trim($validated['q']);

            $query->where(function ($search) use ($term) {
                $search->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhereHas('city', fn ($city) =>
                        $city->where('city_name', 'like', "%{$term}%")
                    )
                    ->orWhereHas('area', fn ($area) =>
                        $area->where('area_name', 'like', "%{$term}%")
                    );
            });
        }

        if (!empty($validated['city_id'])) {
            $query->where('city_id', $validated['city_id']);
        }

        if (!empty($validated['area_id'])) {
            $query->where('area_id', $validated['area_id']);
        }

        if (!empty($validated['min_rent'])) {
            $query->where('rent', '>=', $validated['min_rent']);
        }

        if (!empty($validated['max_rent'])) {
            $query->where('rent', '<=', $validated['max_rent']);
        }

        if (!empty($validated['property_type_id'])) {
            $query->where('property_type_id', $validated['property_type_id']);
        }

        if (isset($validated['bedrooms'])) {
            $query->where('bedrooms', '>=', $validated['bedrooms']);
        }

        if (isset($validated['bathrooms'])) {
            $query->where('bathrooms', '>=', $validated['bathrooms']);
        }

        if (($validated['furnished'] ?? null) === 'furnished') {
            $query->where('is_furnished', true);
        } elseif (($validated['furnished'] ?? null) === 'unfurnished') {
            $query->where('is_furnished', false);
        }

        if (!empty($validated['amenities'])) {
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

        $sort = $validated['sort'] ?? 'newest';

        if ($sort === 'rent_asc') {
            $query->orderBy('rent')->orderByDesc('id');
        } elseif ($sort === 'rent_desc') {
            $query->orderByDesc('rent')->orderByDesc('id');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $properties = $query->paginate(12)->withQueryString();

        // Filter options are read from the existing database.
        $cities = City::query()
            ->whereHas('properties', fn ($property) =>
                $property->publiclyVisible()
            )
            ->orderBy('city_name')
            ->get(['id', 'city_name']);

        $areasQuery = Area::query()
            ->whereHas('properties', fn ($property) =>
                $property->publiclyVisible()
            );

        if (!empty($validated['city_id'])) {
            $areasQuery->where('city_id', $validated['city_id']);
        }

        $areas = $areasQuery->orderBy('area_name')
            ->get(['area_id', 'city_id', 'area_name']);

        $propertyTypes = PropertyType::query()
            ->where('active', true)
            ->whereHas('properties', fn ($property) =>
                $property->publiclyVisible()
            )
            ->orderBy('name')
            ->get(['id', 'name']);

        $amenities = Amenity::query()
            ->whereHas('properties', fn ($property) =>
                $property->publiclyVisible()
            )
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('public.properties.index', [
            'properties' => $properties,
            'cities' => $cities,
            'areas' => $areas,
            'propertyTypes' => $propertyTypes,
            'amenities' => $amenities,
            'filters' => $validated,
            'currency' => $currency,
        ]);
    }
}