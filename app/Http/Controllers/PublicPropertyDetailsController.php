<?php

namespace App\Http\Controllers;

use App\Models\Property;
use Illuminate\Contracts\View\View;

class PublicPropertyDetailsController extends Controller
{
    public function show(int $property): View
    {
        $listing = Property::query()
            ->publiclyVisible()
            ->whereHas('propertyType', function ($query) {
                $query->where('active', true);
            })
            ->with([
                'propertyType:id,name',
                'city:id,city_name',
                'area:area_id,city_id,area_name',
                'images:id,property_id,image_path,sort_order,alt_text',
                'amenities:id,name',
                'owner:id,name',
                'agent' => function ($query) {
                    $query->select('id', 'name')
                        ->where('role', 'agent')
                        ->where('status', 'active');
                },
            ])
            ->findOrFail($property);

        return view('public.properties.show', [
            'property' => $listing,
        ]);
    }
}