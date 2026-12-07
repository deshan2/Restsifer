<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Enquiry;
use App\Models\Message;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use App\Models\ViewingRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnquiryMessagingViewingLifecycleEndToEndTest extends TestCase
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
            'title' => 'Lifecycle Test Apartment',
            'description' => 'Property for the complete enquiry lifecycle test.',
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

    public function test_tenant_owner_enquiry_message_and_viewing_confirmation_lifecycle(): void
    {
        $tenant = $this->createUser(
            'Lifecycle Tenant',
            'lifecycle-tenant@example.com',
            'tenant'
        );

        $owner = $this->createUser(
            'Lifecycle Landlord',
            'lifecycle-owner@example.com',
            'landlord'
        );

        $property = $this->createActiveProperty($owner);

        // 1. Tenant logs in and submits an enquiry.
        $this->login($tenant);

        $enquiryResponse = $this->postJson(
            '/api/properties/' . $property->id . '/enquiries',
            [
                'message' => 'I am interested in viewing this property.',
            ]
        );

        $enquiryResponse->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.tenant.id', $tenant->id)
            ->assertJsonPath('data.owner.id', $owner->id);

        $enquiryId = (int) $enquiryResponse->json('data.id');

        $this->assertDatabaseHas('enquiries', [
            'id' => $enquiryId,
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'owner_id' => $owner->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'enquiry.received',
        ]);

        // 2. Owner logs in and reviews the enquiry.
        $this->logout();
        $this->login($owner);

        $this->getJson('/api/enquiries')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $enquiryId,
                'status' => 'pending',
            ]);

        $this->getJson('/api/enquiries/' . $enquiryId)
            ->assertOk()
            ->assertJsonPath('data.id', $enquiryId)
            ->assertJsonPath('data.tenant.id', $tenant->id);

        // 3. Owner replies; enquiry moves from pending to responded.
        $replyText = 'Yes, the property is available for viewing.';

        $messageResponse = $this->postJson(
            '/api/enquiries/' . $enquiryId . '/messages',
            [
                'message_text' => $replyText,
            ]
        );

        $messageResponse->assertCreated()
            ->assertJsonPath('data.sender.id', $owner->id)
            ->assertJsonPath('data.message_text', $replyText);

        $messageId = (int) $messageResponse->json('data.id');

        $this->assertDatabaseHas('messages', [
            'id' => $messageId,
            'enquiry_id' => $enquiryId,
            'sender_id' => $owner->id,
            'message_text' => $replyText,
        ]);

        $this->assertDatabaseHas('enquiries', [
            'id' => $enquiryId,
            'status' => 'responded',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $tenant->id,
            'type' => 'message.received',
        ]);

        // 4. Tenant reads the conversation and marks owner's reply as read.
        $this->logout();
        $this->login($tenant);

        $this->getJson('/api/enquiries/' . $enquiryId . '/messages')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $messageId,
                'message_text' => $replyText,
            ]);

        $this->patchJson('/api/messages/' . $messageId . '/read')
            ->assertOk()
            ->assertJsonPath('data.id', $messageId);

        $this->assertNotNull(
            Message::findOrFail($messageId)->read_at
        );

        // 5. Tenant requests a viewing.
        $viewingResponse = $this->postJson(
            '/api/properties/' . $property->id . '/viewing-requests',
            [
                'requested_at' => now()->addDays(3)->toDateTimeString(),
                'notes' => 'Please contact me before the viewing.',
            ]
        );

        $viewingResponse->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.tenant.id', $tenant->id)
            ->assertJsonPath('data.owner.id', $owner->id);

        $viewingRequestId = (int) $viewingResponse->json('data.id');

        $this->assertDatabaseHas('viewing_requests', [
            'id' => $viewingRequestId,
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'owner_id' => $owner->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'viewing.received',
        ]);

        // 6. Owner confirms the viewing request.
        $this->logout();
        $this->login($owner);

        $this->getJson('/api/viewing-requests/' . $viewingRequestId)
            ->assertOk()
            ->assertJsonPath('data.id', $viewingRequestId)
            ->assertJsonPath('data.status', 'pending');

        $this->patchJson(
            '/api/viewing-requests/' . $viewingRequestId . '/status',
            [
                'status' => 'confirmed',
            ]
        )->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertDatabaseHas('viewing_requests', [
            'id' => $viewingRequestId,
            'status' => 'confirmed',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $tenant->id,
            'type' => 'viewing.confirmed',
        ]);

        // 7. Tenant verifies the confirmed viewing and notification.
        $this->logout();
        $this->login($tenant);

        $this->getJson('/api/viewing-requests/' . $viewingRequestId)
            ->assertOk()
            ->assertJsonPath('data.id', $viewingRequestId)
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.tenant.id', $tenant->id);

        $this->getJson('/api/viewing-requests')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $viewingRequestId,
                'status' => 'confirmed',
            ]);

        $this->assertSame(
            'responded',
            Enquiry::findOrFail($enquiryId)->status
        );

        $this->assertSame(
            'confirmed',
            ViewingRequest::findOrFail($viewingRequestId)->status
        );
    }

    public function test_guest_and_another_tenant_cannot_access_private_lifecycle_records(): void
    {
        $owner = $this->createUser(
            'Security Landlord',
            'security-owner@example.com',
            'landlord'
        );

        $tenant = $this->createUser(
            'Security Tenant',
            'security-tenant@example.com',
            'tenant'
        );

        $anotherTenant = $this->createUser(
            'Another Tenant',
            'another-tenant@example.com',
            'tenant'
        );

        $property = $this->createActiveProperty($owner);

        $enquiry = Enquiry::create([
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'owner_id' => $owner->id,
            'message' => 'I am interested in this property.',
            'status' => 'pending',
        ]);

        $message = Message::create([
            'enquiry_id' => $enquiry->id,
            'sender_id' => $tenant->id,
            'message_text' => 'Please provide more information.',
            'sent_at' => now(),
        ]);

        $viewingRequest = ViewingRequest::create([
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'owner_id' => $owner->id,
            'requested_at' => now()->addDays(2),
            'status' => 'pending',
            'notes' => 'Please contact me before the viewing.',
        ]);

        // Guest access must be rejected.
        $this->getJson('/api/enquiries')
            ->assertUnauthorized();

        $this->getJson('/api/enquiries/' . $enquiry->id)
            ->assertUnauthorized();

        $this->getJson('/api/enquiries/' . $enquiry->id . '/messages')
            ->assertUnauthorized();

        $this->postJson(
            '/api/enquiries/' . $enquiry->id . '/messages',
            ['message_text' => 'Guest message attempt.']
        )->assertUnauthorized();

        $this->postJson(
            '/api/properties/' . $property->id . '/viewing-requests',
            ['requested_at' => now()->addDays(2)->toDateTimeString()]
        )->assertUnauthorized();

        $this->getJson('/api/viewing-requests')
            ->assertUnauthorized();

        // Another tenant must not read, message, or close the enquiry.
        $this->login($anotherTenant);

        $this->getJson('/api/enquiries/' . $enquiry->id)
            ->assertNotFound();

        $this->getJson('/api/enquiries/' . $enquiry->id . '/messages')
            ->assertNotFound();

        $this->postJson(
            '/api/enquiries/' . $enquiry->id . '/messages',
            ['message_text' => 'Unauthorized message attempt.']
        )->assertNotFound();

        $this->patchJson('/api/enquiries/' . $enquiry->id . '/close')
            ->assertNotFound();

        $this->patchJson('/api/messages/' . $message->id . '/read')
            ->assertNotFound();

        // Another tenant must not view or cancel the viewing request.
        $this->getJson('/api/viewing-requests/' . $viewingRequest->id)
            ->assertNotFound();

        $this->patchJson(
            '/api/viewing-requests/' . $viewingRequest->id . '/cancel'
        )->assertNotFound();

        $this->assertDatabaseHas('enquiries', [
            'id' => $enquiry->id,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('messages', [
            'id' => $message->id,
            'sender_id' => $tenant->id,
        ]);

        $this->assertDatabaseHas('viewing_requests', [
            'id' => $viewingRequest->id,
            'status' => 'pending',
        ]);
    }
}