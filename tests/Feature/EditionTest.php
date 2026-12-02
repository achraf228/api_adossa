<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Edition;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class EditionTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private function payload(array $o = []): array
    {
        return array_merge([
            'year' => 2031, 'title' => 'ADOSSA-GADAO 2031', 'theme' => 'Thème de test', 'start_date' => '2031-01-08', 'end_date' => '2031-01-10',
            'program_days' => [['title' => 'Jour 1', 'event_date' => '2031-01-08'], ['title' => 'Jour 2', 'event_date' => '2031-01-09']],
        ], $o);
    }

    public function test_admin_creates_a_draft_edition_with_its_program(): void
    {
        $this->asAdmin();

        $this->postJson('/api/v1/admin/editions', $this->payload())
            ->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonCount(2, 'data.program')->assertJsonPath('data.program.1.position', 1);

        $this->assertDatabaseCount('program_days', 2);
    }

    public function test_admin_can_save_public_information_for_an_edition(): void
    {
        $this->asAdmin();

        $this->postJson('/api/v1/admin/editions', $this->payload([
            'venue' => 'Place centrale',
            'access_transport' => 'Navettes depuis la gare',
            'accommodation' => 'Hôtels du centre-ville',
            'organization' => 'Comité Gadao',
            'contact' => 'contact@example.test',
        ]))
            ->assertCreated()
            ->assertJsonPath('data.venue', 'Place centrale')
            ->assertJsonPath('data.access_transport', 'Navettes depuis la gare')
            ->assertJsonPath('data.accommodation', 'Hôtels du centre-ville')
            ->assertJsonPath('data.organization', 'Comité Gadao')
            ->assertJsonPath('data.contact', 'contact@example.test');
    }

    public function test_status_cannot_be_forced_on_creation(): void
    {
        $this->asAdmin();

        $this->postJson('/api/v1/admin/editions', $this->payload(['status' => 'published']))->assertCreated()->assertJsonPath('data.status', 'draft');
    }

    public function test_validation_rules(): void
    {
        $this->asAdmin();
        Edition::factory()->create(['year' => 2031]);

        $this->postJson('/api/v1/admin/editions', [])->assertStatus(422)->assertJsonValidationErrors(['year', 'title']);
        $this->postJson('/api/v1/admin/editions', $this->payload())->assertJsonValidationErrors('year');
        $this->postJson('/api/v1/admin/editions', $this->payload(['year' => 2032, 'end_date' => '2031-01-01']))->assertJsonValidationErrors('end_date');
    }

    public function test_publish_requires_dates_then_publishes_and_archives(): void
    {
        $this->asAdmin();
        $undated = Edition::factory()->create(['start_date' => null, 'end_date' => null]);

        $this->postJson("/api/v1/admin/editions/{$undated->id}/publish")->assertStatus(422);

        $edition = Edition::factory()->create();
        $this->postJson("/api/v1/admin/editions/{$edition->id}/publish")->assertOk()->assertJsonPath('data.status', 'published');
        $this->assertNotNull($edition->fresh()->published_at);

        $this->postJson("/api/v1/admin/editions/{$edition->id}/archive")->assertOk()->assertJsonPath('data.status', 'archived');
    }

    public function test_public_sees_published_and_archived_but_never_drafts(): void
    {
        $draft = Edition::factory()->create();
        $published = Edition::factory()->published()->create();
        Edition::factory()->archived()->create();

        $this->getJson('/api/v1/editions')->assertOk()->assertJsonCount(2, 'data')->assertJsonStructure(['meta' => ['current_page', 'total']]);
        $this->getJson("/api/v1/editions/{$draft->id}")->assertNotFound();
        $this->getJson("/api/v1/editions/{$published->id}")->assertOk();
    }

    public function test_current_edition_rule(): void
    {
        $this->getJson('/api/v1/editions/current')->assertNotFound();

        $past = Edition::factory()->published()->create(['year' => 2040, 'start_date' => '2020-01-08', 'end_date' => '2020-01-10']);
        $this->getJson('/api/v1/editions/current')->assertOk()->assertJsonPath('data.id', $past->id); // repli : dernière publiée

        $future = Edition::factory()->published()->create(['year' => 2041, 'start_date' => now()->addMonth()->toDateString(), 'end_date' => now()->addMonth()->addDays(2)->toDateString()]);
        $this->getJson('/api/v1/editions/current')->assertJsonPath('data.id', $future->id); // à venir > passée

        app(SettingService::class)->update(['current_edition_id' => $past->id]);
        $this->getJson('/api/v1/editions/current')->assertJsonPath('data.id', $past->id); // surcharge configurable
    }

    public function test_program_endpoint_returns_days_in_order(): void
    {
        $edition = Edition::factory()->published()->create();
        $edition->days()->create(['title' => 'B', 'position' => 1]);
        $edition->days()->create(['title' => 'A', 'position' => 0]);

        $this->getJson("/api/v1/editions/{$edition->id}/program")->assertOk()->assertJsonPath('data.days.0.title', 'A')->assertJsonPath('data.days.1.title', 'B');
    }

    public function test_update_synchronises_program_days(): void
    {
        $this->asAdmin();
        $created = $this->postJson('/api/v1/admin/editions', $this->payload())->json('data');
        $firstId = $created['program'][0]['id'];

        $this->putJson("/api/v1/admin/editions/{$created['id']}", ['program_days' => [
            ['id' => $firstId, 'title' => 'Jour 1 modifié'], ['title' => 'Nouveau jour'],
        ]])->assertOk()->assertJsonCount(2, 'data.program')->assertJsonPath('data.program.0.title', 'Jour 1 modifié');

        $this->assertDatabaseMissing('program_days', ['title' => 'Jour 2']);
    }

    public function test_only_empty_drafts_can_be_deleted(): void
    {
        $this->asAdmin();
        $draft = Edition::factory()->create();
        $published = Edition::factory()->published()->create();
        $withCandidate = Edition::factory()->create();
        Candidate::factory()->create(['edition_id' => $withCandidate->id]);

        $this->deleteJson("/api/v1/admin/editions/{$draft->id}")->assertNoContent();
        $this->deleteJson("/api/v1/admin/editions/{$published->id}")->assertStatus(409);
        $this->deleteJson("/api/v1/admin/editions/{$withCandidate->id}")->assertStatus(409);
        $this->assertDatabaseHas('editions', ['id' => $published->id]);
    }

    public function test_poster_upload_is_validated_and_served_only_when_published(): void
    {
        Storage::fake('local');
        $this->asAdmin();

        $this->postFiles('/api/v1/admin/editions', $this->payload(['official_poster' => UploadedFile::fake()->create('evil.exe', 10)]))
            ->assertStatus(422)->assertJsonValidationErrors('official_poster');

        $res = $this->postFiles('/api/v1/admin/editions', $this->payload(['official_poster' => UploadedFile::fake()->image('affiche.png', 200, 300)]))->assertCreated();
        $edition = Edition::find($res->json('data.id'));
        Storage::disk('local')->assertExists($edition->official_poster);
        $res->assertJsonPath('data.poster_url', route('api.v1.editions.poster', $edition->id));

        $this->get("/api/v1/editions/{$edition->id}/poster")->assertNotFound(); // brouillon : non public
        $this->postJson("/api/v1/admin/editions/{$edition->id}/publish")->assertOk();
        $this->get("/api/v1/editions/{$edition->id}/poster")->assertOk();
    }

    public function test_official_announcement_pdf_is_validated_stored_and_public_after_publication(): void
    {
        Storage::fake('local');
        $this->asAdmin();

        $invalid = UploadedFile::fake()->image('not-a-pdf.jpg');
        $this->postFiles('/api/v1/admin/editions', $this->payload([
            'official_announcement_file' => $invalid,
        ]))->assertStatus(422)->assertJsonValidationErrors('official_announcement_file');

        $pdf = UploadedFile::fake()->createWithContent(
            'communique.pdf',
            "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF",
        );
        $response = $this->postFiles('/api/v1/admin/editions', $this->payload([
            'official_announcement_file' => $pdf,
        ]))->assertCreated()->assertJsonPath('data.official_announcement_url', fn ($url) => is_string($url));

        $edition = Edition::findOrFail($response->json('data.id'));
        Storage::disk('local')->assertExists($edition->official_announcement);
        $this->get("/api/v1/editions/{$edition->id}/announcement")->assertNotFound();

        $this->postJson("/api/v1/admin/editions/{$edition->id}/publish")->assertOk();
        $this->get("/api/v1/editions/{$edition->id}/announcement?download=1")->assertOk();
    }

    public function test_program_events_can_be_managed(): void
    {
        $this->asAdmin();
        $edition = Edition::factory()->create();
        $day = $edition->days()->create(['title' => 'Jour 1']);

        $id = $this->postJson("/api/v1/admin/program-days/{$day->id}/events", ['title' => 'Ouverture', 'starts_at' => '09:00', 'ends_at' => '10:30'])
            ->assertCreated()->assertJsonPath('data.starts_at', '09:00')->json('data.id');
        $this->putJson("/api/v1/admin/program-events/$id", ['title' => 'Ouverture officielle'])->assertOk();
        $this->postJson("/api/v1/admin/program-days/{$day->id}/events", ['title' => 'X', 'starts_at' => '10:00', 'ends_at' => '09:00'])->assertStatus(422);
        $this->deleteJson("/api/v1/admin/program-events/$id")->assertNoContent();
    }
}
