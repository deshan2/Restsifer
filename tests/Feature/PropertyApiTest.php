<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Area;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyApiTest extends TestCase
{
    use RefreshDatabase;

    private int $typeId;
    private int $cityId;
    private int $areaId;

    protected function setUp(): void
    {
        parent::setUp();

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
    }

    private function propertyPayload(): array
    {
        return [
            'title' => 'Test Apartment',
            'description' => 'A test property.',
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
        ];
    }

    private function createProperty(User $owner, array $attributes = []): Property
    {
        return Property::create(array_merge([
            'owner_id' => $owner->id,
            'title' => 'Existing Property',
            'property_type_id' => $this->typeId,
            'rent' => 50000,
            'city_id' => $this->cityId,
            'area_id' => $this->areaId,
        ], $attributes));
    }

    public function test_active_landlord_can_create_a_pending_property(): void
    {
        $landlord = User::factory()->create([
            'role' => 'landlord',
            'status' => 'active',
        ]);

        $response = $this->actingAs($landlord)
            ->postJson('/api/properties', $this->propertyPayload());

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Test Apartment')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.rules', 'No smoking.');

        $this->assertDatabaseHas('properties', [
            'owner_id' => $landlord->id,
            'title' => 'Test Apartment',
            'status' => 'pending',
        ]);
    }

    public function test_tenant_cannot_create_a_property(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $this->actingAs($tenant)
            ->postJson('/api/properties', $this->propertyPayload())
            ->assertForbidden();
    }

    public function test_landlord_can_only_list_owned_properties(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $otherLandlord = User::factory()->create(['role' => 'landlord']);

        $owned = $this->createProperty($landlord);
        $this->createProperty($otherLandlord);

        $response = $this->actingAs($landlord)
            ->getJson('/api/properties');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $owned->id);
    }

    public function test_assigned_agent_can_view_property_but_unassigned_agent_cannot(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $assignedAgent = User::factory()->create(['role' => 'agent']);
        $otherAgent = User::factory()->create(['role' => 'agent']);

        $property = $this->createProperty($landlord, [
            'agent_id' => $assignedAgent->id,
        ]);

        $this->actingAs($assignedAgent)
            ->getJson('/api/properties/' . $property->id)
            ->assertOk();

        $this->actingAs($otherAgent)
            ->getJson('/api/properties/' . $property->id)
            ->assertForbidden();
    }

    public function test_client_cannot_override_owner_agent_or_status(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $otherLandlord = User::factory()->create(['role' => 'landlord']);
        $agent = User::factory()->create(['role' => 'agent']);

        $payload = array_merge($this->propertyPayload(), [
            'owner_id' => $otherLandlord->id,
            'agent_id' => $agent->id,
            'status' => 'active',
        ]);

        $this->actingAs($landlord)
            ->postJson('/api/properties', $payload)
            ->assertCreated()
            ->assertJsonPath('data.owner_id', $landlord->id)
            ->assertJsonPath('data.agent_id', null)
            ->assertJsonPath('data.status', 'pending');
    }

    public function test_property_update_returns_listing_to_pending(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);

        $property = $this->createProperty($landlord);
        $property->forceFill(['status' => 'active'])->save();

        $this->actingAs($landlord)
            ->putJson('/api/properties/' . $property->id, [
                'title' => 'Updated Apartment',
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Apartment')
            ->assertJsonPath('data.status', 'pending');
    }

    public function test_landlord_can_archive_owned_property(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($landlord);

        $this->actingAs($landlord)
            ->deleteJson('/api/properties/' . $property->id)
            ->assertOk();

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'status' => 'archived',
        ]);
    }

    public function test_other_landlord_cannot_update_or_archive_property(): void
    {
        $owner = User::factory()->create(['role' => 'landlord']);
        $otherLandlord = User::factory()->create(['role' => 'landlord']);

        $property = $this->createProperty($owner);

        $this->actingAs($otherLandlord)
            ->putJson('/api/properties/' . $property->id, [
                'title' => 'Unauthorized change',
            ])
            ->assertForbidden();

        $this->actingAs($otherLandlord)
            ->deleteJson('/api/properties/' . $property->id)
            ->assertForbidden();

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'title' => 'Existing Property',
        ]);
    }

    public function test_invalid_area_city_combination_is_rejected(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);

        $anotherCityId = City::insertGetId([
            'city_name' => 'Kandy',
        ]);

        $payload = $this->propertyPayload();
        $payload['city_id'] = $anotherCityId;

        $this->actingAs($landlord)
            ->postJson('/api/properties', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['area_id']);
    }
}