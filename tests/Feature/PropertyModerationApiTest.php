<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\City;
use App\Models\Notification;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyModerationApiTest extends TestCase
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
        User $owner,
        string $status = 'pending'
    ): Property {
        $property = Property::create([
            'owner_id' => $owner->id,
            'title' => 'Moderation Test Property',
            'property_type_id' => $this->typeId,
            'rent' => 50000,
            'city_id' => $this->cityId,
            'area_id' => $this->areaId,
        ]);

        $property->forceFill([
            'status' => $status,
        ])->save();

        return $property->refresh();
    }

    private function createModerator(string $role = 'administrator'): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => 'active',
        ]);
    }

    public function test_moderator_can_list_only_pending_properties(): void
    {
        $moderator = $this->createModerator();
        $owner = User::factory()->create(['role' => 'landlord']);

        $pending = $this->createProperty($owner, 'pending');
        $this->createProperty($owner, 'active');
        $this->createProperty($owner, 'rejected');

        $this->actingAs($moderator)
            ->getJson('/api/moderation/properties')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id);
    }

    public function test_support_moderator_can_access_moderation_queue(): void
    {
        $moderator = $this->createModerator('support_moderator');

        $this->actingAs($moderator)
            ->getJson('/api/moderation/properties')
            ->assertOk();
    }

    public function test_tenant_cannot_access_moderation_queue(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
        ]);

        $this->actingAs($tenant)
            ->getJson('/api/moderation/properties')
            ->assertForbidden();
    }

    public function test_inactive_moderator_cannot_access_moderation_queue(): void
    {
        $moderator = User::factory()->create([
            'role' => 'administrator',
            'status' => 'suspended',
        ]);

        $this->actingAs($moderator)
            ->getJson('/api/moderation/properties')
            ->assertForbidden();
    }

    public function test_moderator_can_approve_pending_property(): void
    {
        $moderator = $this->createModerator();
        $owner = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($owner);

        $this->actingAs($moderator)
            ->postJson('/api/moderation/properties/' . $property->id . '/approve')
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'property.approved',
            'entity_type' => 'property',
            'entity_id' => $property->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'property.approved',
        ]);
    }

    public function test_moderator_can_reject_property_with_reason(): void
    {
        $moderator = $this->createModerator();
        $owner = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($owner);

        $reason = 'Property photos do not meet listing requirements.';

        $this->actingAs($moderator)
            ->postJson(
                '/api/moderation/properties/' . $property->id . '/reject',
                ['reason' => $reason]
            )
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'property.rejected',
            'entity_id' => $property->id,
            'description' => $reason,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'property.rejected',
        ]);

        $notification = Notification::query()
            ->where('user_id', $owner->id)
            ->where('type', 'property.rejected')
            ->firstOrFail();

        $this->assertStringContainsString($reason, $notification->body);
    }

    public function test_moderator_can_request_changes_without_activating_property(): void
    {
        $moderator = $this->createModerator();
        $owner = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($owner);

        $reason = 'Please provide a clearer property description.';

        $this->actingAs($moderator)
            ->postJson(
                '/api/moderation/properties/' . $property->id . '/request-changes',
                ['reason' => $reason]
            )
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'property.changes_requested',
            'entity_id' => $property->id,
            'description' => $reason,
        ]);

        $notification = Notification::query()
            ->where('user_id', $owner->id)
            ->where('type', 'property.changes_requested')
            ->firstOrFail();

        $this->assertStringContainsString($reason, $notification->body);
    }

    public function test_moderator_can_unpublish_active_property(): void
    {
        $moderator = $this->createModerator();
        $owner = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($owner, 'active');

        $reason = 'Listing requires further policy review.';

        $this->actingAs($moderator)
            ->postJson(
                '/api/moderation/properties/' . $property->id . '/unpublish',
                ['reason' => $reason]
            )
            ->assertOk()
            ->assertJsonPath('data.status', 'paused');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'property.unpublished',
            'entity_id' => $property->id,
            'description' => $reason,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'property.unpublished',
        ]);
    }

    public function test_reason_is_required_for_rejection_change_request_and_unpublishing(): void
    {
        $moderator = $this->createModerator();
        $owner = User::factory()->create(['role' => 'landlord']);

        $pending = $this->createProperty($owner, 'pending');
        $active = $this->createProperty($owner, 'active');

        $this->actingAs($moderator)
            ->postJson('/api/moderation/properties/' . $pending->id . '/reject')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        $this->postJson(
            '/api/moderation/properties/' . $pending->id . '/request-changes'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        $this->postJson(
            '/api/moderation/properties/' . $active->id . '/unpublish'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason']);

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_property_must_be_in_correct_status_before_moderation(): void
    {
        $moderator = $this->createModerator();
        $owner = User::factory()->create(['role' => 'landlord']);
        $active = $this->createProperty($owner, 'active');

        $this->actingAs($moderator)
            ->postJson('/api/moderation/properties/' . $active->id . '/approve')
            ->assertStatus(409);

        $this->postJson(
            '/api/moderation/properties/' . $active->id . '/reject',
            ['reason' => 'Invalid state test.']
        )->assertStatus(409);

        $this->postJson(
            '/api/moderation/properties/' . $active->id . '/unpublish',
            ['reason' => 'Unpublish test.']
        )->assertOk()
            ->assertJsonPath('data.status', 'paused');
    }
}