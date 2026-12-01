<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\DiscussionReply;
use App\Models\Media;
use App\Models\Memory;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_members_create_discussions_and_visitors_read_them(): void
    {
        $member = $this->asMember();

        $this->postJson('/api/v1/discussions', ['title' => 'Organiser le voyage', 'content' => 'Qui souhaite partager un transport ?'])
            ->assertCreated()->assertJsonPath('data.status', 'published')->assertJsonPath('data.author.id', $member->id)->assertJsonMissingPath('data.author.email');

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/discussions')->assertOk()->assertJsonCount(1, 'data')->assertJsonStructure(['meta' => ['total', 'per_page']]);
    }

    public function test_discussion_validation_and_html_is_stripped(): void
    {
        $this->asMember();

        $this->postJson('/api/v1/discussions', ['title' => 'ab', 'content' => 'court'])->assertStatus(422)->assertJsonValidationErrors(['title', 'content']);
        $this->postJson('/api/v1/discussions', ['title' => 'Titre valide', 'content' => '<script>alert(1)</script>Bonjour tout le monde'])->assertCreated();

        $this->assertStringNotContainsString('<script', Discussion::first()->content);
    }

    public function test_replies_and_ownership_rules(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $discussion = Discussion::factory()->create(['user_id' => $author->id]);

        \Laravel\Sanctum\Sanctum::actingAs($other);
        $replyId = $this->postJson("/api/v1/discussions/{$discussion->id}/replies", ['content' => 'Une réponse'])->assertCreated()->json('data.id');
        $this->getJson("/api/v1/discussions/{$discussion->id}/replies")->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/discussions/{$discussion->id}")->assertJsonPath('data.replies_count', 1);

        // L'autre membre ne peut pas modifier la discussion de l'auteur, mais peut modifier sa propre réponse.
        $this->putJson("/api/v1/discussions/{$discussion->id}", ['title' => 'Piratage'])->assertForbidden();
        $this->putJson("/api/v1/discussions/{$discussion->id}/replies/$replyId", ['content' => 'Réponse modifiée'])->assertOk();

        // L'auteur ne peut plus supprimer sa discussion une fois que quelqu'un d'autre a répondu.
        \Laravel\Sanctum\Sanctum::actingAs($author);
        $this->putJson("/api/v1/discussions/{$discussion->id}/replies/$replyId", ['content' => 'x y'])->assertForbidden();
        $this->deleteJson("/api/v1/discussions/{$discussion->id}")->assertForbidden();

        $alone = Discussion::factory()->create(['user_id' => $author->id]);
        $this->deleteJson("/api/v1/discussions/{$alone->id}")->assertNoContent();
        $this->assertSoftDeleted('discussions', ['id' => $alone->id]);
    }

    public function test_moderators_hide_discussions_and_replies(): void
    {
        $d = Discussion::factory()->create();
        $r = DiscussionReply::factory()->create(['discussion_id' => $d->id]);

        $this->asMember();
        $this->postJson("/api/v1/admin/discussions/{$d->id}/hide")->assertForbidden();

        $this->asEditor();
        $this->postJson("/api/v1/admin/discussions/{$d->id}/replies/{$r->id}/hide")->assertOk();
        $this->getJson("/api/v1/discussions/{$d->id}/replies")->assertJsonCount(0, 'data');

        $this->postJson("/api/v1/admin/discussions/{$d->id}/hide")->assertOk()->assertJsonPath('data.status', 'hidden');
        $this->getJson("/api/v1/discussions/{$d->id}")->assertNotFound();
        $this->getJson('/api/v1/discussions')->assertJsonCount(0, 'data');

        $this->postJson("/api/v1/admin/discussions/{$d->id}/restore")->assertOk();
        $this->getJson("/api/v1/discussions/{$d->id}")->assertOk();
    }

    public function test_reports_are_deduplicated_and_reviewed_by_moderators(): void
    {
        $d = Discussion::factory()->create();
        $this->asMember();

        $this->postJson("/api/v1/discussions/{$d->id}/report", ['reason' => 'spam'])->assertCreated();
        $this->postJson("/api/v1/discussions/{$d->id}/report", ['reason' => 'spam'])->assertCreated();
        $this->postJson("/api/v1/discussions/{$d->id}/report", ['reason' => 'nimporte'])->assertStatus(422);
        $this->assertSame(1, Report::count());

        $this->asEditor();
        $this->getJson('/api/v1/admin/reports')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson('/api/v1/admin/reports/'.Report::first()->id.'/review', ['status' => 'reviewed'])->assertOk()->assertJsonPath('data.status', 'reviewed');
    }

    public function test_memories_are_moderated_before_publication(): void
    {
        Storage::fake('local');
        $member = $this->asMember();

        $this->postJson('/api/v1/memories', ['title' => 'Un souvenir'])->assertStatus(422)->assertJsonValidationErrors('content'); // contenu ou photo requis

        $res = $this->postFiles('/api/v1/memories', ['title' => 'Un souvenir', 'content' => 'Quelle belle fête.', 'photo' => UploadedFile::fake()->image('s.jpg')])
            ->assertCreated()->assertJsonPath('data.status', 'pending');
        $id = $res->json('data.id');
        $this->assertSame('memory', Media::first()->source);
        $this->assertSame('draft', Media::first()->status->value);

        $this->getJson('/api/v1/memories')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/memories/mine')->assertJsonCount(1, 'data');

        $this->postJson("/api/v1/admin/memories/$id/approve")->assertForbidden(); // un membre ne modère pas

        $this->asEditor();
        $this->postJson("/api/v1/admin/memories/$id/approve")->assertOk()->assertJsonPath('data.status', 'published');
        $this->getJson('/api/v1/memories')->assertJsonCount(1, 'data')->assertJsonPath('data.0.author.id', $member->id);
        $this->get('/api/v1/media/'.Media::first()->id.'/file')->assertOk(); // la photo devient accessible
        $this->getJson('/api/v1/media')->assertJsonCount(0, 'data'); // …mais n'entre pas dans les archives
    }

    public function test_rejected_and_deleted_memories(): void
    {
        Storage::fake('local');
        $this->asMember();
        $id = $this->postFiles('/api/v1/memories', ['title' => 'Souvenir', 'photo' => UploadedFile::fake()->image('s.jpg')])->assertCreated()->json('data.id');
        $path = Media::first()->file_path;

        $this->asEditor();
        $this->postJson("/api/v1/admin/memories/$id/reject", ['rejection_reason' => 'Hors sujet'])->assertOk()->assertJsonPath('data.status', 'rejected');
        $this->getJson('/api/v1/memories')->assertJsonCount(0, 'data');

        $this->deleteJson("/api/v1/admin/memories/$id")->assertNoContent();
        $this->assertSame(0, Memory::count());
        $this->assertSame(0, Media::count());
        Storage::disk('local')->assertMissing($path);
    }

    public function test_suspended_members_cannot_post(): void
    {
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->suspended()->create());

        $this->postJson('/api/v1/discussions', ['title' => 'Titre valide', 'content' => 'Un contenu suffisamment long.'])->assertForbidden();
    }
}
