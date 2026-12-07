<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Enquiry;
use App\Models\Notification;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnquiryApiTest extends TestCase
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

    private function createEnquiry(
        Property $property,
        User $tenant,
        string $status = 'pending'
    ): Enquiry {
        return Enquiry::create([
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'owner_id' => $property->owner_id,
            'message' => 'I am interested in this property.',
            'status' => $status,
        ]);
    }

    public function test_guest_cannot_submit_or_list_enquiries(): void
    {
        $property = $this->createProperty();

        $this->postJson(
            '/api/properties/' . $property->id . '/enquiries',
            ['message' => 'I am interested in this property.']
        )->assertUnauthorized();

        $this->getJson('/api/enquiries')
            ->assertUnauthorized();
    }

    public function test_active_tenant_can_submit_enquiry_and_notify_owner(): void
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
                '/api/properties/' . $property->id . '/enquiries',
                ['message' => 'I am interested in viewing this property.']
            )
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.tenant.id', $tenant->id)
            ->assertJsonPath('data.owner.id', $owner->id);

        $this->assertDatabaseHas('enquiries', [
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'owner_id' => $owner->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'enquiry.received',
        ]);

        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_enquiry_notifies_both_owner_and_assigned_agent(): void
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
                '/api/properties/' . $property->id . '/enquiries',
                ['message' => 'I would like to arrange a viewing.']
            )
            ->assertCreated();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'enquiry.received',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $agent->id,
            'type' => 'enquiry.received',
        ]);

        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_tenant_cannot_enquire_about_non_public_property(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty('pending');

        $this->actingAs($tenant)
            ->postJson(
                '/api/properties/' . $property->id . '/enquiries',
                ['message' => 'I am interested in this property.']
            )
            ->assertNotFound();

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_tenant_cannot_enquire_about_property_with_inactive_type(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty('active', false);

        $this->actingAs($tenant)
            ->postJson(
                '/api/properties/' . $property->id . '/enquiries',
                ['message' => 'I am interested in this property.']
            )
            ->assertNotFound();
    }

    public function test_tenant_cannot_enquire_about_own_property(): void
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
                '/api/properties/' . $property->id . '/enquiries',
                ['message' => 'I am interested in this property.']
            )
            ->assertForbidden();

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_only_active_tenants_can_submit_enquiries(): void
    {
        $landlord = User::factory()->create([
            'role' => 'landlord',
        ]);

        $inactiveTenant = User::factory()->create([
            'role' => 'tenant',
            'status' => 'suspended',
        ]);

        $property = $this->createProperty();

        $this->actingAs($landlord)
            ->postJson(
                '/api/properties/' . $property->id . '/enquiries',
                ['message' => 'I am interested in this property.']
            )
            ->assertForbidden();

        $this->actingAs($inactiveTenant)
            ->postJson(
                '/api/properties/' . $property->id . '/enquiries',
                ['message' => 'I am interested in this property.']
            )
            ->assertForbidden();
    }

    public function test_enquiry_message_is_validated(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();

        $this->actingAs($tenant)
            ->postJson(
                '/api/properties/' . $property->id . '/enquiries',
                ['message' => 'Short']
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_tenant_can_list_only_own_enquiries(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $otherTenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();
        $otherProperty = $this->createProperty();

        $ownEnquiry = $this->createEnquiry($property, $tenant);
        $this->createEnquiry($otherProperty, $otherTenant);

        $response = $this->actingAs($tenant)
            ->getJson('/api/enquiries')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownEnquiry->id);

        $item = $response->json('data.0');

        $this->assertArrayNotHasKey('email', $item['tenant']);
        $this->assertArrayNotHasKey('phone', $item['tenant']);
        $this->assertArrayNotHasKey('owner_id', $item);
    }

    public function test_landlord_can_list_only_own_property_enquiries(): void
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

        $ownEnquiry = $this->createEnquiry($ownProperty, $tenant);
        $this->createEnquiry($otherProperty, $tenant);

        $this->actingAs($landlord)
            ->getJson('/api/enquiries')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownEnquiry->id);
    }

    public function test_assigned_agent_can_list_enquiries_for_assigned_properties(): void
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

        $assignedEnquiry = $this->createEnquiry(
            $assignedProperty,
            $tenant
        );

        $this->createEnquiry($otherProperty, $tenant);

        $this->actingAs($agent)
            ->getJson('/api/enquiries')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $assignedEnquiry->id);
    }

    public function test_unassigned_agent_cannot_view_another_agents_enquiry(): void
    {
        $agent = User::factory()->create([
            'role' => 'agent',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant);

        $this->actingAs($agent)
            ->getJson('/api/enquiries/' . $enquiry->id)
            ->assertNotFound();
    }

    public function test_tenant_can_view_and_close_own_enquiry(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant);

        $this->actingAs($tenant)
            ->getJson('/api/enquiries/' . $enquiry->id)
            ->assertOk()
            ->assertJsonPath('data.id', $enquiry->id);

        $this->actingAs($tenant)
            ->patchJson('/api/enquiries/' . $enquiry->id . '/close')
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');

        $this->assertDatabaseHas('enquiries', [
            'id' => $enquiry->id,
            'status' => 'closed',
        ]);
    }

    public function test_another_tenant_cannot_view_or_close_enquiry(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $otherTenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant);

        $this->actingAs($otherTenant)
            ->getJson('/api/enquiries/' . $enquiry->id)
            ->assertNotFound();

        $this->actingAs($otherTenant)
            ->patchJson('/api/enquiries/' . $enquiry->id . '/close')
            ->assertNotFound();

        $this->assertDatabaseHas('enquiries', [
            'id' => $enquiry->id,
            'status' => 'pending',
        ]);
    }

    public function test_inactive_user_cannot_list_enquiries(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
            'status' => 'suspended',
        ]);

        $this->actingAs($tenant)
            ->getJson('/api/enquiries')
            ->assertForbidden();
    }

    public function test_enquiry_submission_route_has_throttle_middleware(): void
    {
        $route = app('router')->getRoutes()->match(
            \Illuminate\Http\Request::create(
                '/api/properties/1/enquiries',
                'POST'
            )
        );

        $this->assertContains(
            'throttle:10,1',
            $route->gatherMiddleware()
        );
    }
}