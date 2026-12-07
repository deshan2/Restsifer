<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportingAuditLifecycleEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'SecurePass123!';

    private int $cityId;
    private int $areaId;
    private int $typeId;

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
        ])->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $this->assertAuthenticatedAs($user, 'web');
    }

    private function logout(): void
    {
        $this->postJson('/api/auth/logout')->assertOk();

        $this->assertGuest('web');
    }

    public function test_admin_dashboard_displays_real_api_generated_audit_events_with_actor_details_and_newest_first_order(): void
    {
        $landlord = $this->createUser(
            'Audit Lifecycle Landlord',
            'audit-lifecycle-landlord@example.com',
            'landlord'
        );

        $administrator = $this->createUser(
            'Audit Lifecycle Administrator',
            'audit-lifecycle-admin@example.com',
            'administrator'
        );

        $tenant = $this->createUser(
            'Audit Lifecycle Tenant',
            'audit-lifecycle-tenant@example.com',
            'tenant'
        );

        $moderator = $this->createUser(
            'Audit Lifecycle Moderator',
            'audit-lifecycle-moderator@example.com',
            'support_moderator'
        );

        // 1. Landlord submits a property through the real API.
        $this->login($landlord);

        $propertyResponse = $this->postJson('/api/properties', [
            'title' => 'Audit Dashboard Test Apartment',
            'description' => 'A property created for dashboard audit integration.',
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

        $propertyResponse->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $propertyId = (int) $propertyResponse->json('data.id');

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $landlord->id,
            'action' => 'property.submitted',
            'entity_type' => 'property',
            'entity_id' => $propertyId,
        ]);

        $this->logout();

        // 2. Administrator approves the property.
        $this->travel(2)->seconds();

        $this->login($administrator);

        $this->postJson(
            "/api/moderation/properties/{$propertyId}/approve"
        )->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $administrator->id,
            'action' => 'property.approved',
            'entity_type' => 'property',
            'entity_id' => $propertyId,
        ]);

        $this->logout();

        // 3. Tenant creates a support ticket through the real API.
        $this->travel(2)->seconds();

        $this->login($tenant);

        $ticketResponse = $this->postJson('/api/support/tickets', [
            'subject' => 'Dashboard audit integration ticket',
            'category' => 'account',
            'description' => 'A support ticket created for dashboard audit integration testing.',
        ]);

        $ticketResponse->assertCreated()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.user.id', $tenant->id);

        $ticketId = (int) $ticketResponse->json('data.id');

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $tenant->id,
            'action' => 'support_ticket.created',
            'entity_type' => 'support_ticket',
            'entity_id' => $ticketId,
        ]);

        $this->logout();

        // 4. Moderator claims the ticket.
        $this->travel(2)->seconds();

        $this->login($moderator);

        $this->patchJson(
            "/api/moderation/support-tickets/{$ticketId}/assign"
        )->assertOk()
            ->assertJsonPath('data.assignee.id', $moderator->id);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'support_ticket.assigned',
            'entity_type' => 'support_ticket',
            'entity_id' => $ticketId,
        ]);

        // 5. Moderator changes the ticket status.
        $this->travel(2)->seconds();

        $this->patchJson(
            "/api/moderation/support-tickets/{$ticketId}/status",
            ['status' => 'in_progress']
        )->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'support_ticket.in_progress',
            'entity_type' => 'support_ticket',
            'entity_id' => $ticketId,
        ]);

        $this->logout();

        // 6. Administrator reads the dashboard through the real API.
        $this->travel(2)->seconds();

        $this->login($administrator);

        $dashboardResponse = $this->getJson('/api/admin/dashboard');

        $dashboardResponse->assertOk()
            ->assertJsonStructure([
                'recent_activity' => [
                    '*' => [
                        'id',
                        'actor_id',
                        'action',
                        'entity_type',
                        'entity_id',
                        'description',
                        'created_at',
                        'actor' => [
                            'id',
                            'name',
                            'role',
                        ],
                    ],
                ],
            ]);

        $activities = $dashboardResponse->json('recent_activity');

        $this->assertIsArray($activities);

        $expectedEvents = [
            'property.submitted' => [
                'actor' => $landlord,
                'entity_type' => 'property',
                'entity_id' => $propertyId,
            ],
            'property.approved' => [
                'actor' => $administrator,
                'entity_type' => 'property',
                'entity_id' => $propertyId,
            ],
            'support_ticket.created' => [
                'actor' => $tenant,
                'entity_type' => 'support_ticket',
                'entity_id' => $ticketId,
            ],
            'support_ticket.assigned' => [
                'actor' => $moderator,
                'entity_type' => 'support_ticket',
                'entity_id' => $ticketId,
            ],
            'support_ticket.in_progress' => [
                'actor' => $moderator,
                'entity_type' => 'support_ticket',
                'entity_id' => $ticketId,
            ],
        ];

        $this->assertGreaterThanOrEqual(
            count($expectedEvents),
            count($activities)
        );

        foreach ($expectedEvents as $action => $expected) {
            $matchingActivities = array_values(array_filter(
                $activities,
                fn (array $activity): bool =>
                    $activity['action'] === $action
                    && $activity['entity_type'] === $expected['entity_type']
                    && (int) $activity['entity_id'] === (int) $expected['entity_id']
            ));

            $this->assertCount(
                1,
                $matchingActivities,
                "Expected exactly one dashboard activity for {$action}."
            );

            $activity = $matchingActivities[0];

            $this->assertSame(
                $expected['actor']->id,
                $activity['actor_id']
            );

            $this->assertArrayHasKey('description', $activity);
            $this->assertNotEmpty($activity['created_at']);

            $this->assertNotNull(
                $activity['actor'],
                "Expected actor relationship for {$action}."
            );

            $this->assertSame(
                $expected['actor']->id,
                $activity['actor']['id']
            );

            $this->assertSame(
                $expected['actor']->name,
                $activity['actor']['name']
            );

            $this->assertSame(
                $expected['actor']->role,
                $activity['actor']['role']
            );
        }

        // The dashboard must return activities in newest-first order.
        $timestamps = array_map(
            fn (array $activity): int =>
                strtotime($activity['created_at']),
            $activities
        );

        $sortedTimestamps = $timestamps;
        rsort($sortedTimestamps);

        $this->assertSame(
            $sortedTimestamps,
            $timestamps,
            'Dashboard recent_activity must be ordered newest first.'
        );

        // The latest event should be the moderator's status change.
        $this->assertSame(
            'support_ticket.in_progress',
            $activities[0]['action']
        );

        $this->assertSame(
            $moderator->id,
            $activities[0]['actor']['id']
        );
    }

    public function test_dashboard_recent_activity_is_limited_to_fifteen_records(): void
    {
        $administrator = $this->createUser(
            'Audit Limit Administrator',
            'audit-limit-admin@example.com',
            'administrator'
        );

        for ($index = 1; $index <= 17; $index++) {
            \App\Models\AuditLog::create([
                'actor_id' => $administrator->id,
                'action' => 'test.activity.' . $index,
                'entity_type' => 'test',
                'entity_id' => $index,
                'description' => 'Dashboard activity limit test ' . $index,
                'created_at' => now()->addSeconds($index),
            ]);
        }

        $this->login($administrator);

        $response = $this->getJson('/api/admin/dashboard');

        $response->assertOk()
            ->assertJsonCount(15, 'recent_activity');

        $activities = $response->json('recent_activity');

        $this->assertSame(
            'test.activity.17',
            $activities[0]['action']
        );

        $this->assertSame(
            'test.activity.3',
            $activities[14]['action']
        );
    }
}