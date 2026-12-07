<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Property;
use App\Models\PropertyType;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicHomeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only([
            'city_id',
            'property_type_id',
            'max_rent',
            'rent_period',
        ]);

        $query = Property::query()
            ->publiclyVisible()
            ->whereHas('propertyType', fn ($type) => $type->where('active', true))
            ->with([
                'propertyType:id,name',
                'city:id,city_name',
                'area:area_id,city_id,area_name',
                'images:id,property_id,image_path,sort_order,alt_text',
            ]);

        if (is_numeric($filters['city_id'] ?? null)) {
            $query->where('city_id', (int) $filters['city_id']);
        }

        if (is_numeric($filters['property_type_id'] ?? null)) {
            $query->where('property_type_id', (int) $filters['property_type_id']);
        }

        if (is_numeric($filters['max_rent'] ?? null) && (float) $filters['max_rent'] > 0) {
            $query->where('rent', '<=', (float) $filters['max_rent']);
        }

        if (in_array($filters['rent_period'] ?? null, ['daily', 'weekly', 'monthly'], true)) {
            $query->where('rent_period', $filters['rent_period']);
        }

        $properties = $query
            ->latest()
            ->limit(6)
            ->get();

        $propertyTypes = PropertyType::query()
            ->where('active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $cities = City::query()
            ->whereHas('properties', fn ($property) => $property->where('status', 'active'))
            ->orderBy('city_name')
            ->get(['id', 'city_name']);

        return view('public.home', [
            'properties' => $properties,
            'propertyTypes' => $propertyTypes,
            'cities' => $cities,
            'filters' => $filters,
        ]);
    }
}