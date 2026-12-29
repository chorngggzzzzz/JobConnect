<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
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

    private function loginToken(string $email): string
    {
        return $this->postJson('/api/auth/login', [
            'email' => $email,
            'password' => 'Password123',
        ])->json('data.token');
    }

    public function test_user_can_register_as_job_seeker_and_gets_verification_email(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/register', $this->registrationData())
            ->assertCreated()
            ->assertJsonPath('data.user.role', 'job_seeker')
            ->assertJsonPath('data.user.status', 'active')
            ->assertJsonPath('data.user.email_verified', false)
            ->assertJsonMissingPath('data.user.password');

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertNotSame('Password123', $user->password);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_user_can_register_as_employer(): void
    {
        $this->postJson('/api/auth/register', $this->registrationData(['role' => 'employer']))
            ->assertCreated()
            ->assertJsonPath('data.user.role', 'employer');
    }

    public function test_registration_rejects_admin_role(): void
    {
        $this->postJson('/api/auth/register', $this->registrationData(['role' => 'admin']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_registration_ignores_status_and_verification_fields(): void
    {
        $this->postJson('/api/auth/register', $this->registrationData([
            'status' => 'suspended',
            'email_verified_at' => now()->toDateTimeString(),
        ]))->assertCreated();

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame('active', $user->status);
        $this->assertNull($user->email_verified_at);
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
            ->assertJsonStructure([
                'message',
                'data' => ['token', 'token_type', 'expires_at', 'user' => ['id', 'email', 'role']],
            ])
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.user.password');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->makeUser('employer');

        $this->postJson('/api/auth/login', ['email' => 'employer@example.com', 'password' => 'WrongPass1'])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Invalid email or password.');
    }

    public function test_login_gives_the_same_error_for_unknown_email(): void
    {
        $this->postJson('/api/auth/login', ['email' => 'nobody@example.com', 'password' => 'Password123'])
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
        $this->getJson('/api/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_me_returns_user_for_valid_token(): void
    {
        $this->makeUser('job_seeker');
        $token = $this->loginToken('job_seeker@example.com');

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'job_seeker@example.com')
            ->assertJsonMissingPath('data.user.password');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $this->makeUser('job_seeker');
        $token = $this->loginToken('job_seeker@example.com');

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_role_middleware_allows_only_matching_roles(): void
    {
        Route::middleware(['auth:sanctum', 'active', 'role:admin'])
            ->get('/api/_test/admin-only', fn () => response()->json(['message' => 'ok']));

        $this->makeUser('employer');
        $this->makeUser('admin');

        $employerToken = $this->loginToken('employer@example.com');

        $this->withToken($employerToken)
            ->getJson('/api/_test/admin-only')
            ->assertStatus(403)
            ->assertJsonPath('message', 'You do not have permission to perform this action.');

        // Clear the previous employer's Authorization header.
        $this->flushHeaders();

        // Reset cached authentication guards between test requests.
        $this->app['auth']->forgetGuards();

        $adminToken = $this->loginToken('admin@example.com');

        $this->flushHeaders();

        $this->withToken($adminToken)
            ->getJson('/api/_test/admin-only')
            ->assertOk();
    }
}