<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyAgentAssignmentApiTest extends TestCase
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

    private function createProperty(User $owner): Property
    {
        return Property::create([
            'owner_id' => $owner->id,
            'title' => 'Assignment Test Property',
            'property_type_id' => $this->typeId,
            'rent' => 65000,
            'city_id' => $this->cityId,
            'area_id' => $this->areaId,
        ]);
    }

    public function test_landlord_can_assign_active_agent_to_owned_property(): void
    {
        $landlord = User::factory()->create([
            'role' => 'landlord',
            'status' => 'active',
        ]);

        $agent = User::factory()->create([
            'role' => 'agent',
            'status' => 'active',
        ]);

        $property = $this->createProperty($landlord);

        $this->actingAs($landlord)
            ->putJson('/api/properties/' . $property->id . '/agent', [
                'agent_id' => $agent->id,
                'status' => 'active',
            ])
            ->assertOk()
            ->assertJsonPath('data.agent_id', $agent->id)
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'agent_id' => $agent->id,
            'status' => 'pending',
        ]);

        $this->actingAs($agent)
            ->getJson('/api/properties/' . $property->id)
            ->assertOk();
    }

    public function test_landlord_can_reassign_and_remove_agent(): void
    {
        $landlord = User::factory()->create([
            'role' => 'landlord',
        ]);

        $firstAgent = User::factory()->create([
            'role' => 'agent',
        ]);

        $secondAgent = User::factory()->create([
            'role' => 'agent',
        ]);

        $property = $this->createProperty($landlord);

        $this->actingAs($landlord)
            ->putJson('/api/properties/' . $property->id . '/agent', [
                'agent_id' => $firstAgent->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.agent_id', $firstAgent->id);

        $this->putJson('/api/properties/' . $property->id . '/agent', [
            'agent_id' => $secondAgent->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.agent_id', $secondAgent->id);

        $this->deleteJson('/api/properties/' . $property->id . '/agent')
            ->assertOk()
            ->assertJsonPath('data.agent_id', null);

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'agent_id' => null,
        ]);

        $this->actingAs($firstAgent)
            ->getJson('/api/properties/' . $property->id)
            ->assertForbidden();

        $this->actingAs($secondAgent)
            ->getJson('/api/properties/' . $property->id)
            ->assertForbidden();
    }

    public function test_tenant_cannot_assign_agent(): void
    {
        $landlord = User::factory()->create([
            'role' => 'landlord',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $agent = User::factory()->create([
            'role' => 'agent',
        ]);

        $property = $this->createProperty($landlord);

        $this->actingAs($tenant)
            ->putJson('/api/properties/' . $property->id . '/agent', [
                'agent_id' => $agent->id,
            ])
            ->assertForbidden();
    }

    public function test_agent_cannot_assign_themselves(): void
    {
        $landlord = User::factory()->create([
            'role' => 'landlord',
        ]);

        $agent = User::factory()->create([
            'role' => 'agent',
        ]);

        $property = $this->createProperty($landlord);

        $this->actingAs($agent)
            ->putJson('/api/properties/' . $property->id . '/agent', [
                'agent_id' => $agent->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'agent_id' => null,
        ]);
    }

    public function test_another_landlord_cannot_assign_agent_to_property(): void
    {
        $owner = User::factory()->create([
            'role' => 'landlord',
        ]);

        $otherLandlord = User::factory()->create([
            'role' => 'landlord',
        ]);

        $agent = User::factory()->create([
            'role' => 'agent',
        ]);

        $property = $this->createProperty($owner);

        $this->actingAs($otherLandlord)
            ->putJson('/api/properties/' . $property->id . '/agent', [
                'agent_id' => $agent->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'agent_id' => null,
        ]);
    }

    public function test_inactive_or_non_agent_user_cannot_be_assigned(): void
    {
        $landlord = User::factory()->create([
            'role' => 'landlord',
        ]);

        $inactiveAgent = User::factory()->create([
            'role' => 'agent',
            'status' => 'inactive',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
            'status' => 'active',
        ]);

        $property = $this->createProperty($landlord);

        $this->actingAs($landlord)
            ->putJson('/api/properties/' . $property->id . '/agent', [
                'agent_id' => $inactiveAgent->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['agent_id']);

        $this->putJson('/api/properties/' . $property->id . '/agent', [
            'agent_id' => $tenant->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['agent_id']);

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'agent_id' => null,
        ]);
    }

    public function test_unauthorized_user_gets_forbidden_before_agent_id_validation(): void
    {
        $landlord = User::factory()->create([
            'role' => 'landlord',
            'status' => 'active',
        ]);

        $tenant = User::factory()->create([
            'role' => 'tenant',
            'status' => 'active',
        ]);

        $property = $this->createProperty($landlord);

        $this->actingAs($tenant)
            ->putJson('/api/properties/' . $property->id . '/agent', [
                'agent_id' => 999999,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'agent_id' => null,
        ]);
    }}