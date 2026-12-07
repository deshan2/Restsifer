<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PropertyPolicyTest extends TestCase
{
    use RefreshDatabase;

    private int $propertyTypeId;
    private int $cityId;
    private int $areaId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->propertyTypeId = PropertyType::insertGetId([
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
        User $owner,
        ?User $agent = null
    ): Property {
        return Property::create([
            'owner_id' => $owner->id,
            'agent_id' => $agent?->id,
            'title' => 'Policy Test Property',
            'description' => 'Property policy authorization test',
            'property_type_id' => $this->propertyTypeId,
            'rent' => 75000,
            'deposit' => 150000,
            'currency' => 'LKR',
            'rent_period' => 'monthly',
            'city_id' => $this->cityId,
            'area_id' => $this->areaId,
        ]);
    }

    public function test_only_active_landlords_can_create_properties(): void
    {
        $landlord = User::factory()->create([
            'role' => 'landlord',
            'status' => 'active',
        ]);

        $agent = User::factory()->create([
            'role' => 'agent',
            'status' => 'active',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
            'status' => 'active',
        ]);

        $inactiveLandlord = User::factory()->create([
            'role' => 'landlord',
            'status' => 'suspended',
        ]);

        $this->assertTrue(Gate::forUser($landlord)->allows('create', Property::class));
        $this->assertFalse(Gate::forUser($agent)->allows('create', Property::class));
        $this->assertFalse(Gate::forUser($tenant)->allows('create', Property::class));
        $this->assertFalse(Gate::forUser($inactiveLandlord)->allows('create', Property::class));
    }

    public function test_landlord_can_view_and_update_only_owned_property(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $otherLandlord = User::factory()->create(['role' => 'landlord']);

        $property = $this->createProperty($landlord);
        $otherProperty = $this->createProperty($otherLandlord);

        $this->assertTrue(Gate::forUser($landlord)->allows('view', $property));
        $this->assertTrue(Gate::forUser($landlord)->allows('update', $property));

        $this->assertFalse(Gate::forUser($landlord)->allows('view', $otherProperty));
        $this->assertFalse(Gate::forUser($landlord)->allows('update', $otherProperty));
    }

    public function test_only_assigned_agent_can_view_and_update_property(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $assignedAgent = User::factory()->create(['role' => 'agent']);
        $otherAgent = User::factory()->create(['role' => 'agent']);

        $property = $this->createProperty($landlord, $assignedAgent);

        $this->assertTrue(Gate::forUser($assignedAgent)->allows('view', $property));
        $this->assertTrue(Gate::forUser($assignedAgent)->allows('update', $property));

        $this->assertFalse(Gate::forUser($otherAgent)->allows('view', $property));
        $this->assertFalse(Gate::forUser($otherAgent)->allows('update', $property));
    }

    public function test_unassigned_agent_cannot_manage_property_without_assignment(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $agent = User::factory()->create(['role' => 'agent']);

        $property = $this->createProperty($landlord);

        $this->assertNull($property->agent_id);
        $this->assertFalse(Gate::forUser($agent)->allows('view', $property));
        $this->assertFalse(Gate::forUser($agent)->allows('update', $property));
    }

    public function test_only_landlord_owner_can_delete_property(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $agent = User::factory()->create(['role' => 'agent']);

        $property = $this->createProperty($landlord, $agent);

        $this->assertTrue(Gate::forUser($landlord)->allows('delete', $property));
        $this->assertFalse(Gate::forUser($agent)->allows('delete', $property));
    }

    public function test_only_owner_can_assign_an_active_agent(): void
    {
        $landlord = User::factory()->create(['role' => 'landlord']);
        $otherLandlord = User::factory()->create(['role' => 'landlord']);

        $agent = User::factory()->create([
            'role' => 'agent',
            'status' => 'active',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
            'status' => 'active',
        ]);

        $inactiveAgent = User::factory()->create([
            'role' => 'agent',
            'status' => 'suspended',
        ]);

        $property = $this->createProperty($landlord);

        $this->assertTrue(
            Gate::forUser($landlord)->allows('assignAgent', [$property, $agent])
        );

        $this->assertFalse(
            Gate::forUser($otherLandlord)->allows('assignAgent', [$property, $agent])
        );

        $this->assertFalse(
            Gate::forUser($agent)->allows('assignAgent', [$property, $agent])
        );

        $this->assertFalse(
            Gate::forUser($landlord)->allows('assignAgent', [$property, $tenant])
        );

        $this->assertFalse(
            Gate::forUser($landlord)->allows('assignAgent', [$property, $inactiveAgent])
        );
    }

    public function test_suspended_owner_and_agent_cannot_manage_properties(): void
    {
        $owner = User::factory()->create([
            'role' => 'landlord',
            'status' => 'active',
        ]);

        $agent = User::factory()->create([
            'role' => 'agent',
            'status' => 'active',
        ]);

        $property = $this->createProperty($owner, $agent);

        $owner->update(['status' => 'suspended']);
        $agent->update(['status' => 'suspended']);

        $this->assertFalse(Gate::forUser($owner)->allows('view', $property));
        $this->assertFalse(Gate::forUser($owner)->allows('update', $property));

        $this->assertFalse(Gate::forUser($agent)->allows('view', $property));
        $this->assertFalse(Gate::forUser($agent)->allows('update', $property));
    }
}