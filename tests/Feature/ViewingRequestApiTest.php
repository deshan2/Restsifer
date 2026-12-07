<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Notification;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use App\Models\ViewingRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewingRequestApiTest extends TestCase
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
        bool $activeType = true,
        ?User $owner = null,
        ?User $agent = null
    ): Property {
        $typeId = $this->typeId;

        if (!$activeType) {
            $typeId = PropertyType::insertGetId([
                'name' => 'Inactive Type',
                'active' => false,
            ]);
        }

        $owner ??= User::factory()->create([
            'role' => 'landlord',
            'status' => 'active',
        ]);

        $property = Property::create([
            'owner_id' => $owner->id,
            'agent_id' => $agent?->id,
            'title' => 'Test Apartment',
            'description' => 'Test property description',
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

    private function createViewingRequest(
        Property $property,
        User $tenant,
        string $status = 'pending'
    ): ViewingRequest {
        return ViewingRequest::create([
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'owner_id' => $property->owner_id,
            'requested_at' => now()->addDays(2),
            'status' => $status,
            'notes' => 'Please contact me before the viewing.',
        ]);
    }

    public function test_guest_cannot_submit_or_list_viewing_requests(): void
    {
        $property = $this->createProperty();

        $this->postJson(
            '/api/properties/' . $property->id . '/viewing-requests',
            ['requested_at' => now()->addDays(2)->toDateTimeString()]
        )->assertUnauthorized();

        $this->getJson('/api/viewing-requests')
            ->assertUnauthorized();
    }

    public function test_active_tenant_can_create_viewing_request(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
            'status' => 'active',
        ]);

        $owner = User::factory()->create([
            'role' => 'landlord',
            'status' => 'active',
        ]);

        $property = $this->createProperty(
            'active',
            true,
            $owner
        );

        $this->actingAs($tenant)
            ->postJson(
                '/api/properties/' . $property->id . '/viewing-requests',
                [
                    'requested_at' => now()->addDays(2)->toDateTimeString(),
                    'notes' => 'I would like to view this property.',
                ]
            )
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.tenant.id', $tenant->id)
            ->assertJsonPath('data.owner.id', $owner->id);

        $this->assertDatabaseHas('viewing_requests', [
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'owner_id' => $owner->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'viewing.received',
        ]);
    }

    public function test_viewing_request_notifies_owner_and_active_assigned_agent(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $owner = User::factory()->create([
            'role' => 'landlord',
        ]);

        $agent = User::factory()->create([
            'role' => 'agent',
            'status' => 'active',
        ]);

        $property = $this->createProperty(
            'active',
            true,
            $owner,
            $agent
        );

        $this->actingAs($tenant)
            ->postJson(
                '/api/properties/' . $property->id . '/viewing-requests',
                ['requested_at' => now()->addDays(2)->toDateTimeString()]
            )
            ->assertCreated();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'viewing.received',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $agent->id,
            'type' => 'viewing.received',
        ]);

        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_tenant_cannot_request_viewing_for_non_public_property(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty('pending');

        $this->actingAs($tenant)
            ->postJson(
                '/api/properties/' . $property->id . '/viewing-requests',
                ['requested_at' => now()->addDays(2)->toDateTimeString()]
            )
            ->assertNotFound();

        $this->assertDatabaseCount('viewing_requests', 0);
    }

    public function test_tenant_cannot_request_viewing_for_property_with_inactive_type(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty('active', false);

        $this->actingAs($tenant)
            ->postJson(
                '/api/properties/' . $property->id . '/viewing-requests',
                ['requested_at' => now()->addDays(2)->toDateTimeString()]
            )
            ->assertNotFound();
    }

    public function test_tenant_cannot_request_viewing_for_own_property(): void
    {
        $owner = User::factory()->create([
            'role' => 'landlord',
        ]);

        $property = $this->createProperty(
            'active',
            true,
            $owner
        );

        $this->actingAs($owner)
            ->postJson(
                '/api/properties/' . $property->id . '/viewing-requests',
                ['requested_at' => now()->addDays(2)->toDateTimeString()]
            )
            ->assertForbidden();

        $this->assertDatabaseCount('viewing_requests', 0);
    }

    public function test_viewing_request_date_must_be_in_the_future(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();

        $this->actingAs($tenant)
            ->postJson(
                '/api/properties/' . $property->id . '/viewing-requests',
                ['requested_at' => now()->subDay()->toDateTimeString()]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('requested_at');

        $this->assertDatabaseCount('viewing_requests', 0);
    }

    public function test_viewing_request_notes_are_validated(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();

        $this->actingAs($tenant)
            ->postJson(
                '/api/properties/' . $property->id . '/viewing-requests',
                [
                    'requested_at' => now()->addDays(2)->toDateTimeString(),
                    'notes' => str_repeat('a', 2001),
                ]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('notes');
    }

    public function test_only_active_tenants_can_submit_viewing_requests(): void
    {
        $property = $this->createProperty();

        $landlord = User::factory()->create([
            'role' => 'landlord',
        ]);

        $inactiveTenant = User::factory()->create([
            'role' => 'tenant',
            'status' => 'suspended',
        ]);

        $payload = [
            'requested_at' => now()->addDays(2)->toDateTimeString(),
        ];

        $this->actingAs($landlord)
            ->postJson(
                '/api/properties/' . $property->id . '/viewing-requests',
                $payload
            )
            ->assertForbidden();

        $this->actingAs($inactiveTenant)
            ->postJson(
                '/api/properties/' . $property->id . '/viewing-requests',
                $payload
            )
            ->assertForbidden();
    }

    public function test_tenant_can_list_only_own_viewing_requests(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $otherTenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();
        $otherProperty = $this->createProperty();

        $ownRequest = $this->createViewingRequest($property, $tenant);
        $this->createViewingRequest($otherProperty, $otherTenant);

        $this->actingAs($tenant)
            ->getJson('/api/viewing-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownRequest->id);
    }

    public function test_landlord_can_list_only_own_property_viewing_requests(): void
    {
        $landlord = User::factory()->create([
            'role' => 'landlord',
        ]);

        $otherLandlord = User::factory()->create([
            'role' => 'landlord',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $ownProperty = $this->createProperty(
            'active',
            true,
            $landlord
        );

        $otherProperty = $this->createProperty(
            'active',
            true,
            $otherLandlord
        );

        $ownRequest = $this->createViewingRequest($ownProperty, $tenant);
        $this->createViewingRequest($otherProperty, $tenant);

        $this->actingAs($landlord)
            ->getJson('/api/viewing-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownRequest->id);
    }

    public function test_assigned_agent_can_list_assigned_property_viewing_requests(): void
    {
        $agent = User::factory()->create([
            'role' => 'agent',
        ]);

        $otherAgent = User::factory()->create([
            'role' => 'agent',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $assignedProperty = $this->createProperty(
            'active',
            true,
            null,
            $agent
        );

        $otherProperty = $this->createProperty(
            'active',
            true,
            null,
            $otherAgent
        );

        $assignedRequest = $this->createViewingRequest(
            $assignedProperty,
            $tenant
        );

        $this->createViewingRequest($otherProperty, $tenant);

        $this->actingAs($agent)
            ->getJson('/api/viewing-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $assignedRequest->id);
    }

    public function test_tenant_can_view_own_viewing_request(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();
        $viewingRequest = $this->createViewingRequest($property, $tenant);

        $this->actingAs($tenant)
            ->getJson('/api/viewing-requests/' . $viewingRequest->id)
            ->assertOk()
            ->assertJsonPath('data.id', $viewingRequest->id);
    }

    public function test_another_tenant_cannot_view_or_cancel_request(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $otherTenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();
        $viewingRequest = $this->createViewingRequest($property, $tenant);

        $this->actingAs($otherTenant)
            ->getJson('/api/viewing-requests/' . $viewingRequest->id)
            ->assertNotFound();

        $this->actingAs($otherTenant)
            ->patchJson('/api/viewing-requests/' . $viewingRequest->id . '/cancel')
            ->assertNotFound();

        $this->assertDatabaseHas('viewing_requests', [
            'id' => $viewingRequest->id,
            'status' => 'pending',
        ]);
    }

    public function test_owner_can_confirm_request_and_notify_tenant(): void
    {
        $owner = User::factory()->create([
            'role' => 'landlord',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty(
            'active',
            true,
            $owner
        );

        $viewingRequest = $this->createViewingRequest($property, $tenant);

        $this->actingAs($owner)
            ->patchJson(
                '/api/viewing-requests/' . $viewingRequest->id . '/status',
                ['status' => 'confirmed']
            )
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertDatabaseHas('viewing_requests', [
            'id' => $viewingRequest->id,
            'status' => 'confirmed',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $tenant->id,
            'type' => 'viewing.confirmed',
        ]);
    }

    public function test_owner_can_mark_confirmed_request_as_completed(): void
    {
        $owner = User::factory()->create([
            'role' => 'landlord',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty(
            'active',
            true,
            $owner
        );

        $viewingRequest = $this->createViewingRequest(
            $property,
            $tenant,
            'confirmed'
        );

        $this->actingAs($owner)
            ->patchJson(
                '/api/viewing-requests/' . $viewingRequest->id . '/status',
                ['status' => 'completed']
            )
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->assertDatabaseHas('viewing_requests', [
            'id' => $viewingRequest->id,
            'status' => 'completed',
        ]);
    }

    public function test_owner_cannot_mark_pending_request_as_completed(): void
    {
        $owner = User::factory()->create([
            'role' => 'landlord',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty(
            'active',
            true,
            $owner
        );

        $viewingRequest = $this->createViewingRequest(
            $property,
            $tenant,
            'pending'
        );

        $this->actingAs($owner)
            ->patchJson(
                '/api/viewing-requests/' . $viewingRequest->id . '/status',
                ['status' => 'completed']
            )
            ->assertStatus(409);

        $this->assertDatabaseHas('viewing_requests', [
            'id' => $viewingRequest->id,
            'status' => 'pending',
        ]);
    }
    public function test_assigned_agent_can_decline_request(): void
    {
        $owner = User::factory()->create([
            'role' => 'landlord',
        ]);

        $agent = User::factory()->create([
            'role' => 'agent',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty(
            'active',
            true,
            $owner,
            $agent
        );

        $viewingRequest = $this->createViewingRequest($property, $tenant);

        $this->actingAs($agent)
            ->patchJson(
                '/api/viewing-requests/' . $viewingRequest->id . '/status',
                ['status' => 'declined']
            )
            ->assertOk()
            ->assertJsonPath('data.status', 'declined');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $tenant->id,
            'type' => 'viewing.declined',
        ]);
    }

    public function test_unassigned_agent_cannot_change_request_status(): void
    {
        $agent = User::factory()->create([
            'role' => 'agent',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();
        $viewingRequest = $this->createViewingRequest($property, $tenant);

        $this->actingAs($agent)
            ->patchJson(
                '/api/viewing-requests/' . $viewingRequest->id . '/status',
                ['status' => 'confirmed']
            )
            ->assertNotFound();

        $this->assertDatabaseHas('viewing_requests', [
            'id' => $viewingRequest->id,
            'status' => 'pending',
        ]);
    }

    public function test_tenant_can_cancel_own_pending_request(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();
        $viewingRequest = $this->createViewingRequest($property, $tenant);

        $this->actingAs($tenant)
            ->patchJson(
                '/api/viewing-requests/' . $viewingRequest->id . '/cancel'
            )
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('viewing_requests', [
            'id' => $viewingRequest->id,
            'status' => 'cancelled',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $property->owner_id,
            'type' => 'viewing.cancelled',
        ]);
    }

    public function test_confirmed_request_cannot_be_cancelled(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();
        $viewingRequest = $this->createViewingRequest(
            $property,
            $tenant,
            'confirmed'
        );

        $this->actingAs($tenant)
            ->patchJson(
                '/api/viewing-requests/' . $viewingRequest->id . '/cancel'
            )
            ->assertStatus(409);

        $this->assertDatabaseHas('viewing_requests', [
            'id' => $viewingRequest->id,
            'status' => 'confirmed',
        ]);
    }

    public function test_non_pending_request_cannot_be_processed_again(): void
    {
        $owner = User::factory()->create([
            'role' => 'landlord',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty(
            'active',
            true,
            $owner
        );

        $viewingRequest = $this->createViewingRequest(
            $property,
            $tenant,
            'declined'
        );

        $this->actingAs($owner)
            ->patchJson(
                '/api/viewing-requests/' . $viewingRequest->id . '/status',
                ['status' => 'confirmed']
            )
            ->assertStatus(409);
    }

    public function test_status_update_rejects_invalid_status(): void
    {
        $owner = User::factory()->create([
            'role' => 'landlord',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty(
            'active',
            true,
            $owner
        );

        $viewingRequest = $this->createViewingRequest($property, $tenant);

        $this->actingAs($owner)
            ->patchJson(
                '/api/viewing-requests/' . $viewingRequest->id . '/status',
                ['status' => 'cancelled']
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_inactive_user_cannot_list_viewing_requests(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
            'status' => 'suspended',
        ]);

        $this->actingAs($tenant)
            ->getJson('/api/viewing-requests')
            ->assertForbidden();
    }

    public function test_viewing_request_submission_route_has_throttle_middleware(): void
    {
        $route = app('router')->getRoutes()->match(
            \Illuminate\Http\Request::create(
                '/api/properties/1/viewing-requests',
                'POST'
            )
        );

        $this->assertContains(
            'throttle:5,1',
            $route->gatherMiddleware()
        );
    }
}