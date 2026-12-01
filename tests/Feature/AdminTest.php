<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\ContactMessage;
use App\Models\CulturalContent;
use App\Models\Discussion;
use App\Models\Edition;
use App\Models\Media;
use App\Models\Memory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_dashboard_statistics_come_from_the_database(): void
    {
        $edition = Edition::factory()->create();
        Candidate::factory()->count(2)->create(['edition_id' => $edition->id]);
        Candidate::factory()->approved()->create(['edition_id' => $edition->id]);
        ContactMessage::factory()->count(2)->create();
        ContactMessage::factory()->create(['status' => 'read', 'read_at' => now()]);
        Media::factory()->published()->count(2)->create();
        Media::factory()->create(['source' => 'memory']);
        Discussion::factory()->count(2)->create();
        Memory::factory()->create();
        User::factory()->count(3)->create();
        $this->asAdmin();

        $res = $this->getJson('/api/v1/admin/dashboard')->assertOk();

        $res->assertJsonPath('data.stats.total_candidates', 3)
            ->assertJsonPath('data.stats.pending_candidates', 2)
            ->assertJsonPath('data.stats.unread_messages', 2)
            ->assertJsonPath('data.stats.media', 2)
            ->assertJsonPath('data.stats.discussions', 2)
            ->assertJsonPath('data.stats.pending_memories', 1)
            ->assertJsonPath('data.stats.members', User::where('role', 'member')->count())
            ->assertJsonPath('data.visits_this_month.available', false)
            ->assertJsonCount(3, 'data.latest_candidates')->assertJsonCount(3, 'data.latest_messages');
    }

    public function test_public_settings_expose_only_public_keys(): void
    {
        $this->asAdmin();
        $this->putJson('/api/v1/admin/settings', ['settings' => ['committee_phone' => '+228 90 00 00 00', 'current_edition_id' => 1]])->assertOk();

        $res = $this->getJson('/api/v1/settings/public')->assertOk();
        $res->assertJsonPath('data.committee_phone', '+228 90 00 00 00')->assertJsonMissingPath('data.current_edition_id');
    }

    public function test_settings_update_validates_keys_and_types(): void
    {
        $this->asAdmin();

        $this->putJson('/api/v1/admin/settings', ['settings' => ['inconnu_cle' => 'x']])->assertStatus(422);
        $this->putJson('/api/v1/admin/settings', ['settings' => ['committee_email' => 'pas-un-email']])->assertStatus(422);
        $this->putJson('/api/v1/admin/settings', ['settings' => ['tem_aliya_kozoh_registrations_open' => false]])->assertOk()
            ->assertJsonPath('data.settings.tem_aliya_kozoh_registrations_open', false);
        $this->putJson('/api/v1/admin/settings', [])->assertStatus(422);
    }

    public function test_only_admins_change_settings(): void
    {
        $this->putJson('/api/v1/admin/settings', ['settings' => ['site_name' => 'X']])->assertUnauthorized();
        $this->asEditor();
        $this->putJson('/api/v1/admin/settings', ['settings' => ['site_name' => 'X']])->assertForbidden();
    }

    public function test_admin_manages_user_accounts(): void
    {
        $admin = $this->asAdmin();

        $this->postJson('/api/v1/admin/users', ['name' => 'Éditeur Test', 'email' => 'ed@b.test', 'password' => 'Password123', 'role' => 'editor'])
            ->assertCreated()->assertJsonPath('data.role', 'editor')->assertJsonMissingPath('data.password');
        $this->postJson('/api/v1/admin/users', ['name' => 'X Y Z', 'email' => 'x@b.test', 'password' => 'Password123', 'role' => 'superadmin'])->assertStatus(422);

        $member = User::factory()->create();
        $member->createToken('t');
        $this->putJson("/api/v1/admin/users/{$member->id}", ['status' => 'suspended'])->assertOk()->assertJsonPath('data.status', 'suspended');
        $this->assertSame(0, $member->tokens()->count()); // sessions révoquées

        $this->putJson("/api/v1/admin/users/{$admin->id}", ['role' => 'member'])->assertForbidden(); // pas d'auto-rétrogradation
        $this->getJson('/api/v1/admin/users?role=editor')->assertJsonCount(1, 'data');
    }

    public function test_admin_can_delete_another_user_but_not_their_own_account(): void
    {
        $this->deleteJson('/api/v1/admin/users/1')->assertUnauthorized();

        $this->asEditor();
        $forbiddenTarget = User::factory()->create();
        $this->deleteJson("/api/v1/admin/users/{$forbiddenTarget->id}")->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $forbiddenTarget->id]);

        $admin = $this->asAdmin();
        $target = User::factory()->create();
        $target->createToken('test');

        $this->deleteJson("/api/v1/admin/users/{$target->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Utilisateur supprimé avec succès.')
            ->assertJsonPath('data', null);

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $target->id]);

        $this->deleteJson("/api/v1/admin/users/{$target->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Utilisateur supprimé avec succès.');

        $this->deleteJson("/api/v1/admin/users/{$admin->id}")
            ->assertForbidden()
            ->assertJsonPath('success', false);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_editor_creates_slugged_drafts_and_html_is_stripped(): void
    {
        $this->asEditor();
        $body = ['title' => 'Le Gadao', 'category' => 'gadao', 'content' => '<script>alert(1)</script>Texte fourni par le comité'];

        $first = $this->postJson('/api/v1/admin/cultural-contents', $body)->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.slug', 'le-gadao');
        $this->postJson('/api/v1/admin/cultural-contents', $body)->assertJsonPath('data.slug', 'le-gadao-2');
        $this->assertStringNotContainsString('<script', CulturalContent::find($first->json('data.id'))->content);
        $this->postJson('/api/v1/admin/cultural-contents', ['title' => 'X', 'category' => 'inconnue'])->assertStatus(422)->assertJsonValidationErrors('category');
    }

    public function test_publication_workflow_controls_public_visibility(): void
    {
        $this->asEditor();
        $id = $this->postJson('/api/v1/admin/cultural-contents', ['title' => 'Le Kosso', 'category' => 'kosso'])->json('data.id');

        $this->getJson('/api/v1/cultural-contents')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/cultural-contents/le-kosso')->assertNotFound();

        $this->postJson("/api/v1/admin/cultural-contents/$id/publish")->assertOk()->assertJsonPath('data.status', 'published');
        $this->getJson('/api/v1/cultural-contents?category=kosso')->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.content');
        $this->getJson('/api/v1/cultural-contents/le-kosso')->assertOk()->assertJsonStructure(['data' => ['content']]);

        $this->postJson("/api/v1/admin/cultural-contents/$id/unpublish")->assertOk();
        $this->getJson('/api/v1/cultural-contents/le-kosso')->assertNotFound();
    }

    public function test_editors_delete_only_their_own_contents_and_covers_are_served_when_published(): void
    {
        Storage::fake('local');
        $other = CulturalContent::factory()->create();
        $editor = $this->asEditor();
        $mine = CulturalContent::factory()->create(['author_id' => $editor->id]);

        $this->deleteJson("/api/v1/admin/cultural-contents/{$other->id}")->assertForbidden();
        $this->deleteJson("/api/v1/admin/cultural-contents/{$mine->id}")->assertNoContent();
        $this->assertSoftDeleted('cultural_contents', ['id' => $mine->id]);

        $id = $this->postFiles('/api/v1/admin/cultural-contents', ['title' => 'Tenues', 'category' => 'tenues', 'cover_image' => UploadedFile::fake()->image('c.jpg')])->assertCreated()->json('data.id');
        $slug = CulturalContent::find($id)->slug;
        $this->get("/api/v1/cultural-contents/$slug/cover")->assertNotFound(); // brouillon
        $this->postJson("/api/v1/admin/cultural-contents/$id/publish")->assertOk();
        $this->get("/api/v1/cultural-contents/$slug/cover")->assertOk();

        $this->asAdmin();
        $this->deleteJson("/api/v1/admin/cultural-contents/{$other->id}")->assertNoContent();
    }
}
