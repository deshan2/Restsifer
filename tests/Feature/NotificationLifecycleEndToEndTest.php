<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Notification;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationLifecycleEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'SecurePass123!';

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
        $this->postJson('/api/auth/logout')->assertOk();

        $this->assertGuest('web');
    }

    private function createActiveProperty(User $owner): Property
    {
        $property = Property::create([
            'owner_id' => $owner->id,
            'title' => 'Notification Lifecycle Apartment',
            'description' => 'Property for notification lifecycle testing.',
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

        $property->forceFill([
            'status' => 'active',
        ])->save();

        return $property;
    }

    public function test_real_property_events_generate_private_notification_inboxes_and_read_lifecycle(): void
    {
        $tenant = $this->createUser(
            'Notification Tenant',
            'notification-tenant@example.com',
            'tenant'
        );

        $owner = $this->createUser(
            'Notification Landlord',
            'notification-owner@example.com',
            'landlord'
        );

        $unrelatedUser = $this->createUser(
            'Unrelated Notification User',
            'notification-unrelated@example.com',
            'tenant'
        );

        $property = $this->createActiveProperty($owner);

        // 1. Tenant submits an enquiry.
        $this->login($tenant);

        $enquiryResponse = $this->postJson(
            '/api/properties/' . $property->id . '/enquiries',
            [
                'message' => 'I am interested in this property.',
            ]
        )->assertCreated();

        $enquiryId = (int) $enquiryResponse->json('data.id');

        $ownerEnquiryNotification = Notification::query()
            ->where('user_id', $owner->id)
            ->where('type', 'enquiry.received')
            ->firstOrFail();

        // 2. Owner replies to the enquiry.
        $this->logout();
        $this->login($owner);

        $reply = 'The property is available for viewing.';

        $this->postJson(
            '/api/enquiries/' . $enquiryId . '/messages',
            [
                'message_text' => $reply,
            ]
        )->assertCreated();

        $tenantMessageNotification = Notification::query()
            ->where('user_id', $tenant->id)
            ->where('type', 'message.received')
            ->firstOrFail();

        // 3. Tenant submits a viewing request.
        $this->logout();
        $this->login($tenant);

        $viewingResponse = $this->postJson(
            '/api/properties/' . $property->id . '/viewing-requests',
            [
                'requested_at' => now()->addDays(3)->toDateTimeString(),
                'notes' => 'Please contact me before the viewing.',
            ]
        )->assertCreated();

        $viewingRequestId = (int) $viewingResponse->json('data.id');

        $ownerViewingNotification = Notification::query()
            ->where('user_id', $owner->id)
            ->where('type', 'viewing.received')
            ->firstOrFail();

        // 4. Owner confirms the viewing request.
        $this->logout();
        $this->login($owner);

        $this->patchJson(
            '/api/viewing-requests/' . $viewingRequestId . '/status',
            [
                'status' => 'confirmed',
            ]
        )->assertOk();

        $tenantViewingNotification = Notification::query()
            ->where('user_id', $tenant->id)
            ->where('type', 'viewing.confirmed')
            ->firstOrFail();

        // 5. Verify landlord receives only landlord notifications.
        $ownerInbox = $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'id' => $ownerEnquiryNotification->id,
                'type' => 'enquiry.received',
            ])
            ->assertJsonFragment([
                'id' => $ownerViewingNotification->id,
                'type' => 'viewing.received',
            ]);

        $ownerInbox->assertJsonMissing([
            'type' => 'message.received',
        ]);

        $ownerInbox->assertJsonMissing([
            'type' => 'viewing.confirmed',
        ]);

        $ownerInbox->assertJsonMissingPath('data.0.user_id');

        $this->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 2);

        // 6. Owner marks one notification as read.
        $this->patchJson(
            '/api/notifications/' . $ownerEnquiryNotification->id . '/read'
        )->assertOk()
            ->assertJsonPath('data.id', $ownerEnquiryNotification->id);

        $this->assertNotNull(
            $ownerEnquiryNotification->fresh()->read_at
        );

        $this->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        // 7. Owner marks all remaining notifications as read.
        $this->patchJson('/api/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('updated_count', 1);

        $this->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->assertNotNull(
            $ownerViewingNotification->fresh()->read_at
        );

        // 8. Tenant logs in and sees only tenant notifications.
        $this->logout();
        $this->login($tenant);

        $tenantInbox = $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'id' => $tenantMessageNotification->id,
                'type' => 'message.received',
            ])
            ->assertJsonFragment([
                'id' => $tenantViewingNotification->id,
                'type' => 'viewing.confirmed',
            ]);

        $tenantInbox->assertJsonMissing([
            'type' => 'enquiry.received',
        ]);

        $tenantInbox->assertJsonMissing([
            'type' => 'viewing.received',
        ]);

        $tenantInbox->assertJsonMissingPath('data.0.user_id');

        $this->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 2);

        // 9. Tenant cannot mark another user's notification as read.
        $this->patchJson(
            '/api/notifications/' . $ownerViewingNotification->id . '/read'
        )->assertNotFound();

        $this->assertNotNull(
            $ownerViewingNotification->fresh()->read_at
        );

        // 10. Tenant marks one notification as read, then all remaining.
        $this->patchJson(
            '/api/notifications/' . $tenantMessageNotification->id . '/read'
        )->assertOk();

        $this->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->patchJson('/api/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('updated_count', 1);

        $this->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        // 11. Unrelated user cannot see either user's notifications.
        $this->logout();
        $this->login($unrelatedUser);

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->patchJson(
            '/api/notifications/' . $tenantViewingNotification->id . '/read'
        )->assertNotFound();

        // 12. Verify notification ownership and read states in the database.
        $this->assertDatabaseHas('notifications', [
            'id' => $ownerEnquiryNotification->id,
            'user_id' => $owner->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'id' => $ownerViewingNotification->id,
            'user_id' => $owner->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'id' => $tenantMessageNotification->id,
            'user_id' => $tenant->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'id' => $tenantViewingNotification->id,
            'user_id' => $tenant->id,
        ]);

        $this->assertSame(
            4,
            Notification::query()->count()
        );

        $this->assertSame(
            0,
            Notification::query()->whereNull('read_at')->count()
        );

        $this->assertSame(
            0,
            Notification::query()
                ->where('user_id', $unrelatedUser->id)
                ->count()
        );
    }

    public function test_guest_cannot_access_notification_lifecycle_endpoints(): void
    {
        $user = $this->createUser(
            'Notification Security User',
            'notification-security@example.com',
            'tenant'
        );

        $notification = Notification::create([
            'user_id' => $user->id,
            'type' => 'security.test',
            'title' => 'Private notification',
            'body' => 'Private notification content.',
            'read_at' => null,
            'created_at' => now(),
        ]);

        $this->getJson('/api/notifications')
            ->assertUnauthorized();

        $this->getJson('/api/notifications/unread-count')
            ->assertUnauthorized();

        $this->patchJson(
            '/api/notifications/' . $notification->id . '/read'
        )->assertUnauthorized();

        $this->patchJson('/api/notifications/read-all')
            ->assertUnauthorized();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'user_id' => $user->id,
            'read_at' => null,
        ]);
    }
}