<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'job_seeker', string $status = 'active'): User
    {
        $user = new User([
            'name' => 'Test User',
            'email' => $role.'@example.com',
            'password' => 'Password123',
        ]);
        $user->role = $role;
        $user->status = $status;
        $user->save();

        return $user;
    }

    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'job_seeker',
        ], $overrides);
    }

    public function test_user_can_register_as_job_seeker(): void
    {
        $this->postJson('/api/auth/register', $this->registrationData())
            ->assertCreated()
            ->assertJsonPath('user.role', 'job_seeker')
            ->assertJsonPath('user.status', 'active')
            ->assertJsonMissingPath('user.password');

        $this->assertDatabaseHas('users', ['email' => 'new@example.com', 'role' => 'job_seeker']);
    }

    public function test_user_can_register_as_employer(): void
    {
        $this->postJson('/api/auth/register', $this->registrationData(['role' => 'employer']))
            ->assertCreated()
            ->assertJsonPath('user.role', 'employer');
    }

    public function test_registration_rejects_admin_role(): void
    {
        $this->postJson('/api/auth/register', $this->registrationData(['role' => 'admin']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        $this->makeUser('job_seeker');

        $this->postJson('/api/auth/register', $this->registrationData(['email' => 'job_seeker@example.com']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_registration_rejects_weak_password(): void
    {
        $this->postJson('/api/auth/register', $this->registrationData([
            'password' => 'short',
            'password_confirmation' => 'short',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_user_can_login_and_receives_token(): void
    {
        $this->makeUser('employer');

        $this->postJson('/api/auth/login', ['email' => 'employer@example.com', 'password' => 'Password123'])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'email', 'role']])
            ->assertJsonPath('token_type', 'Bearer');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->makeUser('employer');

        $this->postJson('/api/auth/login', ['email' => 'employer@example.com', 'password' => 'WrongPass1'])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Invalid email or password.');
    }

    public function test_suspended_user_cannot_login(): void
    {
        $this->makeUser('job_seeker', 'suspended');

        $this->postJson('/api/auth/login', ['email' => 'job_seeker@example.com', 'password' => 'Password123'])
            ->assertStatus(403);
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_me_returns_user_for_valid_token(): void
    {
        $this->makeUser('job_seeker');

        $token = $this->postJson('/api/auth/login', [
            'email' => 'job_seeker@example.com',
            'password' => 'Password123',
        ])->json('token');

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'job_seeker@example.com');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $this->makeUser('job_seeker');

        $token = $this->postJson('/api/auth/login', [
            'email' => 'job_seeker@example.com',
            'password' => 'Password123',
        ])->json('token');

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_role_middleware_allows_only_matching_roles(): void
    {
        Route::middleware(['auth:sanctum', 'role:admin'])
            ->get('/api/_test/admin-only', fn () => response()->json(['ok' => true]));

        Sanctum::actingAs($this->makeUser('employer'));
        $this->getJson('/api/_test/admin-only')->assertStatus(403);

        Sanctum::actingAs($this->makeUser('admin'));
        $this->getJson('/api/_test/admin-only')->assertOk();
    }
}