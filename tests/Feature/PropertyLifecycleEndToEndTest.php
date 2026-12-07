<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PropertyLifecycleEndToEndTest extends TestCase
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

    public function test_property_lifecycle_from_landlord_creation_to_public_search(): void
    {
        $password = 'SecurePass123!';

        $landlord = User::factory()->create([
            'name' => 'Lifecycle Landlord',
            'email' => 'lifecycle-landlord@example.com',
            'role' => 'landlord',
            'status' => 'active',
            'password_hash' => $password,
        ]);

        $administrator = User::factory()->create([
            'name' => 'Lifecycle Administrator',
            'email' => 'lifecycle-admin@example.com',
            'role' => 'administrator',
            'status' => 'active',
            'password_hash' => $password,
        ]);

        // Step 1: Landlord authenticates through the real login endpoint.
        $this->postJson('/api/auth/login', [
            'email' => $landlord->email,
            'password' => $password,
        ])->assertOk()
            ->assertJsonPath('user.id', $landlord->id);

        $this->assertAuthenticatedAs($landlord, 'web');

        // Step 2: Landlord creates a property through the API.
        $createResponse = $this->postJson('/api/properties', [
            'title' => 'Lifecycle Test Apartment',
            'description' => 'A property created by the lifecycle E2E test.',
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
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.title', 'Lifecycle Test Apartment')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.owner_id', $landlord->id);

        $propertyId = $createResponse->json('data.id');

        $this->assertNotNull($propertyId);

        $this->assertDatabaseHas('properties', [
            'id' => $propertyId,
            'owner_id' => $landlord->id,
            'status' => 'pending',
        ]);

        // Step 3: A pending property must not appear in public search.
        $this->getJson('/api/properties/search')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Step 4: Landlord logs out through the real logout endpoint.
        $this->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertGuest('web');

        // Step 5: Administrator authenticates through the real login endpoint.
        $this->postJson('/api/auth/login', [
            'email' => $administrator->email,
            'password' => $password,
        ])->assertOk()
            ->assertJsonPath('user.id', $administrator->id);

        $this->assertAuthenticatedAs($administrator, 'web');

        // Step 6: Administrator approves the pending property.
        $this->getJson('/api/moderation/properties')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $propertyId,
            ]);

        $this->postJson("/api/moderation/properties/{$propertyId}/approve")
            ->assertOk()
            ->assertJsonPath('data.id', $propertyId)
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('properties', [
            'id' => $propertyId,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $administrator->id,
            'action' => 'property.approved',
            'entity_type' => 'property',
            'entity_id' => $propertyId,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $landlord->id,
            'type' => 'property.approved',
        ]);

        // Step 7: Administrator logs out before the public search check.
        $this->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertGuest('web');

        // Step 8: Public search now returns the approved property.
        $searchResponse = $this->getJson('/api/properties/search');

        $searchResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $propertyId)
            ->assertJsonPath('data.0.title', 'Lifecycle Test Apartment');

        // Internal ownership and moderation fields must not be public.
        $publicProperty = $searchResponse->json('data.0');

        $this->assertIsArray($publicProperty);
        $this->assertArrayNotHasKey('owner_id', $publicProperty);
        $this->assertArrayNotHasKey('agent_id', $publicProperty);
        $this->assertArrayNotHasKey('status', $publicProperty);

        // Two public searches were performed: before and after approval.
        $this->assertDatabaseCount('property_search_logs', 2);

        $this->assertDatabaseHas('property_search_logs', [
            'city_id' => null,
            'property_type_id' => null,
        ]);
    }
    public function test_guest_and_tenant_cannot_access_protected_property_workflows(): void
    {
        // Guests must not access protected endpoints.
        $this->getJson('/api/properties')
            ->assertUnauthorized();

        $this->getJson('/api/moderation/properties')
            ->assertUnauthorized();

        // Public search must remain accessible to guests.
        $this->getJson('/api/properties/search')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $password = 'SecurePass123!';

        $tenant = User::factory()->create([
            'name' => 'Lifecycle Tenant',
            'email' => 'lifecycle-tenant@example.com',
            'role' => 'tenant',
            'status' => 'active',
            'password_hash' => $password,
        ]);

        // Authenticate using the real login API.
        $this->postJson('/api/auth/login', [
            'email' => $tenant->email,
            'password' => $password,
        ])->assertOk()
            ->assertJsonPath('user.id', $tenant->id);

        $this->assertAuthenticatedAs($tenant, 'web');

        // A tenant must not create property listings.
        $this->postJson('/api/properties', [])
            ->assertForbidden();

        // A tenant must not access moderation functions.
        $this->getJson('/api/moderation/properties')
            ->assertForbidden();

        $this->assertDatabaseCount('properties', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }
}