<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Edition;
use App\Services\SettingService;
use App\Support\Csv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class CandidateTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private Edition $edition;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->edition = Edition::factory()->published()->create(['start_date' => now()->addMonth()->toDateString(), 'end_date' => now()->addMonth()->addDays(2)->toDateString()]);
    }

    private function payload(array $o = []): array
    {
        return array_merge([
            'full_name' => 'Ama Kossi', 'birth_date' => '2005-03-12', 'city' => 'Sokodé', 'phone' => '+228 90 00 00 01',
            'photo' => UploadedFile::fake()->image('photo.jpg', 300, 400), 'public_display_consent' => true,
        ], $o);
    }

    public function test_a_candidate_can_apply_and_receives_a_tracking_code(): void
    {
        $res = $this->postFiles('/api/v1/candidates', $this->payload())
            ->assertCreated()->assertJsonPath('data.status', 'pending')->assertJsonMissingPath('data.phone');

        $this->assertSame(26, strlen($res->json('data.tracking_code')));
        $candidate = Candidate::first();
        $this->assertSame($this->edition->id, $candidate->edition_id);
        Storage::disk('local')->assertExists($candidate->photo);

        $this->getJson('/api/v1/candidates/'.$candidate->tracking_code.'/status')->assertOk()->assertJsonPath('data.status', 'pending');
        $this->getJson('/api/v1/candidates/INCONNU/status')->assertNotFound();
    }

    public function test_application_validation(): void
    {
        $this->postFiles('/api/v1/candidates', [])->assertStatus(422)->assertJsonValidationErrors(['full_name', 'birth_date', 'city', 'phone', 'photo']);
        $this->postFiles('/api/v1/candidates', $this->payload(['phone' => 'abc']))->assertJsonValidationErrors('phone');
        $this->postFiles('/api/v1/candidates', $this->payload(['birth_date' => now()->addDay()->toDateString()]))->assertJsonValidationErrors('birth_date');
        $this->postFiles('/api/v1/candidates', $this->payload(['website' => 'x']))->assertJsonValidationErrors('website');
        $this->assertDatabaseCount('candidates', 0);
    }

    public function test_fake_images_are_rejected_by_content_inspection(): void
    {
        $disguised = UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo "pwned";');

        $this->postFiles('/api/v1/candidates', $this->payload(['photo' => $disguised]))->assertStatus(422)->assertJsonValidationErrors('photo');
        $this->assertDatabaseCount('candidates', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_applications_need_an_open_edition_and_open_registrations(): void
    {
        app(SettingService::class)->update(['tem_aliya_kozoh_registrations_open' => false]);
        $this->postFiles('/api/v1/candidates', $this->payload())->assertStatus(422);

        app(SettingService::class)->update(['tem_aliya_kozoh_registrations_open' => true, 'tem_aliya_kozoh_registration_deadline' => '2000-01-01']);
        $this->postFiles('/api/v1/candidates', $this->payload())->assertStatus(422);

        app(SettingService::class)->update(['tem_aliya_kozoh_registration_deadline' => null]);
        $this->edition->update(['status' => 'draft']);
        $this->postFiles('/api/v1/candidates', $this->payload())->assertStatus(422)->assertJsonPath('success', false);
    }

    public function test_public_gallery_only_shows_approved_and_consenting_candidates_with_minimal_data(): void
    {
        Candidate::factory()->approved()->create(['edition_id' => $this->edition->id, 'full_name' => 'Visible Une']);
        Candidate::factory()->approved(false)->create(['edition_id' => $this->edition->id, 'full_name' => 'Sans Consentement']);
        Candidate::factory()->create(['edition_id' => $this->edition->id, 'full_name' => 'En Attente']);

        $this->getJson('/api/v1/candidates')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.full_name', 'Visible Une')
            ->assertJsonMissingPath('data.0.phone')->assertJsonMissingPath('data.0.birth_date')->assertJsonMissingPath('data.0.tracking_code');
    }

    public function test_photos_are_private_until_approved_with_consent(): void
    {
        $pending = Candidate::factory()->create(['edition_id' => $this->edition->id, 'photo' => 'candidates/photos/a.png']);
        $visible = Candidate::factory()->approved()->create(['edition_id' => $this->edition->id, 'photo' => 'candidates/photos/b.png']);
        Storage::disk('local')->put('candidates/photos/a.png', 'x');
        Storage::disk('local')->put('candidates/photos/b.png', 'x');

        $this->get("/api/v1/candidates/{$pending->id}/photo")->assertNotFound();
        $this->get("/api/v1/candidates/{$visible->id}/photo")->assertOk();
    }

    public function test_admin_reviews_candidates(): void
    {
        $admin = $this->asAdmin();
        $a = Candidate::factory()->create(['edition_id' => $this->edition->id]);
        $b = Candidate::factory()->create(['edition_id' => $this->edition->id]);

        $this->postJson("/api/v1/admin/candidates/{$a->id}/approve")->assertOk()->assertJsonPath('data.status', 'approved');
        $this->postJson("/api/v1/admin/candidates/{$b->id}/reject", ['rejection_reason' => 'Dossier incomplet'])->assertOk()->assertJsonPath('data.status', 'rejected');

        $this->assertSame($admin->id, $a->fresh()->reviewed_by);
        $this->assertNotNull($a->fresh()->reviewed_at);
        $this->assertSame('Dossier incomplet', $b->fresh()->rejection_reason);
        $this->getJson('/api/v1/admin/candidates?status=rejected')->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/admin/candidates/{$a->id}")->assertOk()->assertJsonPath('data.phone', $a->phone);
    }

    public function test_admin_can_view_private_photo_and_export_csv(): void
    {
        $this->asAdmin();
        $c = Candidate::factory()->create(['edition_id' => $this->edition->id, 'full_name' => 'Export Test', 'photo' => 'candidates/photos/e.png']);
        Storage::disk('local')->put('candidates/photos/e.png', 'x');

        $this->get("/api/v1/admin/candidates/{$c->id}/photo")->assertOk();
        $res = $this->get('/api/v1/admin/candidates/export')->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('Export Test', $res->streamedContent());
    }

    public function test_non_admins_cannot_touch_candidates(): void
    {
        $c = Candidate::factory()->create(['edition_id' => $this->edition->id]);
        $this->asMember();
        $this->postJson("/api/v1/admin/candidates/{$c->id}/approve")->assertForbidden();
        $this->asEditor();
        $this->getJson("/api/v1/admin/candidates/{$c->id}")->assertForbidden();
        $this->assertSame('pending', $c->fresh()->status->value);
    }

    public function test_csv_cells_are_protected_against_formula_injection(): void
    {
        $this->assertSame("'=SUM(1+1)", Csv::safe('=SUM(1+1)'));
        $this->assertSame("'@cmd", Csv::safe('@cmd'));
        $this->assertSame('Ama Kossi', Csv::safe('Ama Kossi'));
    }
}
