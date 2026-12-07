<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Enquiry;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Property;
use App\Models\PropertyType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagingApiTest extends TestCase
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
        ?User $owner = null,
        ?User $agent = null
    ): Property {
        $owner ??= User::factory()->create([
            'role' => 'landlord',
            'status' => 'active',
        ]);

        $property = Property::create([
            'owner_id' => $owner->id,
            'agent_id' => $agent?->id,
            'title' => 'Messaging Test Apartment',
            'description' => 'Test property description',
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

    private function createMessage(
        Enquiry $enquiry,
        User $sender,
        ?string $readAt = null
    ): Message {
        return Message::create([
            'enquiry_id' => $enquiry->id,
            'sender_id' => $sender->id,
            'message_text' => 'This is a test conversation message.',
            'sent_at' => now(),
            'read_at' => $readAt,
        ]);
    }

    public function test_guest_cannot_access_messaging_endpoints(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant);
        $message = $this->createMessage($enquiry, $tenant);

        $this->getJson('/api/enquiries/' . $enquiry->id . '/messages')
            ->assertUnauthorized();

        $this->postJson(
            '/api/enquiries/' . $enquiry->id . '/messages',
            ['message_text' => 'Hello, I have a question.']
        )->assertUnauthorized();

        $this->patchJson('/api/messages/' . $message->id . '/read')
            ->assertUnauthorized();
    }

    public function test_tenant_can_send_message_and_notify_owner(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
            'status' => 'active',
        ]);

        $owner = User::factory()->create([
            'role' => 'landlord',
            'status' => 'active',
        ]);

        $property = $this->createProperty($owner);
        $enquiry = $this->createEnquiry($property, $tenant);

        $this->actingAs($tenant)
            ->postJson(
                '/api/enquiries/' . $enquiry->id . '/messages',
                ['message_text' => 'Hello, could you share more details?']
            )
            ->assertCreated()
            ->assertJsonPath('data.sender.id', $tenant->id)
            ->assertJsonPath('data.message_text', 'Hello, could you share more details?');

        $this->assertDatabaseHas('messages', [
            'enquiry_id' => $enquiry->id,
            'sender_id' => $tenant->id,
            'message_text' => 'Hello, could you share more details?',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'message.received',
        ]);

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $tenant->id,
            'type' => 'message.received',
        ]);
    }

    public function test_first_reply_changes_pending_enquiry_to_responded(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $owner = User::factory()->create(['role' => 'landlord']);

        $property = $this->createProperty($owner);
        $enquiry = $this->createEnquiry($property, $tenant);

        $this->actingAs($owner)
            ->postJson(
                '/api/enquiries/' . $enquiry->id . '/messages',
                ['message_text' => 'Yes, the property is still available.']
            )
            ->assertCreated();

        $this->assertDatabaseHas('enquiries', [
            'id' => $enquiry->id,
            'status' => 'responded',
        ]);
    }

    public function test_assigned_agent_can_send_message(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $owner = User::factory()->create(['role' => 'landlord']);
        $agent = User::factory()->create([
            'role' => 'agent',
            'status' => 'active',
        ]);

        $property = $this->createProperty($owner, $agent);
        $enquiry = $this->createEnquiry($property, $tenant);

        $this->actingAs($agent)
            ->postJson(
                '/api/enquiries/' . $enquiry->id . '/messages',
                ['message_text' => 'I am the assigned property agent.']
            )
            ->assertCreated();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $tenant->id,
            'type' => 'message.received',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'message.received',
        ]);
    }

    public function test_message_notifies_only_active_other_participants(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $owner = User::factory()->create(['role' => 'landlord']);
        $agent = User::factory()->create([
            'role' => 'agent',
            'status' => 'suspended',
        ]);

        $property = $this->createProperty($owner, $agent);
        $enquiry = $this->createEnquiry($property, $tenant);

        $this->actingAs($tenant)
            ->postJson(
                '/api/enquiries/' . $enquiry->id . '/messages',
                ['message_text' => 'I would like some more information.']
            )
            ->assertCreated();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'message.received',
        ]);

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $agent->id,
            'type' => 'message.received',
        ]);

        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_participant_can_list_conversation_in_order(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant);

        $first = Message::create([
            'enquiry_id' => $enquiry->id,
            'sender_id' => $tenant->id,
            'message_text' => 'First conversation message.',
            'sent_at' => now()->subMinutes(2),
        ]);

        $second = Message::create([
            'enquiry_id' => $enquiry->id,
            'sender_id' => $property->owner_id,
            'message_text' => 'Second conversation message.',
            'sent_at' => now()->subMinute(),
        ]);

        $this->actingAs($tenant)
            ->getJson('/api/enquiries/' . $enquiry->id . '/messages')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.1.id', $second->id)
            ->assertJsonPath('data.1.sender.name', User::find($property->owner_id)->name);
    }

    public function test_another_tenant_cannot_read_or_send_messages(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $otherTenant = User::factory()->create(['role' => 'tenant']);

        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant);

        $this->actingAs($otherTenant)
            ->getJson('/api/enquiries/' . $enquiry->id . '/messages')
            ->assertNotFound();

        $this->actingAs($otherTenant)
            ->postJson(
                '/api/enquiries/' . $enquiry->id . '/messages',
                ['message_text' => 'Unauthorized conversation message.']
            )
            ->assertNotFound();

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_unassigned_agent_cannot_access_conversation(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $agent = User::factory()->create(['role' => 'agent']);

        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant);

        $this->actingAs($agent)
            ->getJson('/api/enquiries/' . $enquiry->id . '/messages')
            ->assertNotFound();

        $this->actingAs($agent)
            ->postJson(
                '/api/enquiries/' . $enquiry->id . '/messages',
                ['message_text' => 'Unauthorized agent message.']
            )
            ->assertNotFound();
    }

    public function test_closed_enquiry_cannot_receive_new_messages(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant, 'closed');

        $this->actingAs($tenant)
            ->postJson(
                '/api/enquiries/' . $enquiry->id . '/messages',
                ['message_text' => 'Can I send another message?']
            )
            ->assertStatus(409);

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_closed_enquiry_conversation_can_still_be_read(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant, 'closed');

        $message = $this->createMessage($enquiry, $tenant);

        $this->actingAs($tenant)
            ->getJson('/api/enquiries/' . $enquiry->id . '/messages')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $message->id);
    }

    public function test_message_content_is_validated(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant);

        $this->actingAs($tenant)
            ->postJson(
                '/api/enquiries/' . $enquiry->id . '/messages',
                ['message_text' => '']
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message_text');

        $this->actingAs($tenant)
            ->postJson(
                '/api/enquiries/' . $enquiry->id . '/messages',
                ['message_text' => str_repeat('a', 5001)]
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message_text');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_sender_cannot_override_message_sender_or_enquiry(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $otherTenant = User::factory()->create(['role' => 'tenant']);

        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant);

        $this->actingAs($tenant)
            ->postJson(
                '/api/enquiries/' . $enquiry->id . '/messages',
                [
                    'message_text' => 'Testing protected message ownership.',
                    'sender_id' => $otherTenant->id,
                    'enquiry_id' => 99999,
                ]
            )
            ->assertCreated();

        $this->assertDatabaseHas('messages', [
            'enquiry_id' => $enquiry->id,
            'sender_id' => $tenant->id,
        ]);

        $this->assertDatabaseMissing('messages', [
            'sender_id' => $otherTenant->id,
        ]);
    }

    public function test_recipient_can_mark_received_message_as_read(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant);

        $message = $this->createMessage(
            $enquiry,
            User::find($property->owner_id)
        );

        $this->actingAs($tenant)
            ->patchJson('/api/messages/' . $message->id . '/read')
            ->assertOk()
            ->assertJsonPath('data.id', $message->id);

        $this->assertDatabaseHas('messages', [
            'id' => $message->id,
        ]);

        $this->assertNotNull(
            Message::find($message->id)->read_at
        );
    }

    public function test_sender_cannot_mark_own_message_as_read(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant);

        $message = $this->createMessage($enquiry, $tenant);

        $this->actingAs($tenant)
            ->patchJson('/api/messages/' . $message->id . '/read')
            ->assertNotFound();

        $this->assertNull(
            Message::find($message->id)->read_at
        );
    }

    public function test_unrelated_user_cannot_mark_message_as_read(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $otherTenant = User::factory()->create(['role' => 'tenant']);

        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant);

        $message = $this->createMessage(
            $enquiry,
            User::find($property->owner_id)
        );

        $this->actingAs($otherTenant)
            ->patchJson('/api/messages/' . $message->id . '/read')
            ->assertNotFound();

        $this->assertNull(
            Message::find($message->id)->read_at
        );
    }

    public function test_inactive_user_cannot_access_conversation(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
            'status' => 'suspended',
        ]);

        $property = $this->createProperty();
        $enquiry = $this->createEnquiry($property, $tenant);

        $this->actingAs($tenant)
            ->getJson('/api/enquiries/' . $enquiry->id . '/messages')
            ->assertForbidden();
    }

    public function test_message_submission_route_has_throttle_middleware(): void
    {
        $route = app('router')->getRoutes()->match(
            \Illuminate\Http\Request::create(
                '/api/enquiries/1/messages',
                'POST'
            )
        );

        $this->assertContains(
            'throttle:10,1',
            $route->gatherMiddleware()
        );
    }
}