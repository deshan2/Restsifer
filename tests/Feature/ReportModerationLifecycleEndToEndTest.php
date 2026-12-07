<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportModerationLifecycleEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private int $typeId;
    private int $cityId;
    private int $areaId;

    private const PASSWORD = 'SecurePass123!';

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

    private function createUser(
        string $name,
        string $email,
        string $role
    ): User {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'password_hash' => self::PASSWORD,
            'role' => $role,
            'status' => 'active',
        ]);
    }

    private function login(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertOk();

        $this->assertAuthenticated('web');
    }

    private function logout(): void
    {
        $this->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertGuest('web');
    }

    private function createActiveProperty(User $owner): Property
    {
        $property = Property::create([
            'owner_id' => $owner->id,
            'title' => 'Reported Lifecycle Apartment',
            'description' => 'Property created for report moderation E2E.',
            'property_type_id' => $this->typeId,
            'rent' => 65000,
            'deposit' => 130000,
            'currency' => 'LKR',
            'rent_period' => 'monthly',
            'city_id' => $this->cityId,
            'area_id' => $this->areaId,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'size' => 1000,
            'size_unit' => 'sqft',
            'is_furnished' => true,
        ]);

        $property->forceFill([
            'status' => 'active',
        ])->save();

        return $property->refresh();
    }

    public function test_tenant_report_moderator_review_resolution_and_notification_lifecycle(): void
    {
        $tenant = $this->createUser(
            'Report Lifecycle Tenant',
            'report-lifecycle-tenant@example.com',
            'tenant'
        );

        $owner = $this->createUser(
            'Reported Property Owner',
            'reported-owner@example.com',
            'landlord'
        );

        $moderator = $this->createUser(
            'Report Lifecycle Moderator',
            'report-lifecycle-moderator@example.com',
            'support_moderator'
        );

        $property = $this->createActiveProperty($owner);

        // 1. Tenant authenticates and submits a property report.
        $this->login($tenant);

        $reason = 'This listing contains misleading property information.';

        $reportResponse = $this->postJson('/api/reports', [
            'property_id' => $property->id,
            'reason' => $reason,
            'category' => 'misleading_information',
        ]);

        $reportResponse->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.category', 'misleading_information')
            ->assertJsonPath('data.reporter.id', $tenant->id)
            ->assertJsonPath('data.property.id', $property->id)
            ->assertJsonPath('data.moderator', null);

        $reportId = (int) $reportResponse->json('data.id');

        $this->assertDatabaseHas('reports', [
            'id' => $reportId,
            'reporter_id' => $tenant->id,
            'property_id' => $property->id,
            'status' => 'pending',
            'category' => 'misleading_information',
        ]);

        // 2. Tenant can see their own submitted report.
        $this->getJson('/api/reports')
            ->assertOk()
            ->assertJsonPath('data.0.id', $reportId)
            ->assertJsonPath('data.0.status', 'pending');

        // 3. Moderator authenticates and views the moderation queue.
        $this->logout();
        $this->login($moderator);

        $this->getJson('/api/moderation/reports')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $reportId,
                'status' => 'pending',
            ]);

        // 4. Moderator claims the report.
        $this->patchJson(
            '/api/moderation/reports/' . $reportId . '/assign'
        )->assertOk()
            ->assertJsonPath('data.id', $reportId)
            ->assertJsonPath('data.moderator.id', $moderator->id);

        $this->assertDatabaseHas('reports', [
            'id' => $reportId,
            'moderator_id' => $moderator->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'report.assigned',
            'entity_type' => 'report',
            'entity_id' => $reportId,
        ]);

        // 5. Moderator starts reviewing the report.
        $this->patchJson(
            '/api/moderation/reports/' . $reportId . '/status',
            [
                'status' => 'under_review',
            ]
        )->assertOk()
            ->assertJsonPath('data.status', 'under_review')
            ->assertJsonPath('data.moderator.id', $moderator->id);

        $this->assertDatabaseHas('reports', [
            'id' => $reportId,
            'status' => 'under_review',
            'moderator_id' => $moderator->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'report.under_review',
            'entity_type' => 'report',
            'entity_id' => $reportId,
        ]);

        // 6. Moderator resolves the report with an explanation.
        $resolution = 'The investigation confirmed misleading listing information.';

        $this->patchJson(
            '/api/moderation/reports/' . $reportId . '/status',
            [
                'status' => 'resolved',
                'resolution' => $resolution,
            ]
        )->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.resolution', $resolution)
            ->assertJsonPath('data.moderator.id', $moderator->id);

        $this->assertDatabaseHas('reports', [
            'id' => $reportId,
            'status' => 'resolved',
            'resolution' => $resolution,
            'moderator_id' => $moderator->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'report.resolved',
            'entity_type' => 'report',
            'entity_id' => $reportId,
            'description' => $resolution,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $tenant->id,
            'type' => 'report.resolved',
            'title' => 'Your report has been resolved',
            'body' => $resolution,
        ]);

        // 7. Tenant authenticates again and verifies the final outcome.
        $this->logout();
        $this->login($tenant);

        $this->getJson('/api/reports')
            ->assertOk()
            ->assertJsonPath('data.0.id', $reportId)
            ->assertJsonPath('data.0.status', 'resolved')
            ->assertJsonPath('data.0.resolution', $resolution);

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonFragment([
                'type' => 'report.resolved',
                'title' => 'Your report has been resolved',
                'body' => $resolution,
            ]);

        $this->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->assertSame(
            'resolved',
            Report::findOrFail($reportId)->status
        );
    }

    public function test_guest_and_unrelated_tenant_cannot_access_report_moderation_data(): void
    {
        $reporter = $this->createUser(
            'Private Report Owner',
            'private-report-owner@example.com',
            'tenant'
        );

        $anotherTenant = $this->createUser(
            'Unrelated Tenant',
            'unrelated-report-tenant@example.com',
            'tenant'
        );

        $owner = $this->createUser(
            'Private Property Owner',
            'private-property-owner@example.com',
            'landlord'
        );

        $property = $this->createActiveProperty($owner);

        $report = Report::create([
            'reporter_id' => $reporter->id,
            'property_id' => $property->id,
            'reason' => 'This listing contains misleading information.',
            'category' => 'misleading_information',
            'status' => 'pending',
        ]);

        // Guest access must be rejected.
        $this->postJson('/api/reports', [
            'property_id' => $property->id,
            'reason' => 'Guest report attempt against property.',
            'category' => 'other',
        ])->assertUnauthorized();

        $this->getJson('/api/reports')
            ->assertUnauthorized();

        $this->getJson('/api/moderation/reports')
            ->assertUnauthorized();

        // An ordinary tenant cannot access the moderation queue.
        $this->login($anotherTenant);

        $this->getJson('/api/moderation/reports')
            ->assertForbidden();

        // Another tenant must not see someone else's report.
        $this->getJson('/api/reports')
            ->assertOk()
            ->assertJsonPath('data', []);

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'reporter_id' => $reporter->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseMissing('audit_logs', [
            'actor_id' => $anotherTenant->id,
            'entity_type' => 'report',
            'entity_id' => $report->id,
        ]);
    }
}