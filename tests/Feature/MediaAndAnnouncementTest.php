<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Edition;
use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class MediaAndAnnouncementTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private const MP4 = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom\x00\x00\x00\x08free";

    private const PDF = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF";

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function upload(array $o = [])
    {
        return $this->postFiles('/api/v1/admin/media', array_merge(['title' => 'Cérémonie', 'category' => 'ceremony', 'year' => 2026, 'status' => 'published', 'file' => UploadedFile::fake()->image('a.jpg', 800, 600)], $o));
    }

    public function test_admin_uploads_an_image_with_an_automatic_thumbnail(): void
    {
        $admin = $this->asAdmin();

        $res = $this->upload()->assertCreated()->assertJsonPath('data.type', 'image')->assertJsonPath('data.category', 'ceremony');
        $media = Media::first();
        Storage::disk('local')->assertExists($media->file_path);
        Storage::disk('local')->assertExists($media->thumbnail_path);
        $this->assertNotNull($res->json('data.thumbnail_url'));
        $this->assertDatabaseHas('media', ['uploaded_by' => $admin->id, 'mime_type' => 'image/jpeg']);
    }

    public function test_dangerous_or_disguised_files_are_rejected(): void
    {
        $this->asAdmin();

        $this->upload(['file' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])->assertStatus(422)->assertJsonValidationErrors('file');
        $this->upload(['file' => UploadedFile::fake()->createWithContent('shell.jpg', '<?php system($_GET["c"]);')])->assertStatus(422)->assertJsonValidationErrors('file');
        $this->upload(['file' => UploadedFile::fake()->createWithContent('page.html', '<html><script>alert(1)</script></html>')])->assertStatus(422);

        $this->assertDatabaseCount('media', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_video_and_pdf_are_accepted_by_real_content(): void
    {
        $this->asAdmin();

        $this->upload(['file' => UploadedFile::fake()->createWithContent('clip.mp4', self::MP4)])->assertCreated()->assertJsonPath('data.type', 'video');
        $this->upload(['file' => UploadedFile::fake()->createWithContent('doc.pdf', self::PDF)])->assertCreated()->assertJsonPath('data.type', 'document');
    }

    public function test_public_archive_lists_only_published_team_media_and_supports_filters(): void
    {
        Media::factory()->published()->create(['year' => 2026, 'media_type' => 'image', 'category' => 'dance']);
        Media::factory()->published()->create(['year' => 2025, 'media_type' => 'video', 'category' => 'ceremony']);
        Media::factory()->create(['year' => 2026]); // brouillon
        Media::factory()->published()->create(['year' => 2026, 'source' => 'memory']); // photo de souvenir

        $this->getJson('/api/v1/media')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/media?year=2025')->assertJsonCount(1, 'data')->assertJsonPath('data.0.type', 'video');
        $this->getJson('/api/v1/media?category=dance')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/media?type=video')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/archives')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.year', 2026);
    }

    public function test_archive_years_are_computed_from_the_database(): void
    {
        Media::factory()->published()->count(2)->create(['year' => 2026, 'media_type' => 'image']);
        Media::factory()->published()->create(['year' => 2025, 'media_type' => 'video']);
        $e = Edition::factory()->published()->create(['year' => 2026]);
        Announcement::factory()->published()->create(['edition_id' => $e->id]);

        $res = $this->getJson('/api/v1/archives/years')->assertOk()->assertJsonCount(2, 'data');
        $res->assertJsonPath('data.0.year', 2026)->assertJsonPath('data.0.images', 2)->assertJsonPath('data.0.announcements', 1)->assertJsonPath('data.0.total', 3);
        $res->assertJsonPath('data.1.year', 2025)->assertJsonPath('data.1.videos', 1);
    }

    public function test_unpublished_files_are_not_downloadable(): void
    {
        $draft = Media::factory()->create(['file_path' => 'media/d.png']);
        $published = Media::factory()->published()->create(['file_path' => 'media/p.png']);
        Storage::disk('local')->put('media/d.png', 'x');
        Storage::disk('local')->put('media/p.png', 'x');

        $this->get("/api/v1/media/{$draft->id}/file")->assertNotFound();
        $this->get("/api/v1/media/{$published->id}/file")->assertOk();
    }

    public function test_deleting_removes_files_and_editors_cannot_delete_others_media(): void
    {
        $this->asAdmin();
        $this->upload()->assertCreated();
        $media = Media::first();

        $this->asEditor();
        $this->deleteJson("/api/v1/admin/media/{$media->id}")->assertForbidden();
        $this->putJson("/api/v1/admin/media/{$media->id}", ['title' => 'Titre modifié par un éditeur'])->assertOk();

        $this->asAdmin();
        $this->deleteJson("/api/v1/admin/media/{$media->id}")->assertNoContent();
        Storage::disk('local')->assertMissing($media->file_path);
        Storage::disk('local')->assertMissing($media->thumbnail_path);
    }

    public function test_replacing_a_file_deletes_the_old_one(): void
    {
        $this->asAdmin();
        $this->upload()->assertCreated();
        $media = Media::first();
        $old = $media->file_path;

        $this->postFiles("/api/v1/admin/media/{$media->id}", ['_method' => 'PUT', 'file' => UploadedFile::fake()->image('new.png', 100, 100)])->assertOk();

        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($media->fresh()->file_path);
    }

    public function test_announcements_lifecycle(): void
    {
        $this->asEditor();
        $res = $this->postFiles('/api/v1/admin/announcements', [
            'title' => 'Communiqué officiel', 'status' => 'published', 'document' => UploadedFile::fake()->createWithContent('communique.pdf', self::PDF),
        ])->assertCreated()->assertJsonPath('data.status', 'published');
        $id = $res->json('data.id');
        $this->assertNotNull(Announcement::find($id)->published_at);

        $draft = Announcement::factory()->create();
        $this->postFiles('/api/v1/admin/announcements', ['title' => 'Mauvais', 'document' => UploadedFile::fake()->image('x.png')])->assertStatus(422)->assertJsonValidationErrors('document');

        $this->getJson('/api/v1/announcements')->assertOk()->assertJsonCount(1, 'data');
        $this->get("/api/v1/announcements/$id/download")->assertOk();
        $this->getJson("/api/v1/announcements/{$draft->id}")->assertNotFound();

        $this->deleteJson("/api/v1/admin/announcements/$id")->assertForbidden(); // suppression réservée à l'admin
        $this->asAdmin();
        $this->deleteJson("/api/v1/admin/announcements/$id")->assertNoContent();
    }
}
