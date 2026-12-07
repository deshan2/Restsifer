<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\AuditLog;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminDashboardApiTest extends TestCase
{
    use RefreshDatabase;

    private int $cityId;
    private int $typeId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cityId = City::insertGetId([
            'city_name' => 'Colombo',
        ]);

        $areaId = Area::insertGetId([
            'city_id' => $this->cityId,
            'area_name' => 'Nugegoda',
        ]);

        $this->typeId = PropertyType::insertGetId([
            'name' => 'Apartment',
            'active' => true,
        ]);
    }

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
    }

    public function test_non_administrator_cannot_access_admin_dashboard(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);

        $this->actingAs($tenant)
            ->getJson('/api/admin/dashboard')
            ->assertForbidden();
    }

    public function test_inactive_administrator_cannot_access_admin_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'status' => 'suspended',
        ]);

        $this->actingAs($admin)
            ->getJson('/api/admin/dashboard')
            ->assertForbidden();
    }

    public function test_active_administrator_can_view_dashboard_sections(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'status' => 'active',
        ]);

        User::factory()->create(['role' => 'tenant']);
        User::factory()->create(['role' => 'landlord']);

        $response = $this->actingAs($admin)
            ->getJson('/api/admin/dashboard');

        $response->assertOk()
            ->assertJsonStructure([
                'overview' => [
                    'total_users',
                    'total_properties',
                    'total_enquiries',
                    'total_reports',
                    'open_support_tickets',
                    'total_searches',
                ],
                'users' => ['by_role', 'by_status'],
                'properties' => ['by_status'],
                'enquiries' => ['by_status'],
                'reports' => ['by_status', 'by_category'],
                'support_tickets' => ['by_status', 'by_category'],
                'search_analytics' => [
                    'most_searched_cities',
                    'most_searched_categories',
                ],
                'moderation' => [
                    'average_moderation_minutes',
                    'completed_moderation_count',
                ],
                'charts' => [
                    'monthly_user_registrations',
                    'monthly_property_listings',
                    'monthly_enquiries',
                ],
                'recent_activity',
            ])
            ->assertJsonPath('overview.total_users', 3);
    }

    public function test_public_property_search_records_aggregate_search_dimensions(): void
    {
        $this->getJson('/api/properties/search?' . http_build_query([
            'city_id' => $this->cityId,
            'property_type_id' => $this->typeId,
        ]))->assertOk();

        $this->assertDatabaseHas('property_search_logs', [
            'city_id' => $this->cityId,
            'property_type_id' => $this->typeId,
        ]);

        $this->assertDatabaseCount('property_search_logs', 1);
    }

    public function test_dashboard_calculates_moderation_time_from_latest_submission(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'status' => 'active',
        ]);

        $owner = User::factory()->create(['role' => 'landlord']);

        $property = Property::create([
            'owner_id' => $owner->id,
            'title' => 'Moderation timing test',
            'property_type_id' => $this->typeId,
            'rent' => 50000,
            'city_id' => $this->cityId,
            'area_id' => Area::where('city_id', $this->cityId)->value('area_id'),
        ]);

        $start = now()->subMinutes(90);

        AuditLog::create([
            'actor_id' => $owner->id,
            'action' => 'property.submitted',
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'description' => 'Initial submission.',
            'created_at' => $start,
        ]);

        AuditLog::create([
            'actor_id' => $owner->id,
            'action' => 'property.resubmitted',
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'description' => 'Resubmitted after requested changes.',
            'created_at' => $start->copy()->addMinutes(60),
        ]);

        AuditLog::create([
            'actor_id' => $admin->id,
            'action' => 'property.approved',
            'entity_type' => 'property',
            'entity_id' => $property->id,
            'description' => null,
            'created_at' => $start->copy()->addMinutes(90),
        ]);

        $this->actingAs($admin)
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('moderation.average_moderation_minutes', 30)
            ->assertJsonPath('moderation.completed_moderation_count', 1);
    }

    public function test_dashboard_reports_search_city_and_category_aggregates(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'status' => 'active',
        ]);

        DB::table('property_search_logs')->insert([
            [
                'city_id' => $this->cityId,
                'property_type_id' => $this->typeId,
                'searched_at' => now(),
            ],
            [
                'city_id' => $this->cityId,
                'property_type_id' => $this->typeId,
                'searched_at' => now(),
            ],
        ]);

        $this->actingAs($admin)
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('overview.total_searches', 2)
            ->assertJsonPath('search_analytics.most_searched_cities.0.name', 'Colombo')
            ->assertJsonPath('search_analytics.most_searched_cities.0.total', 2)
            ->assertJsonPath('search_analytics.most_searched_categories.0.name', 'Apartment')
            ->assertJsonPath('search_analytics.most_searched_categories.0.total', 2);
    }

    public function test_search_analytics_exclude_searches_older_than_30_days(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'status' => 'active',
        ]);

        DB::table('property_search_logs')->insert([
            [
                'city_id' => $this->cityId,
                'property_type_id' => $this->typeId,
                'searched_at' => now()->subDays(10),
            ],
            [
                'city_id' => $this->cityId,
                'property_type_id' => $this->typeId,
                'searched_at' => now()->subDays(31),
            ],
        ]);

        $this->actingAs($admin)
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('overview.total_searches', 1)
            ->assertJsonPath('overview.search_period_days', 30)
            ->assertJsonPath('search_analytics.period_days', 30)
            ->assertJsonPath('search_analytics.most_searched_cities.0.total', 1)
            ->assertJsonPath('search_analytics.most_searched_categories.0.total', 1);
    }

    public function test_moderation_count_includes_only_matched_submission_decision_cycles(): void
    {
        $admin = User::factory()->create([
            'role' => 'administrator',
            'status' => 'active',
        ]);

        $owner = User::factory()->create(['role' => 'landlord']);

        $areaId = Area::where('city_id', $this->cityId)->value('area_id');

        $matchedProperty = Property::create([
            'owner_id' => $owner->id,
            'title' => 'Matched moderation cycle',
            'property_type_id' => $this->typeId,
            'rent' => 50000,
            'city_id' => $this->cityId,
            'area_id' => $areaId,
        ]);

        $legacyProperty = Property::create([
            'owner_id' => $owner->id,
            'title' => 'Decision without submission event',
            'property_type_id' => $this->typeId,
            'rent' => 60000,
            'city_id' => $this->cityId,
            'area_id' => $areaId,
        ]);

        $start = now()->subMinutes(45);

        AuditLog::create([
            'actor_id' => $owner->id,
            'action' => 'property.submitted',
            'entity_type' => 'property',
            'entity_id' => $matchedProperty->id,
            'description' => 'Submitted.',
            'created_at' => $start,
        ]);

        AuditLog::create([
            'actor_id' => $admin->id,
            'action' => 'property.approved',
            'entity_type' => 'property',
            'entity_id' => $matchedProperty->id,
            'description' => null,
            'created_at' => $start->copy()->addMinutes(45),
        ]);

        AuditLog::create([
            'actor_id' => $admin->id,
            'action' => 'property.rejected',
            'entity_type' => 'property',
            'entity_id' => $legacyProperty->id,
            'description' => 'Legacy decision without submission event.',
            'created_at' => $start->copy()->addMinutes(50),
        ]);

        $this->actingAs($admin)
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('moderation.average_moderation_minutes', 45)
            ->assertJsonPath('moderation.completed_moderation_count', 1);
    }
}
