<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Area;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicPropertySearchApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private int $typeId;
    private int $cityId;
    private int $areaId;
    private int $amenityId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'role' => 'landlord',
            'status' => 'active',
        ]);

        $this->typeId = PropertyType::insertGetId([
            'name' => 'Apartment',
            'active' => true,
        ]);

        $this->cityId = City::insertGetId([
            'city_name' => 'Colombo',
        ]);

        $this->areaId = Area::insertGetId([
            'city_id' => $this->cityId,
            'area_name' => 'Nugegoda',
        ]);

        $this->amenityId = Amenity::insertGetId([
            'name' => 'Parking',
        ]);
    }

    private function createProperty(array $attributes = []): Property
    {
        $status = $attributes['status'] ?? 'active';
        unset($attributes['status']);

        $property = Property::create(array_merge([
            'owner_id' => $this->owner->id,
            'title' => 'Test Apartment',
            'description' => 'Public search test property.',
            'rules' => 'No smoking.',
            'property_type_id' => $this->typeId,
            'rent' => 75000,
            'deposit' => 150000,
            'currency' => 'LKR',
            'rent_period' => 'monthly',
            'city_id' => $this->cityId,
            'area_id' => $this->areaId,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'size' => 1200,
            'size_unit' => 'sqft',
            'is_furnished' => true,
        ], $attributes));

        $property->forceFill(['status' => $status])->save();

        return $property->refresh();
    }

    public function test_public_search_does_not_require_authentication(): void
    {
        $property = $this->createProperty();

        $this->getJson('/api/properties/search')
            ->assertOk()
            ->assertJsonPath('data.0.id', $property->id);
    }

    public function test_search_returns_only_active_properties(): void
    {
        $active = $this->createProperty(['title' => 'Active Listing']);

        $this->createProperty([
            'title' => 'Pending Listing',
            'status' => 'pending',
        ]);

        $this->createProperty([
            'title' => 'Rejected Listing',
            'status' => 'rejected',
        ]);

        $this->createProperty([
            'title' => 'Rented Listing',
            'status' => 'rented',
        ]);

        $this->createProperty([
            'title' => 'Paused Listing',
            'status' => 'paused',
        ]);

        $this->createProperty([
            'title' => 'Archived Listing',
            'status' => 'archived',
        ]);

        $response = $this->getJson('/api/properties/search');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id);
    }

    public function test_search_filters_by_location_and_property_type(): void
    {
        $matching = $this->createProperty();

        $anotherCityId = City::insertGetId([
            'city_name' => 'Kandy',
        ]);

        $anotherAreaId = Area::insertGetId([
            'city_id' => $anotherCityId,
            'area_name' => 'Peradeniya',
        ]);

        $this->createProperty([
            'title' => 'Kandy Property',
            'city_id' => $anotherCityId,
            'area_id' => $anotherAreaId,
        ]);

        $response = $this->getJson(
            '/api/properties/search?' . http_build_query([
                'city_id' => $this->cityId,
                'area_id' => $this->areaId,
                'property_type_id' => $this->typeId,
            ])
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id);
    }

    public function test_search_filters_by_rent_currency_and_period(): void
    {
        $matching = $this->createProperty([
            'rent' => 75000,
            'currency' => 'LKR',
            'rent_period' => 'monthly',
        ]);

        $this->createProperty([
            'title' => 'Expensive Property',
            'rent' => 150000,
        ]);

        $this->createProperty([
            'title' => 'Other Currency',
            'rent' => 80000,
            'currency' => 'USD',
        ]);

        $response = $this->getJson(
            '/api/properties/search?' . http_build_query([
                'min_rent' => 70000,
                'max_rent' => 90000,
                'currency' => 'LKR',
                'rent_period' => 'monthly',
            ])
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id);
    }

    public function test_search_filters_by_bedrooms_bathrooms_size_and_furnished(): void
    {
        $matching = $this->createProperty([
            'bedrooms' => 3,
            'bathrooms' => 2,
            'size' => 1500,
            'size_unit' => 'sqft',
            'is_furnished' => true,
        ]);

        $this->createProperty([
            'title' => 'Smaller Property',
            'bedrooms' => 1,
            'bathrooms' => 1,
            'size' => 700,
        ]);

        $response = $this->getJson(
            '/api/properties/search?' . http_build_query([
                'min_bedrooms' => 2,
                'min_bathrooms' => 2,
                'min_size' => 1000,
                'max_size' => 2000,
                'size_unit' => 'sqft',
                'is_furnished' => 1,
            ])
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id);
    }

    public function test_search_requires_all_selected_amenities(): void
    {
        $secondAmenityId = Amenity::insertGetId([
            'name' => 'Swimming Pool',
        ]);

        $matching = $this->createProperty();
        $matching->amenities()->attach([
            $this->amenityId,
            $secondAmenityId,
        ]);

        $this->createProperty()->amenities()->attach($this->amenityId);

        $response = $this->getJson(
            '/api/properties/search?' . http_build_query([
                'amenities' => [
                    $this->amenityId,
                    $secondAmenityId,
                ],
            ])
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matching->id);
    }

    public function test_search_filters_by_available_date(): void
    {
        $available = $this->createProperty([
            'title' => 'Available Now',
            'available_from' => '2026-12-01',
        ]);

        $this->createProperty([
            'title' => 'Available Later',
            'available_from' => '2027-02-01',
        ]);

        $this->createProperty([
            'title' => 'Availability Not Specified',
            'available_from' => null,
        ]);

        $response = $this->getJson(
            '/api/properties/search?available_on=2026-12-15'
        );

        $response->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertContains(
            $available->id,
            collect($response->json('data'))->pluck('id')->all()
        );
    }

    public function test_search_filters_by_listing_freshness(): void
    {
        $recent = $this->createProperty([
            'title' => 'Recent Listing',
        ]);

        $old = $this->createProperty([
            'title' => 'Old Listing',
        ]);

        DB::table('properties')
            ->where('id', $old->id)
            ->update([
                'created_at' => now()->subDays(60),
            ]);

        $response = $this->getJson(
            '/api/properties/search?posted_within_days=30'
        );

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $recent->id);
    }

    public function test_search_supports_rent_sorting(): void
    {
        $expensive = $this->createProperty([
            'title' => 'Expensive',
            'rent' => 100000,
        ]);

        $cheap = $this->createProperty([
            'title' => 'Cheap',
            'rent' => 50000,
        ]);

        $ascending = $this->getJson(
            '/api/properties/search?sort=rent_asc&currency=LKR&rent_period=monthly'
        );

        $ascending->assertOk()
            ->assertJsonPath('data.0.id', $cheap->id)
            ->assertJsonPath('data.1.id', $expensive->id);

        $descending = $this->getJson(
            '/api/properties/search?sort=rent_desc&currency=LKR&rent_period=monthly'
        );

        $descending->assertOk()
            ->assertJsonPath('data.0.id', $expensive->id)
            ->assertJsonPath('data.1.id', $cheap->id);
    }

    public function test_search_supports_pagination(): void
    {
        $this->createProperty(['title' => 'Listing One']);
        $this->createProperty(['title' => 'Listing Two']);
        $this->createProperty(['title' => 'Listing Three']);

        $response = $this->getJson(
            '/api/properties/search?per_page=2&page=1'
        );

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('per_page', 2)
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 2);
    }

    public function test_invalid_search_filters_are_rejected(): void
    {
        $this->getJson(
            '/api/properties/search?min_rent=100000&max_rent=50000&currency=LKR&rent_period=monthly'
        )->assertUnprocessable()
            ->assertJsonValidationErrors(['max_rent']);

        $this->getJson(
            '/api/properties/search?min_rent=50000'
        )->assertUnprocessable()
            ->assertJsonValidationErrors(['currency', 'rent_period']);

        $this->getJson(
            '/api/properties/search?sort=rent_asc'
        )->assertUnprocessable()
            ->assertJsonValidationErrors(['currency', 'rent_period']);

        $this->getJson(
            '/api/properties/search?per_page=100'
        )->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_public_search_does_not_expose_internal_owner_or_agent_ids(): void
    {
        $this->createProperty();

        $response = $this->getJson('/api/properties/search');

        $response->assertOk();

        $propertyData = $response->json('data.0');

        $this->assertArrayNotHasKey('owner_id', $propertyData);
        $this->assertArrayNotHasKey('agent_id', $propertyData);
        $this->assertArrayNotHasKey('status', $propertyData);
    }
}