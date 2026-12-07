<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    private function createNotification(
        User $user,
        array $attributes = []
    ): Notification {
        return Notification::create(array_merge([
            'user_id' => $user->id,
            'type' => 'test.notification',
            'title' => 'Test notification',
            'body' => 'Notification test content',
            'read_at' => null,
            'created_at' => now(),
        ], $attributes));
    }

    public function test_guest_cannot_access_notification_endpoints(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
        $this->getJson('/api/notifications/unread-count')->assertUnauthorized();
        $this->patchJson('/api/notifications/1/read')->assertUnauthorized();
        $this->patchJson('/api/notifications/read-all')->assertUnauthorized();
    }

    public function test_user_can_list_only_their_own_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $ownNotification = $this->createNotification($user);
        $this->createNotification($otherUser, [
            'title' => 'Private notification',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $ownNotification->id)
            ->assertJsonPath('data.0.title', 'Test notification');

        $response->assertJsonMissing([
            'title' => 'Private notification',
        ]);

        $response->assertJsonMissingPath('data.0.user_id');
    }

    public function test_notifications_are_returned_newest_first(): void
    {
        $user = User::factory()->create();

        $older = $this->createNotification($user, [
            'title' => 'Older notification',
            'created_at' => now()->subDay(),
        ]);

        $newer = $this->createNotification($user, [
            'title' => 'Newer notification',
            'created_at' => now(),
        ]);

        $this->actingAs($user)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_notification_list_is_paginated(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 25; $i++) {
            $this->createNotification($user, [
                'title' => 'Notification ' . $i,
                'created_at' => now()->addSeconds($i),
            ]);
        }

        $this->actingAs($user)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('per_page', 20)
            ->assertJsonPath('total', 25)
            ->assertJsonCount(20, 'data');
    }

    public function test_user_can_get_unread_notification_count(): void
    {
        $user = User::factory()->create();

        $this->createNotification($user);
        $this->createNotification($user);
        $this->createNotification($user, [
            'read_at' => now(),
        ]);

        $this->createNotification(User::factory()->create());

        $this->actingAs($user)
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 2);
    }

    public function test_user_can_mark_own_notification_as_read(): void
    {
        $user = User::factory()->create();
        $notification = $this->createNotification($user);

        $this->actingAs($user)
            ->patchJson('/api/notifications/' . $notification->id . '/read')
            ->assertOk()
            ->assertJsonPath('data.id', $notification->id)
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'read_at'],
            ]);

        $this->assertDatabaseMissing('notifications', [
            'id' => $notification->id,
            'read_at' => null,
        ]);
    }

    public function test_marking_an_already_read_notification_is_idempotent(): void
    {
        $user = User::factory()->create();
        $notification = $this->createNotification($user, [
            'read_at' => now()->subHour(),
        ]);

        $originalReadAt = $notification->read_at->toDateTimeString();

        $this->actingAs($user)
            ->patchJson('/api/notifications/' . $notification->id . '/read')
            ->assertOk();

        $this->assertSame(
            $originalReadAt,
            $notification->fresh()->read_at->toDateTimeString()
        );
    }

    public function test_user_cannot_read_another_users_notification(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $notification = $this->createNotification($otherUser);

        $this->actingAs($user)
            ->patchJson('/api/notifications/' . $notification->id . '/read')
            ->assertNotFound();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'read_at' => null,
        ]);
    }

    public function test_user_can_mark_all_own_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $first = $this->createNotification($user);
        $second = $this->createNotification($user);
        $alreadyRead = $this->createNotification($user, [
            'read_at' => now()->subHour(),
        ]);
        $otherNotification = $this->createNotification($otherUser);

        $this->actingAs($user)
            ->patchJson('/api/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('updated_count', 2);

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNotNull($second->fresh()->read_at);
        $this->assertNotNull($alreadyRead->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_unread_count_becomes_zero_after_marking_all_read(): void
    {
        $user = User::factory()->create();

        $this->createNotification($user);
        $this->createNotification($user);

        $this->actingAs($user)
            ->patchJson('/api/notifications/read-all')
            ->assertOk();

        $this->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }
}