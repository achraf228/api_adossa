<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\CandidateStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectionRequest;
use App\Http\Resources\CandidateResource;
use App\Models\Candidate;
use App\Services\CandidateService;
use App\Services\FileStorage;
use App\Support\Csv;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CandidateController extends Controller
{
    public function __construct(private CandidateService $candidates) {}

    private function filtered(Request $request)
    {
        $request->validate(['status' => ['nullable', Rule::enum(CandidateStatus::class)], 'edition_id' => ['nullable', 'integer']]);

        return Candidate::query()->with('edition:id,year')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->integer('edition_id'), fn ($q, $id) => $q->where('edition_id', $id))
            ->when($request->query('search'), function ($q, $s) {
                $like = '%'.addcslashes((string) $s, '%_\\').'%';
                $q->where(fn ($w) => $w->where('full_name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('city', 'like', $like));
            });
    }

    public function index(Request $request): JsonResponse
    {
        return $this->paginated($this->filtered($request)->latest()->paginate($this->perPage($request)), CandidateResource::class);
    }

    public function show(Candidate $candidate): JsonResponse
    {
        return $this->ok(new CandidateResource($candidate->load('edition:id,year', 'reviewer:id,name')), 'Candidature récupérée avec succès.');
    }

    public function photo(Candidate $candidate, FileStorage $files): StreamedResponse
    {
        return $files->response($candidate->photo);
    }

    public function approve(Request $request, Candidate $candidate): JsonResponse
    {
        return $this->ok(new CandidateResource($this->candidates->approve($candidate, $request->user())), 'Candidature validée.');
    }

    public function reject(RejectionRequest $request, Candidate $candidate): JsonResponse
    {
        $candidate = $this->candidates->reject($candidate, $request->user(), $request->validated('rejection_reason'));

        return $this->ok(new CandidateResource($candidate), 'Candidature refusée.');
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filtered($request)->orderBy('id')->lazy()->map(fn (Candidate $c) => [
            $c->tracking_code, $c->edition?->year, $c->full_name, $c->birth_date?->toDateString(), $c->city, $c->neighborhood,
            $c->phone, $c->status->value, $c->public_display_consent ? 'oui' : 'non', $c->rejection_reason, $c->created_at?->toDateTimeString(),
        ]);

        return Csv::download('candidatures-'.now()->format('Ymd-His').'.csv',
            ['code_suivi', 'edition', 'nom_prenom', 'date_naissance', 'ville', 'quartier', 'telephone', 'statut', 'consentement_public', 'motif_refus', 'recue_le'], $rows);
    }
}
