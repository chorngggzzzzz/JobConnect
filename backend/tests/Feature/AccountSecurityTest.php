<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(bool $verified = true, string $status = 'active'): User
    {
        $user = new User([
            'name' => 'Test User',
            'email' => 'user@example.com',
            'password' => 'Password123',
        ]);
        $user->role = 'job_seeker';
        $user->status = $status;
        $user->email_verified_at = $verified ? now() : null;
        $user->save();

        return $user;
    }

    private function login(string $device = 'web'): string
    {
        return $this->postJson('/api/auth/login', [
            'email' => 'user@example.com',
            'password' => 'Password123',
            'device_name' => $device,
        ])->json('data.token');
    }

    // ---- Password reset ----

    public function test_forgot_password_sends_a_reset_notification(): void
    {
        Notification::fake();
        $user = $this->makeUser();

        $this->postJson('/api/auth/forgot-password', ['email' => 'user@example.com'])
            ->assertOk();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_forgot_password_does_not_reveal_unknown_emails(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/forgot-password', ['email' => 'nobody@example.com'])
            ->assertOk()
            ->assertJsonPath('message', 'If that email address is registered, a password reset link has been sent.');

        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_a_valid_token_and_old_tokens_are_revoked(): void
    {
        $user = $this->makeUser();
        $oldToken = $this->login();
        $resetToken = Password::createToken($user);

        $this->postJson('/api/auth/reset-password', [
            'token' => $resetToken,
            'email' => 'user@example.com',
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ])->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => 'Password123'])
            ->assertStatus(401);
        $this->postJson('/api/auth/login', ['email' => 'user@example.com', 'password' => 'NewPassword456'])
            ->assertOk();

        $this->withToken($oldToken)->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_reset_fails_with_an_invalid_token(): void
    {
        $this->makeUser();

        $this->postJson('/api/auth/reset-password', [
            'token' => 'not-a-real-token',
            'email' => 'user@example.com',
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_reset_rejects_a_weak_password(): void
    {
        $user = $this->makeUser();

        $this->postJson('/api/auth/reset-password', [
            'token' => Password::createToken($user),
            'email' => 'user@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    // ---- Email verification ----

    public function test_verification_link_marks_the_email_as_verified(): void
    {
        $user = $this->makeUser(false);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->get($url)->assertRedirectContains('/login?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_unsigned_verification_link_is_rejected(): void
    {
        $user = $this->makeUser(false);

        $this->get('/api/auth/email/verify/'.$user->id.'/'.sha1($user->email))
            ->assertRedirectContains('status=invalid');

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_link_with_wrong_hash_is_rejected(): void
    {
        $user = $this->makeUser(false);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1('someone-else@example.com'),
        ]);

        $this->get($url)->assertRedirectContains('status=invalid');

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_email_can_be_resent(): void
    {
        Notification::fake();
        $user = $this->makeUser(false);
        $token = $this->login();

        $this->withToken($token)->postJson('/api/auth/email/verification-notification')->assertOk();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    // ---- Token management ----

    public function test_user_can_list_tokens_and_current_one_is_marked(): void
    {
        $this->makeUser();
        $first = $this->login('laptop');
        $this->login('phone');

        $response = $this->withToken($first)->getJson('/api/auth/tokens')->assertOk();

        $tokens = $response->json('data.tokens');
        $this->assertCount(2, $tokens);
        $this->assertCount(1, array_filter($tokens, fn ($t) => $t['is_current']));
        $this->assertArrayNotHasKey('token', $tokens[0]);
    }

    public function test_user_can_revoke_another_token(): void
    {
        $this->makeUser();
        $laptop = $this->login('laptop');
        $this->login('phone');

        $phoneId = $this->withToken($laptop)->getJson('/api/auth/tokens')
            ->json('data.tokens.0.id');

        $this->withToken($laptop)->deleteJson('/api/auth/tokens/'.$phoneId)->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_user_cannot_revoke_someone_elses_token(): void
    {
        $this->makeUser();
        $mine = $this->login();

        $other = new User(['name' => 'Other', 'email' => 'other@example.com', 'password' => 'Password123']);
        $other->role = 'employer';
        $other->save();
        $otherToken = $other->createToken('web');

        $this->withToken($mine)->deleteJson('/api/auth/tokens/'.$otherToken->accessToken->id)
            ->assertStatus(404);

        $this->assertDatabaseCount('personal_access_tokens', 2);
    }

    public function test_logout_all_revokes_every_token(): void
    {
        $this->makeUser();
        $token = $this->login('laptop');
        $this->login('phone');

        $this->withToken($token)->postJson('/api/auth/logout-all')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    // ---- Suspension and error format ----

    public function test_suspending_a_user_blocks_their_existing_token(): void
    {
        $user = $this->makeUser();
        $token = $this->login();

        $user->status = 'suspended';
        $user->save();

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertStatus(403)
            ->assertJsonPath('message', 'Your account has been suspended. Please contact support.');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_unknown_api_route_returns_consistent_json(): void
    {
        $this->getJson('/api/does-not-exist')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);
    }
}