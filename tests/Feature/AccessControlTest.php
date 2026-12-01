<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public static function adminOnly(): array
    {
        return array_map(fn ($u) => [$u], [
            '/api/v1/admin/dashboard', '/api/v1/admin/editions', '/api/v1/admin/candidates', '/api/v1/admin/messages',
            '/api/v1/admin/newsletter', '/api/v1/admin/settings', '/api/v1/admin/users',
        ]);
    }

    public static function staff(): array
    {
        return array_map(fn ($u) => [$u], [
            '/api/v1/admin/cultural-contents', '/api/v1/admin/media', '/api/v1/admin/announcements',
            '/api/v1/admin/memories', '/api/v1/admin/discussions', '/api/v1/admin/reports',
        ]);
    }

    #[DataProvider('adminOnly')]
    public function test_admin_only_routes_are_protected(string $uri): void
    {
        $this->getJson($uri)->assertUnauthorized();

        $this->asMember();
        $this->getJson($uri)->assertForbidden()->assertJsonPath('success', false);

        $this->asEditor();
        $this->getJson($uri)->assertForbidden();

        $this->asAdmin();
        $this->getJson($uri)->assertOk();
    }

    #[DataProvider('staff')]
    public function test_staff_routes_allow_editors_but_not_members(string $uri): void
    {
        $this->getJson($uri)->assertUnauthorized();

        $this->asMember();
        $this->getJson($uri)->assertForbidden();

        $this->asEditor();
        $this->getJson($uri)->assertOk();
    }

    public function test_suspended_account_is_blocked_even_with_a_valid_token(): void
    {
        Sanctum::actingAs(User::factory()->suspended()->create());

        $this->getJson('/api/v1/auth/me')->assertForbidden();
    }

    public function test_visitors_cannot_modify_anything(): void
    {
        $this->postJson('/api/v1/discussions', ['title' => 'Un titre', 'content' => 'Un contenu assez long.'])->assertUnauthorized();
        $this->putJson('/api/v1/discussions/1', [])->assertUnauthorized();
        $this->deleteJson('/api/v1/discussions/1')->assertUnauthorized();
        $this->postJson('/api/v1/memories', ['title' => 'x'])->assertUnauthorized();
        $this->postJson('/api/v1/admin/editions', [])->assertUnauthorized();
    }

    public function test_unknown_routes_and_methods_return_json_errors(): void
    {
        $this->getJson('/api/v1/nope')->assertNotFound()->assertJsonPath('success', false);
        $this->deleteJson('/api/v1/editions')->assertStatus(405)->assertJsonPath('success', false);
    }

    public function test_health_endpoint_is_public(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('data.database', 'ok');
    }
}
