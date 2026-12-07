<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SavedPropertyApiTest extends TestCase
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

    private function createProperty(
        string $status = 'active',
        bool $activeType = true
    ): Property {
        $typeId = $this->typeId;

        if (!$activeType) {
            $typeId = PropertyType::insertGetId([
                'name' => 'Inactive Type',
                'active' => false,
            ]);
        }

        $property = Property::create([
            'owner_id' => User::factory()->create([
                'role' => 'landlord',
            ])->id,
            'title' => 'Test Apartment',
            'description' => 'Test description',
            'property_type_id' => $typeId,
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
        ]);

        $property->forceFill([
            'status' => $status,
        ])->save();

        return $property;
    }

    public function test_guest_cannot_access_saved_properties(): void
    {
        $this->getJson('/api/saved-properties')
            ->assertUnauthorized();
    }

    public function test_active_tenant_can_save_public_property(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
            'status' => 'active',
        ]);

        $property = $this->createProperty();

        $this->actingAs($tenant)
            ->postJson('/api/saved-properties/' . $property->id)
            ->assertCreated()
            ->assertJsonPath('data.property_id', $property->id);

        $this->assertDatabaseHas('saved_properties', [
            'user_id' => $tenant->id,
            'property_id' => $property->id,
        ]);
    }

    public function test_duplicate_save_does_not_create_another_record(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();

        $this->actingAs($tenant)
            ->postJson('/api/saved-properties/' . $property->id)
            ->assertCreated();

        $this->actingAs($tenant)
            ->postJson('/api/saved-properties/' . $property->id)
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Property is already saved.'
            );

        $this->assertDatabaseCount('saved_properties', 1);
    }

    public function test_tenant_cannot_save_non_public_property(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty('pending');

        $this->actingAs($tenant)
            ->postJson('/api/saved-properties/' . $property->id)
            ->assertNotFound();

        $this->assertDatabaseCount('saved_properties', 0);
    }

    public function test_tenant_cannot_save_property_with_inactive_type(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty('active', false);

        $this->actingAs($tenant)
            ->postJson('/api/saved-properties/' . $property->id)
            ->assertNotFound();
    }

    public function test_non_tenant_cannot_manage_saved_properties(): void
    {
        $landlord = User::factory()->create([
            'role' => 'landlord',
        ]);

        $property = $this->createProperty();

        $this->actingAs($landlord)
            ->getJson('/api/saved-properties')
            ->assertForbidden();

        $this->actingAs($landlord)
            ->postJson('/api/saved-properties/' . $property->id)
            ->assertForbidden();
    }

    public function test_inactive_tenant_cannot_manage_saved_properties(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
            'status' => 'suspended',
        ]);

        $this->actingAs($tenant)
            ->getJson('/api/saved-properties')
            ->assertForbidden();
    }

    public function test_tenant_can_list_only_own_public_saved_properties(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $otherTenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $visibleProperty = $this->createProperty();
        $pendingProperty = $this->createProperty('pending');
        $otherProperty = $this->createProperty();

        $this->actingAs($tenant)
            ->postJson('/api/saved-properties/' . $visibleProperty->id)
            ->assertCreated();

        // Simulate a property becoming unavailable after it was saved.
        $this->actingAs($tenant)
            ->postJson('/api/saved-properties/' . $pendingProperty->id)
            ->assertNotFound();

        $this->actingAs($otherTenant)
            ->postJson('/api/saved-properties/' . $otherProperty->id)
            ->assertCreated();

        $response = $this->actingAs($tenant)
            ->getJson('/api/saved-properties');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath(
                'data.0.property.id',
                $visibleProperty->id
            );

        $item = $response->json('data.0');

        $this->assertArrayNotHasKey('user_id', $item);
        $this->assertArrayNotHasKey(
            'owner_id',
            $item['property']
        );
        $this->assertArrayNotHasKey(
            'agent_id',
            $item['property']
        );
    }

    public function test_saved_property_disappears_from_list_when_unpublished(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();

        $this->actingAs($tenant)
            ->postJson('/api/saved-properties/' . $property->id)
            ->assertCreated();

        $property->forceFill([
            'status' => 'paused',
        ])->save();

        $this->actingAs($tenant)
            ->getJson('/api/saved-properties')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_tenant_can_remove_own_saved_property(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();

        $this->actingAs($tenant)
            ->postJson('/api/saved-properties/' . $property->id)
            ->assertCreated();

        $this->actingAs($tenant)
            ->deleteJson('/api/saved-properties/' . $property->id)
            ->assertOk();

        $this->assertDatabaseMissing('saved_properties', [
            'user_id' => $tenant->id,
            'property_id' => $property->id,
        ]);
    }

    public function test_tenant_cannot_remove_another_users_saved_property(): void
    {
        $owner = User::factory()->create([
            'role' => 'tenant',
        ]);

        $otherTenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();

        $this->actingAs($owner)
            ->postJson('/api/saved-properties/' . $property->id)
            ->assertCreated();

        $this->actingAs($otherTenant)
            ->deleteJson('/api/saved-properties/' . $property->id)
            ->assertNotFound();

        $this->assertDatabaseHas('saved_properties', [
            'user_id' => $owner->id,
            'property_id' => $property->id,
        ]);
    }

    public function test_removing_unsaved_property_returns_not_found(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();

        $this->actingAs($tenant)
            ->deleteJson('/api/saved-properties/' . $property->id)
            ->assertNotFound();
    }
}