<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\City;
use App\Models\Notification;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportApiTest extends TestCase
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
        $property = Property::create([
            'owner_id' => $owner->id,
            'title' => 'Report Test Property',
            'property_type_id' => $this->typeId,
            'rent' => 50000,
            'city_id' => $this->cityId,
            'area_id' => $this->areaId,
        ]);

        $property->forceFill(['status' => 'active'])->save();

        return $property->refresh();
    }

    private function createModerator(string $role = 'support_moderator'): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => 'active',
        ]);
    }

    private function createReport(User $reporter): Report
    {
        return Report::create([
            'reporter_id' => $reporter->id,
            'reported_user_id' => User::factory()->create()->id,
            'reason' => 'This account appears to be suspicious.',
            'category' => 'suspicious_activity',
        ]);
    }

    public function test_guest_cannot_submit_or_list_reports(): void
    {
        $this->postJson('/api/reports')->assertUnauthorized();
        $this->getJson('/api/reports')->assertUnauthorized();
    }

    public function test_active_user_can_report_a_property(): void
    {
        $reporter = User::factory()->create(['role' => 'tenant']);
        $owner = User::factory()->create(['role' => 'landlord']);
        $property = $this->createProperty($owner);

        $this->actingAs($reporter)
            ->postJson('/api/reports', [
                'property_id' => $property->id,
                'reason' => 'The listing contains misleading information.',
                'category' => 'misleading_information',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.category', 'misleading_information');

        $this->assertDatabaseHas('reports', [
            'reporter_id' => $reporter->id,
            'property_id' => $property->id,
            'reported_user_id' => null,
            'status' => 'pending',
        ]);
    }

    public function test_active_user_can_report_another_user(): void
    {
        $reporter = User::factory()->create();
        $reported = User::factory()->create();

        $this->actingAs($reporter)
            ->postJson('/api/reports', [
                'reported_user_id' => $reported->id,
                'reason' => 'This account is attempting a suspected scam.',
                'category' => 'scam',
            ])
            ->assertCreated()
            ->assertJsonPath('data.reported_user.id', $reported->id);
    }

    public function test_report_requires_exactly_one_target(): void
    {
        $reporter = User::factory()->create();
        $propertyOwner = User::factory()->create();
        $property = $this->createProperty($propertyOwner);
        $reported = User::factory()->create();

        $this->actingAs($reporter)
            ->postJson('/api/reports', [
                'reason' => 'This report has no target.',
                'category' => 'other',
            ])
            ->assertUnprocessable();

        $this->postJson('/api/reports', [
            'property_id' => $property->id,
            'reported_user_id' => $reported->id,
            'reason' => 'This report has two targets.',
            'category' => 'other',
        ])->assertUnprocessable();
    }

    public function test_user_cannot_report_their_own_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/reports', [
                'reported_user_id' => $user->id,
                'reason' => 'Testing self reporting.',
                'category' => 'other',
            ])
            ->assertUnprocessable();

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_inactive_property_cannot_be_reported(): void
    {
        $reporter = User::factory()->create();
        $owner = User::factory()->create();
        $property = $this->createProperty($owner);

        $property->forceFill(['status' => 'paused'])->save();

        $this->actingAs($reporter)
            ->postJson('/api/reports', [
                'property_id' => $property->id,
                'reason' => 'This property should not be publicly available.',
                'category' => 'other',
            ])
            ->assertUnprocessable();
    }

    public function test_report_reason_and_category_are_validated(): void
    {
        $reporter = User::factory()->create();
        $reported = User::factory()->create();

        $this->actingAs($reporter)
            ->postJson('/api/reports', [
                'reported_user_id' => $reported->id,
                'reason' => 'short',
                'category' => 'invalid-category',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reason', 'category']);
    }

    public function test_user_can_only_list_own_reports(): void
    {
        $reporter = User::factory()->create();
        $other = User::factory()->create();

        $own = $this->createReport($reporter);
        $this->createReport($other);

        $this->actingAs($reporter)
            ->getJson('/api/reports')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }

    public function test_only_moderators_can_access_review_queue(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);

        $this->actingAs($tenant)
            ->getJson('/api/moderation/reports')
            ->assertForbidden();

        $moderator = $this->createModerator();

        $this->actingAs($moderator)
            ->getJson('/api/moderation/reports')
            ->assertOk();
    }

    public function test_inactive_moderator_cannot_review_reports(): void
    {
        $moderator = User::factory()->create([
            'role' => 'administrator',
            'status' => 'suspended',
        ]);

        $this->actingAs($moderator)
            ->getJson('/api/moderation/reports')
            ->assertForbidden();
    }

    public function test_moderator_can_assign_report_to_themselves(): void
    {
        $moderator = $this->createModerator();
        $reporter = User::factory()->create();
        $report = $this->createReport($reporter);

        $this->actingAs($moderator)
            ->patchJson('/api/moderation/reports/' . $report->id . '/assign')
            ->assertOk()
            ->assertJsonPath('data.moderator.id', $moderator->id);

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'moderator_id' => $moderator->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'report.assigned',
            'entity_type' => 'report',
            'entity_id' => $report->id,
        ]);
    }

    public function test_administrator_can_assign_report_to_another_moderator(): void
    {
        $admin = $this->createModerator('administrator');
        $target = $this->createModerator();
        $report = $this->createReport(User::factory()->create());

        $this->actingAs($admin)
            ->patchJson(
                '/api/moderation/reports/' . $report->id . '/assign',
                ['moderator_id' => $target->id]
            )
            ->assertOk()
            ->assertJsonPath('data.moderator.id', $target->id);
    }

    public function test_support_moderator_cannot_assign_to_another_moderator(): void
    {
        $moderator = $this->createModerator();
        $target = $this->createModerator();
        $report = $this->createReport(User::factory()->create());

        $this->actingAs($moderator)
            ->patchJson(
                '/api/moderation/reports/' . $report->id . '/assign',
                ['moderator_id' => $target->id]
            )
            ->assertForbidden();
    }

    public function test_moderator_can_start_review_and_resolve_report(): void
    {
        $moderator = $this->createModerator();
        $reporter = User::factory()->create();
        $report = $this->createReport($reporter);

        $this->actingAs($moderator)
            ->patchJson(
                '/api/moderation/reports/' . $report->id . '/status',
                ['status' => 'under_review']
            )
            ->assertOk()
            ->assertJsonPath('data.status', 'under_review');

        $resolution = 'The report was investigated and the issue was confirmed.';

        $this->patchJson(
            '/api/moderation/reports/' . $report->id . '/status',
            [
                'status' => 'resolved',
                'resolution' => $resolution,
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'report.resolved',
            'entity_type' => 'report',
            'entity_id' => $report->id,
            'description' => $resolution,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $reporter->id,
            'type' => 'report.resolved',
            'body' => $resolution,
        ]);
    }

    public function test_moderator_can_dismiss_report_with_resolution(): void
    {
        $moderator = $this->createModerator();
        $reporter = User::factory()->create();
        $report = $this->createReport($reporter);

        $this->actingAs($moderator)
            ->patchJson(
                '/api/moderation/reports/' . $report->id . '/status',
                ['status' => 'under_review']
            )
            ->assertOk();

        $this->patchJson(
            '/api/moderation/reports/' . $report->id . '/status',
            [
                'status' => 'dismissed',
                'resolution' => 'The report could not be substantiated.',
            ]
        )
            ->assertOk()
            ->assertJsonPath('data.status', 'dismissed');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $reporter->id,
            'type' => 'report.dismissed',
        ]);
    }

    public function test_final_decision_requires_resolution(): void
    {
        $moderator = $this->createModerator();
        $report = $this->createReport(User::factory()->create());

        $this->actingAs($moderator)
            ->patchJson(
                '/api/moderation/reports/' . $report->id . '/status',
                ['status' => 'resolved']
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['resolution']);

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'pending',
        ]);
    }

    public function test_final_decision_cannot_be_made_before_review(): void
    {
        $moderator = $this->createModerator();
        $report = $this->createReport(User::factory()->create());

        $this->actingAs($moderator)
            ->patchJson(
                '/api/moderation/reports/' . $report->id . '/status',
                [
                    'status' => 'resolved',
                    'resolution' => 'The report has been resolved.',
                ]
            )
            ->assertStatus(409);
    }

    public function test_assigned_report_cannot_be_updated_by_another_support_moderator(): void
    {
        $assigned = $this->createModerator();
        $other = $this->createModerator();
        $report = $this->createReport(User::factory()->create());

        $report->update([
            'moderator_id' => $assigned->id,
            'assigned_at' => now(),
        ]);

        $this->actingAs($other)
            ->patchJson(
                '/api/moderation/reports/' . $report->id . '/status',
                ['status' => 'under_review']
            )
            ->assertForbidden();
    }

    public function test_support_moderator_cannot_take_over_another_moderators_report(): void
    {
        $assignedModerator = $this->createModerator();
        $otherModerator = $this->createModerator();
        $report = $this->createReport(User::factory()->create());

        $assignedAt = now()->subHour();

        $report->update([
            'moderator_id' => $assignedModerator->id,
            'assigned_at' => $assignedAt,
        ]);

        $this->actingAs($otherModerator)
            ->patchJson('/api/moderation/reports/' . $report->id . '/assign')
            ->assertForbidden();

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'moderator_id' => $assignedModerator->id,
            'assigned_at' => $assignedAt->toDateTimeString(),
        ]);

        $this->assertDatabaseMissing('audit_logs', [
            'actor_id' => $otherModerator->id,
            'action' => 'report.assigned',
            'entity_type' => 'report',
            'entity_id' => $report->id,
        ]);
    }
    public function test_closed_report_cannot_be_processed_again(): void
    {
        $moderator = $this->createModerator();
        $report = $this->createReport(User::factory()->create());

        $report->update([
            'status' => 'resolved',
            'moderator_id' => $moderator->id,
        ]);

        $this->actingAs($moderator)
            ->patchJson(
                '/api/moderation/reports/' . $report->id . '/status',
                ['status' => 'under_review']
            )
            ->assertStatus(409);

        $this->patchJson(
            '/api/moderation/reports/' . $report->id . '/assign'
        )->assertStatus(409);
    }
}