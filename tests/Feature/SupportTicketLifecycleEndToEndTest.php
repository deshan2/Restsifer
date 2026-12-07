<?php

namespace Tests\Feature;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportTicketLifecycleEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'SecurePass123!';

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

    public function test_user_support_ticket_assignment_conversation_and_resolution_lifecycle(): void
    {
        $user = $this->createUser(
            'Support Lifecycle User',
            'support-lifecycle-user@example.com',
            'tenant'
        );

        $moderator = $this->createUser(
            'Support Lifecycle Moderator',
            'support-lifecycle-moderator@example.com',
            'support_moderator'
        );

        // 1. User logs in and creates a support ticket.
        $this->login($user);

        $subject = 'Unable to update my property profile';
        $description = 'I cannot update the contact information on my account.';

        $createResponse = $this->postJson('/api/support/tickets', [
            'subject' => $subject,
            'category' => 'account',
            'description' => $description,
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.subject', $subject)
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.assignee', null);

        $ticketId = (int) $createResponse->json('data.id');

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticketId,
            'user_id' => $user->id,
            'subject' => $subject,
            'status' => 'open',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id,
            'action' => 'support_ticket.created',
            'entity_type' => 'support_ticket',
            'entity_id' => $ticketId,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $moderator->id,
            'type' => 'support_ticket.created',
        ]);

        // 2. User can see their own ticket.
        $this->getJson('/api/support/tickets')
            ->assertOk()
            ->assertJsonPath('data.0.id', $ticketId)
            ->assertJsonPath('data.0.status', 'open');

        // 3. Moderator logs in and claims the ticket.
        $this->logout();
        $this->login($moderator);

        $this->getJson('/api/moderation/support-tickets')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $ticketId,
                'status' => 'open',
            ]);

        $this->patchJson(
            '/api/moderation/support-tickets/' . $ticketId . '/assign'
        )->assertOk()
            ->assertJsonPath('data.id', $ticketId)
            ->assertJsonPath('data.assignee.id', $moderator->id);

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticketId,
            'assigned_to' => $moderator->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'support_ticket.assigned',
            'entity_type' => 'support_ticket',
            'entity_id' => $ticketId,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $moderator->id,
            'type' => 'support_ticket.assigned',
        ]);

        // 4. Moderator moves ticket to in_progress.
        $this->patchJson(
            '/api/moderation/support-tickets/' . $ticketId . '/status',
            ['status' => 'in_progress']
        )->assertOk()
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.assignee.id', $moderator->id);

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticketId,
            'status' => 'in_progress',
            'assigned_to' => $moderator->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'support_ticket.in_progress',
            'entity_id' => $ticketId,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'support_ticket.in_progress',
        ]);

        // 5. User sends an additional message.
        $this->logout();
        $this->login($user);

        $userMessage = 'I can provide more details about this problem.';

        $this->postJson(
            '/api/support/tickets/' . $ticketId . '/messages',
            ['message' => $userMessage]
        )->assertCreated()
            ->assertJsonPath('data.message', $userMessage)
            ->assertJsonPath('data.sender.id', $user->id);

        $this->assertDatabaseHas('support_ticket_messages', [
            'ticket_id' => $ticketId,
            'sender_id' => $user->id,
            'message' => $userMessage,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $moderator->id,
            'type' => 'support_ticket.message',
        ]);

        // 6. Moderator replies to the user.
        $this->logout();
        $this->login($moderator);

        $staffMessage = 'We are investigating your account issue.';

        $this->postJson(
            '/api/support/tickets/' . $ticketId . '/messages',
            ['message' => $staffMessage]
        )->assertCreated()
            ->assertJsonPath('data.message', $staffMessage)
            ->assertJsonPath('data.sender.id', $moderator->id);

        $this->assertDatabaseHas('support_ticket_messages', [
            'ticket_id' => $ticketId,
            'sender_id' => $moderator->id,
            'message' => $staffMessage,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'support_ticket.message',
        ]);

        // 7. Moderator resolves the ticket.
        $this->patchJson(
            '/api/moderation/support-tickets/' . $ticketId . '/status',
            ['status' => 'resolved']
        )->assertOk()
            ->assertJsonPath('data.status', 'resolved');

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticketId,
            'status' => 'resolved',
            'assigned_to' => $moderator->id,
        ]);

        $this->assertNotNull(
            SupportTicket::findOrFail($ticketId)->resolved_at
        );

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'support_ticket.resolved',
            'entity_type' => 'support_ticket',
            'entity_id' => $ticketId,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'support_ticket.resolved',
        ]);

        // 8. User logs in and verifies the final ticket and conversation.
        $this->logout();
        $this->login($user);

        $this->getJson('/api/support/tickets/' . $ticketId)
            ->assertOk()
            ->assertJsonPath('data.id', $ticketId)
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.assignee.id', $moderator->id);

        $this->getJson('/api/support/tickets/' . $ticketId . '/messages')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['message' => $userMessage])
            ->assertJsonFragment(['message' => $staffMessage]);

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonFragment([
                'type' => 'support_ticket.in_progress',
            ])
            ->assertJsonFragment([
                'type' => 'support_ticket.message',
            ])
            ->assertJsonFragment([
                'type' => 'support_ticket.resolved',
            ]);

        $this->assertSame(
            'resolved',
            SupportTicket::findOrFail($ticketId)->status
        );
    }

    public function test_guest_unrelated_user_and_unassigned_moderator_are_restricted(): void
    {
        $owner = $this->createUser(
            'Private Ticket Owner',
            'private-ticket-owner@example.com',
            'tenant'
        );

        $anotherUser = $this->createUser(
            'Unrelated Ticket User',
            'unrelated-ticket-user@example.com',
            'tenant'
        );

        $assignedModerator = $this->createUser(
            'Assigned Support Moderator',
            'assigned-support-moderator@example.com',
            'support_moderator'
        );

        $unassignedModerator = $this->createUser(
            'Unassigned Support Moderator',
            'unassigned-support-moderator@example.com',
            'support_moderator'
        );

        $ticket = SupportTicket::create([
            'user_id' => $owner->id,
            'subject' => 'Private support issue',
            'description' => 'This is a private support ticket for access testing.',
            'category' => 'account',
            'status' => 'open',
            'assigned_to' => $assignedModerator->id,
        ]);

        // Guest cannot access ticket endpoints.
        $this->getJson('/api/support/tickets')->assertUnauthorized();

        $this->getJson('/api/support/tickets/' . $ticket->id)
            ->assertUnauthorized();

        $this->postJson(
            '/api/support/tickets/' . $ticket->id . '/messages',
            ['message' => 'Guest attempt']
        )->assertUnauthorized();

        // Another user cannot access the owner's ticket or conversation.
        $this->login($anotherUser);

        $this->getJson('/api/support/tickets')
            ->assertOk()
            ->assertJsonPath('data', []);

        $this->getJson('/api/support/tickets/' . $ticket->id)
            ->assertForbidden();

        $this->getJson('/api/support/tickets/' . $ticket->id . '/messages')
            ->assertForbidden();

        $this->postJson(
            '/api/support/tickets/' . $ticket->id . '/messages',
            ['message' => 'Unauthorized message attempt']
        )->assertForbidden();

        $this->logout();

        // Unassigned moderator cannot reply to another moderator's ticket.
        $this->login($unassignedModerator);

        $this->postJson(
            '/api/support/tickets/' . $ticket->id . '/messages',
            ['message' => 'Unassigned moderator reply attempt']
        )->assertForbidden();

        $this->assertDatabaseHas('support_tickets', [
            'id' => $ticket->id,
            'user_id' => $owner->id,
            'assigned_to' => $assignedModerator->id,
            'status' => 'open',
        ]);

        $this->assertDatabaseCount('support_ticket_messages', 0);

        $this->assertDatabaseMissing('audit_logs', [
            'actor_id' => $anotherUser->id,
            'entity_type' => 'support_ticket',
            'entity_id' => $ticket->id,
        ]);
    }
}