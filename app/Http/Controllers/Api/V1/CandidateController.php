<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCandidateRequest;
use App\Http\Resources\CandidateStatusResource;
use App\Http\Resources\PublicCandidateResource;
use App\Models\Candidate;
use App\Services\CandidateService;
use App\Services\EditionService;
use App\Services\FileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CandidateController extends Controller
{
    /** Dépôt d'une candidature (public, limité en débit). Renvoie un code de suivi à conserver. */
    public function store(StoreCandidateRequest $request, CandidateService $service): JsonResponse
    {
        $candidate = $service->submit($request->validated(), $request->file('photo'));

        return $this->created(new CandidateStatusResource($candidate), 'Candidature enregistrée. Conservez votre code de suivi pour consulter son statut.');
    }

    public function status(string $trackingCode): JsonResponse
    {
        $candidate = Candidate::where('tracking_code', $trackingCode)->firstOrFail();

        return $this->ok(new CandidateStatusResource($candidate), 'Statut de la candidature récupéré.');
    }

    /** Galerie publique : uniquement les candidates validées ET consentantes, nom et photo seulement. */
    public function index(Request $request, EditionService $editions): JsonResponse
    {
        $editionId = $request->integer('edition_id') ?: $editions->current()?->id;

        $candidates = Candidate::publiclyVisible()
            ->when($editionId, fn ($q, $id) => $q->where('edition_id', $id), fn ($q) => $q->whereRaw('1 = 0'))
            ->orderBy('full_name')->paginate($this->perPage($request));

        return $this->paginated($candidates, PublicCandidateResource::class);
    }

    public function photo(int $id, FileStorage $files): StreamedResponse
    {
        $candidate = Candidate::findOrFail($id);
        if (! $candidate->isPubliclyVisible()) {
            throw new NotFoundHttpException(); // une photo non validée/non consentie n'existe pas publiquement
        }

        return $files->response($candidate->photo);
    }
}
