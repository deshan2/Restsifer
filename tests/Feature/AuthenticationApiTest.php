<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_tests_use_an_isolated_sqlite_database(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_user_can_register_with_default_tenant_role(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Test Tenant',
            'email' => 'tenant@example.com',
            'phone' => '+94771234567',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role', 'tenant')
            ->assertJsonPath('user.status', 'active');

        $this->assertDatabaseHas('users', [
            'email' => 'tenant@example.com',
            'phone' => '+94771234567',
            'role' => 'tenant',
        ]);

        $this->assertAuthenticated('web');
    }

    public function test_public_registration_rejects_privileged_roles(): void
    {
        $roles = ['landlord', 'agent'];

        foreach ($roles as $index => $role) {
            $response = $this->postJson('/api/auth/register', [
                'name' => 'Role Escalation Attempt',
                'email' => 'role-test-' . $index . '@example.com',
                'phone' => '+9477111111' . $index,
                'password' => 'SecurePass123!',
                'password_confirmation' => 'SecurePass123!',
                'role' => $role,
            ]);

            $response->assertUnprocessable()
                ->assertJsonValidationErrors(['role']);
        }

        $this->assertDatabaseMissing('users', [
            'email' => 'role-test-0@example.com',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'role-test-1@example.com',
        ]);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest('web');
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Another User',
            'email' => 'existing@example.com',
            'phone' => '+94771234568',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_registration_rejects_duplicate_phone(): void
    {
        User::factory()->create([
            'phone' => '+94771234569',
        ]);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Another User',
            'email' => 'another@example.com',
            'phone' => '+94771234569',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['phone']);
    }

    public function test_registration_is_rate_limited_to_five_requests_per_minute(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/auth/register', [
                'name' => 'Rate Limit User ' . $i,
                'email' => 'rate-limit-' . $i . '@example.com',
                'phone' => '+9477000000' . $i,
                'password' => 'SecurePass123!',
                'password_confirmation' => 'SecurePass123!',
            ])->assertCreated();
        }

        $this->postJson('/api/auth/register', [
            'name' => 'Rate Limit User 6',
            'email' => 'rate-limit-6@example.com',
            'phone' => '+94770000006',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ])->assertStatus(429);

        $this->assertDatabaseCount('users', 5);
    }

    public function test_active_user_can_login_and_access_me_endpoint(): void
    {
        User::factory()->create([
            'email' => 'login@example.com',
            'password_hash' => 'SecurePass123!',
            'status' => 'active',
        ]);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'login@example.com',
            'password' => 'SecurePass123!',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('user.email', 'login@example.com');

        $this->assertAuthenticated('web');

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'login@example.com');
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'inactive@example.com',
            'password_hash' => 'SecurePass123!',
            'status' => 'suspended',
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'inactive@example.com',
            'password' => 'SecurePass123!',
        ]);

        $response->assertUnauthorized();
        $this->assertGuest('web');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web');

        $this->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout successful.');

        $this->assertGuest('web');
    }

    public function test_guest_cannot_access_me_endpoint(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }
}