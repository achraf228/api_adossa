<?php

namespace App\Services;

use App\Enums\CandidateStatus;
use App\Exceptions\ApiException;
use App\Models\Candidate;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class CandidateService
{
    public function __construct(private EditionService $editions, private FileStorage $files, private SettingService $settings) {}

    public function submit(array $data, UploadedFile $photo): Candidate
    {
        $this->assertRegistrationsOpen();
        $edition = $this->editions->current()
            ?? throw new ApiException('Aucune édition n’accepte de candidatures pour le moment.', 422);

        // La photo est nettoyée (EXIF/GPS supprimés) puis stockée sur le disque privé.
        $path = $this->files->store($photo, 'candidates/photos', ['image'], 'photo')['path'];
        $consent = (bool) ($data['public_display_consent'] ?? false);

        try {
            return DB::transaction(fn () => Candidate::create([
                'edition_id' => $edition->id,
                'full_name' => $data['full_name'],
                'birth_date' => $data['birth_date'],
                'city' => $data['city'],
                'neighborhood' => $data['neighborhood'] ?? null,
                'phone' => $data['phone'],
                'photo' => $path,
                'public_display_consent' => $consent,
                'consent_at' => $consent ? now() : null,
                'status' => CandidateStatus::Pending->value,
            ]));
        } catch (Throwable $e) {
            $this->files->delete($path);
            throw $e;
        }
    }

    public function approve(Candidate $candidate, User $reviewer): Candidate
    {
        $candidate->update(['status' => CandidateStatus::Approved->value, 'rejection_reason' => null, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now()]);

        return $candidate;
    }

    public function reject(Candidate $candidate, User $reviewer, ?string $reason): Candidate
    {
        $candidate->update(['status' => CandidateStatus::Rejected->value, 'rejection_reason' => $reason, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now()]);

        return $candidate;
    }

    /** Les règles d'ouverture sont configurables (paramètres du site) : rien n'est imposé par défaut. */
    private function assertRegistrationsOpen(): void
    {
        $open = $this->settings->get('tem_aliya_kozoh_registrations_open', true);
        $deadline = $this->settings->get('tem_aliya_kozoh_registration_deadline');

        if ($open === false || ($deadline && today()->gt($deadline))) {
            throw new ApiException('Les inscriptions au concours Tem Aliya Kozoh sont fermées.', 422);
        }
    }
}
