<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportTicketApiTest extends TestCase
{
    use RefreshDatabase;

    private function moderator(string $role = 'support_moderator'): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => 'active',
        ]);
    }

    private function ticket(User $owner, array $overrides = []): SupportTicket
    {
        return SupportTicket::create(array_merge([
            'user_id' => $owner->id,
            'subject' => 'Cannot access my account',
            'description' => 'I cannot access my account and need assistance.',
            'category' => 'account',
            'status' => 'open',
        ], $overrides));
    }

    public function test_guest_cannot_access_support_ticket_endpoints(): void
    {
        $this->postJson('/api/support/tickets')->assertUnauthorized();
        $this->getJson('/api/support/tickets')->assertUnauthorized();
        $this->getJson('/api/moderation/support-tickets')->assertUnauthorized();
    }

    public function test_active_user_can_create_support_ticket(): void
    {
        $user = User::factory()->create(['role' => 'tenant']);
        $staff = $this->moderator();

        $this->actingAs($user)
            ->postJson('/api/support/tickets', [
                'subject' => 'Account access issue',
                'category' => 'account',
                'description' => 'I cannot sign in to my account.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.subject', 'Account access issue');

        $this->assertDatabaseHas('support_tickets', [
            'user_id' => $user->id,
            'subject' => 'Account access issue',
            'status' => 'open',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $staff->id,
            'type' => 'support_ticket.created',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'action' => 'support_ticket.created',
        ]);
    }

    public function test_ticket_creation_validates_required_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/support/tickets', [
                'subject' => 'x',
                'category' => '',
                'description' => 'short',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'subject',
                'category',
                'description',
            ]);
    }

    public function test_inactive_user_cannot_create_or_list_tickets(): void
    {
        $user = User::factory()->create(['status' => 'suspended']);

        $this->actingAs($user)
            ->postJson('/api/support/tickets', [
                'subject' => 'Account issue',
                'category' => 'account',
                'description' => 'I need help with my account.',
            ])
            ->assertForbidden();

        $this->getJson('/api/support/tickets')->assertForbidden();
    }

    public function test_users_can_only_list_their_own_tickets(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $own = $this->ticket($owner);
        $this->ticket($other);

        $this->actingAs($owner)
            ->getJson('/api/support/tickets')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }

    public function test_user_cannot_view_another_users_ticket_or_messages(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $ticket = $this->ticket($owner);

        $this->actingAs($other)
            ->getJson('/api/support/tickets/' . $ticket->id)
            ->assertForbidden();

        $this->getJson('/api/support/tickets/' . $ticket->id . '/messages')
            ->assertForbidden();
    }

    public function test_only_support_staff_can_access_moderation_queue(): void
    {
        $tenant = User::factory()->create();

        $this->actingAs($tenant)
            ->getJson('/api/moderation/support-tickets')
            ->assertForbidden();

        $this->actingAs($this->moderator())
            ->getJson('/api/moderation/support-tickets')
            ->assertOk();
    }

    public function test_inactive_moderator_cannot_access_moderation_queue(): void
    {
        $moderator = User::factory()->create([
            'role' => 'support_moderator',
            'status' => 'suspended',
        ]);

        $this->actingAs($moderator)
            ->getJson('/api/moderation/support-tickets')
            ->assertForbidden();
    }

    public function test_moderator_can_claim_unassigned_ticket(): void
    {
        $moderator = $this->moderator();
        $ticket = $this->ticket(User::factory()->create());

        $this->actingAs($moderator)
            ->patchJson('/api/moderation/support-tickets/' . $ticket->id . '/assign')
            ->assertOk()
            ->assertJsonPath('data.assignee.id', $moderator->id);

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticket->id,
            'assigned_to' => $moderator->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'support_ticket.assigned',
            'entity_id' => $ticket->id,
        ]);
    }

    public function test_administrator_can_assign_ticket_to_another_moderator(): void
    {
        $admin = $this->moderator('administrator');
        $target = $this->moderator();
        $ticket = $this->ticket(User::factory()->create());

        $this->actingAs($admin)
            ->patchJson(
                '/api/moderation/support-tickets/' . $ticket->id . '/assign',
                ['assigned_to' => $target->id]
            )
            ->assertOk()
            ->assertJsonPath('data.assignee.id', $target->id);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $target->id,
            'type' => 'support_ticket.assigned',
        ]);
    }

    public function test_support_moderator_cannot_assign_ticket_to_another_staff_member(): void
    {
        $moderator = $this->moderator();
        $target = $this->moderator();
        $ticket = $this->ticket(User::factory()->create());

        $this->actingAs($moderator)
            ->patchJson(
                '/api/moderation/support-tickets/' . $ticket->id . '/assign',
                ['assigned_to' => $target->id]
            )
            ->assertForbidden();
    }

    public function test_another_moderator_cannot_claim_ticket_already_assigned_to_someone_else(): void
    {
        $assigned = $this->moderator();
        $other = $this->moderator();
        $ticket = $this->ticket(User::factory()->create(), [
            'assigned_to' => $assigned->id,
        ]);

        $this->actingAs($other)
            ->patchJson('/api/moderation/support-tickets/' . $ticket->id . '/assign')
            ->assertForbidden();
    }

    public function test_moderator_can_progress_ticket_through_valid_statuses(): void
    {
        $moderator = $this->moderator();
        $owner = User::factory()->create();
        $ticket = $this->ticket($owner);

        $this->actingAs($moderator)
            ->patchJson('/api/moderation/support-tickets/' . $ticket->id . '/status', [
                'status' => 'in_progress',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        $this->patchJson('/api/moderation/support-tickets/' . $ticket->id . '/status', [
            'status' => 'resolved',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticket->id,
            'status' => 'resolved',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'support_ticket.resolved',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'support_ticket.resolved',
            'entity_id' => $ticket->id,
        ]);
    }

    public function test_invalid_status_transition_returns_conflict(): void
    {
        $moderator = $this->moderator();
        $ticket = $this->ticket(User::factory()->create());

        $this->actingAs($moderator)
            ->patchJson('/api/moderation/support-tickets/' . $ticket->id . '/status', [
                'status' => 'resolved',
            ])
            ->assertStatus(409);

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticket->id,
            'status' => 'open',
        ]);
    }

    public function test_assigned_ticket_cannot_be_updated_by_another_support_moderator(): void
    {
        $assigned = $this->moderator();
        $other = $this->moderator();
        $ticket = $this->ticket(User::factory()->create(), [
            'assigned_to' => $assigned->id,
        ]);

        $this->actingAs($other)
            ->patchJson('/api/moderation/support-tickets/' . $ticket->id . '/status', [
                'status' => 'in_progress',
            ])
            ->assertForbidden();
    }

    public function test_ticket_owner_can_send_message_and_staff_are_notified(): void
    {
        $owner = User::factory()->create();
        $staff = $this->moderator();
        $ticket = $this->ticket($owner, ['assigned_to' => $staff->id]);

        $this->actingAs($owner)
            ->postJson('/api/support/tickets/' . $ticket->id . '/messages', [
                'message' => 'I can provide additional information.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.sender.id', $owner->id);

        $this->assertDatabaseHas('support_ticket_messages', [
            'ticket_id' => $ticket->id,
            'sender_id' => $owner->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $staff->id,
            'type' => 'support_ticket.message',
        ]);
    }

    public function test_assigned_moderator_can_reply_and_ticket_owner_is_notified(): void
    {
        $owner = User::factory()->create();
        $staff = $this->moderator();
        $ticket = $this->ticket($owner, ['assigned_to' => $staff->id]);

        $this->actingAs($staff)
            ->postJson('/api/support/tickets/' . $ticket->id . '/messages', [
                'message' => 'We are investigating your issue.',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'type' => 'support_ticket.message',
        ]);
    }

    public function test_unassigned_moderator_must_claim_ticket_before_replying(): void
    {
        $staff = $this->moderator();
        $ticket = $this->ticket(User::factory()->create());

        $this->actingAs($staff)
            ->postJson('/api/support/tickets/' . $ticket->id . '/messages', [
                'message' => 'We are looking into this.',
            ])
            ->assertForbidden();
    }

    public function test_closed_ticket_cannot_receive_messages(): void
    {
        $owner = User::factory()->create();
        $ticket = $this->ticket($owner, ['status' => 'closed']);

        $this->actingAs($owner)
            ->postJson('/api/support/tickets/' . $ticket->id . '/messages', [
                'message' => 'Another message.',
            ])
            ->assertStatus(409);

        $this->assertDatabaseCount('support_ticket_messages', 0);
    }

    public function test_ticket_messages_are_visible_to_owner_and_support_staff(): void
    {
        $owner = User::factory()->create();
        $staff = $this->moderator();
        $ticket = $this->ticket($owner);

        SupportTicketMessage::create([
            'ticket_id' => $ticket->id,
            'sender_id' => $owner->id,
            'message' => 'Here is more information.',
            'created_at' => now(),
        ]);

        $this->actingAs($owner)
            ->getJson('/api/support/tickets/' . $ticket->id . '/messages')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($staff)
            ->getJson('/api/support/tickets/' . $ticket->id . '/messages')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}