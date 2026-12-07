<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Area;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_property_relationships_work_correctly(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $agent = User::factory()->create(['role' => 'agent']);

        $typeId = PropertyType::insertGetId([
            'name' => 'Apartment',
            'active' => true,
        ]);

        $cityId = City::insertGetId([
            'city_name' => 'Colombo',
        ]);

        $areaId = Area::insertGetId([
            'city_id' => $cityId,
            'area_name' => 'Nugegoda',
        ]);

        $amenityId = Amenity::insertGetId([
            'name' => 'Parking',
        ]);

        $property = Property::create([
            'owner_id' => $owner->id,
            'agent_id' => $agent->id,
            'title' => 'Test Apartment',
            'description' => 'Property relationship test',
            'property_type_id' => $typeId,
            'rent' => 75000,
            'deposit' => 150000,
            'currency' => 'LKR',
            'rent_period' => 'monthly',
            'city_id' => $cityId,
            'area_id' => $areaId,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'size' => 1200,
            'size_unit' => 'sqft',
            'is_furnished' => true,
        ]);

        $this->assertEquals($owner->id, $property->owner->id);
        $this->assertEquals($agent->id, $property->agent->id);
        $this->assertEquals($typeId, $property->propertyType->id);
        $this->assertEquals($cityId, $property->city->id);
        $this->assertEquals($areaId, $property->area->area_id);

        $image = PropertyImage::create([
            'property_id' => $property->id,
            'image_path' => 'properties/test-image.jpg',
            'sort_order' => 1,
            'alt_text' => 'Test apartment',
        ]);

        $this->assertTrue(
            $property->images->contains('id', $image->id)
        );

        $property->amenities()->attach($amenityId);

        $this->assertTrue(
            $property->amenities->contains('id', $amenityId)
        );

        $this->assertTrue(
            $owner->ownedProperties->contains('id', $property->id)
        );

        $this->assertTrue(
            $agent->assignedProperties->contains('id', $property->id)
        );
    }

    public function test_public_visibility_scope_returns_active_properties_only(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);

        $typeId = PropertyType::insertGetId([
            'name' => 'House',
            'active' => true,
        ]);

        $cityId = City::insertGetId([
            'city_name' => 'Kandy',
        ]);

        $areaId = Area::insertGetId([
            'city_id' => $cityId,
            'area_name' => 'Peradeniya',
        ]);

        $pending = Property::create([
            'owner_id' => $owner->id,
            'title' => 'Pending Property',
            'property_type_id' => $typeId,
            'rent' => 50000,
            'city_id' => $cityId,
            'area_id' => $areaId,
        ]);

        $active = Property::create([
            'owner_id' => $owner->id,
            'title' => 'Active Property',
            'property_type_id' => $typeId,
            'rent' => 60000,
            'city_id' => $cityId,
            'area_id' => $areaId,
        ]);

        $active->forceFill(['status' => 'active'])->save();

        $visibleIds = Property::publiclyVisible()->pluck('id');

        $this->assertTrue($visibleIds->contains($active->id));
        $this->assertFalse($visibleIds->contains($pending->id));
    }
}