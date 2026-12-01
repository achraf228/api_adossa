<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_admin_with_a_masked_password_prompt(): void
    {
        $password = Str::random(12).'A1';

        $this->artisan('admin:create', [
            'email' => 'ADMIN@example.test',
            'name' => 'Admin Example',
        ])
            ->expectsQuestion('Mot de passe (8 caractères minimum, avec lettres et chiffres)', $password)
            ->assertExitCode(0);

        $user = User::query()->firstOrFail();
        $this->assertSame('admin@example.test', $user->email);
        $this->assertTrue($user->isAdmin());
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_it_accepts_a_password_option(): void
    {
        $password = Str::random(12).'A1';

        $this->artisan('admin:create', [
            'email' => 'admin@example.test',
            'name' => 'Admin Example',
            '--password' => $password,
        ])->assertExitCode(0);

        $this->assertTrue(Hash::check($password, User::query()->firstOrFail()->password));
    }

    public function test_it_refuses_an_existing_email_without_prompting_for_a_password(): void
    {
        User::factory()->create(['email' => 'admin@example.test']);

        $this->artisan('admin:create', [
            'email' => 'ADMIN@example.test',
            'name' => 'Admin Example',
        ])->assertExitCode(1);

        $this->assertSame(1, User::query()->count());
    }
}
