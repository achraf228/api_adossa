<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private function registerPayload(array $o = []): array
    {
        return array_merge(['name' => 'Ama Test', 'email' => 'AMA@Example.com', 'password' => 'Password123', 'password_confirmation' => 'Password123'], $o);
    }

    public function test_register_creates_a_member_and_returns_a_token(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registerPayload())
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', 'member')
            ->assertJsonPath('data.user.email', 'ama@example.com')
            ->assertJsonStructure(['data' => ['token', 'token_type', 'user' => ['id', 'name', 'email']]])
            ->assertJsonMissingPath('data.user.password');

        $this->assertDatabaseHas('users', ['email' => 'ama@example.com', 'role' => 'member', 'status' => 'active']);
        $this->assertNotSame('Password123', User::first()->password);
    }

    public function test_register_cannot_set_role_or_status(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registerPayload(['role' => 'admin', 'status' => 'inactive']))->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'ama@example.com', 'role' => 'member', 'status' => 'active']);
    }

    public function test_register_validation_errors_use_the_standard_format(): void
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'A'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_register_rejects_duplicate_email_and_weak_password(): void
    {
        User::factory()->create(['email' => 'ama@example.com']);

        $this->postJson('/api/v1/auth/register', $this->registerPayload())->assertJsonValidationErrors('email');
        $this->postJson('/api/v1/auth/register', $this->registerPayload(['email' => 'x@y.test', 'password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh']))
            ->assertJsonValidationErrors('password');
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registerPayload(['website' => 'http://spam.test']))->assertStatus(422)->assertJsonValidationErrors('website');
    }

    public function test_login_success_and_failure(): void
    {
        User::factory()->create(['email' => 'a@b.test']);

        $this->postJson('/api/v1/auth/login', ['email' => 'a@b.test', 'password' => 'Password123'])
            ->assertOk()->assertJsonStructure(['data' => ['token', 'user']]);
        $this->postJson('/api/v1/auth/login', ['email' => 'a@b.test', 'password' => 'mauvais'])
            ->assertStatus(401)->assertJsonPath('success', false);
        $this->postJson('/api/v1/auth/login', ['email' => 'inconnu@b.test', 'password' => 'Password123'])->assertStatus(401);
    }

    public function test_suspended_or_inactive_accounts_cannot_log_in(): void
    {
        User::factory()->suspended()->create(['email' => 's@b.test']);

        $this->postJson('/api/v1/auth/login', ['email' => 's@b.test', 'password' => 'Password123'])->assertForbidden();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'x@y.test', 'password' => 'nope'])->assertStatus(401);
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'x@y.test', 'password' => 'nope'])->assertStatus(429)->assertJsonPath('success', false);
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('success', false);

        $user = $this->asMember();
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.id', $user->id)->assertJsonMissingPath('data.password');
    }

    public function test_logout_revokes_the_token(): void
    {
        User::factory()->create(['email' => 'a@b.test']);
        $token = $this->postJson('/api/v1/auth/login', ['email' => 'a@b.test', 'password' => 'Password123'])->json('data.token');
        $this->assertSame(1, PersonalAccessToken::count());

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_profile_update_cannot_change_role(): void
    {
        $user = $this->asMember();

        $this->putJson('/api/v1/auth/profile', ['name' => 'Nouveau Nom', 'role' => 'admin', 'status' => 'active'])
            ->assertOk()->assertJsonPath('data.name', 'Nouveau Nom')->assertJsonPath('data.role', 'member');

        $this->assertSame('member', $user->fresh()->role->value);
    }

    public function test_password_change_requires_current_password(): void
    {
        $this->asMember();
        $body = ['password' => 'NewPassword9', 'password_confirmation' => 'NewPassword9'];

        $this->putJson('/api/v1/auth/password', $body + ['current_password' => 'faux'])->assertStatus(422)->assertJsonValidationErrors('current_password');
        $this->putJson('/api/v1/auth/password', $body + ['current_password' => 'Password123'])->assertOk();
    }

    public function test_forgot_and_reset_password_flow(): void
    {
        Notification::fake();
        config(['adossa.mail_enabled' => true]);
        $user = User::factory()->create(['email' => 'a@b.test']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'a@b.test'])->assertOk();
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->postJson('/api/v1/auth/reset-password', ['email' => 'a@b.test', 'token' => 'faux', 'password' => 'NewPassword9', 'password_confirmation' => 'NewPassword9'])->assertStatus(422);
        $this->postJson('/api/v1/auth/reset-password', ['email' => 'a@b.test', 'token' => $token, 'password' => 'NewPassword9', 'password_confirmation' => 'NewPassword9'])->assertOk();
        $this->postJson('/api/v1/auth/login', ['email' => 'a@b.test', 'password' => 'NewPassword9'])->assertOk();
    }

    public function test_forgot_password_is_honest_when_mail_is_not_configured(): void
    {
        config(['adossa.mail_enabled' => false]);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'a@b.test'])->assertStatus(503)->assertJsonPath('success', false);
    }

    public function test_forgot_password_does_not_reveal_unknown_emails(): void
    {
        Notification::fake();
        config(['adossa.mail_enabled' => true]);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'inconnu@b.test'])->assertOk();
        Notification::assertNothingSent();
    }
}
