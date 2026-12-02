<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\EditionResource;
use App\Http\Resources\ProgramDayResource;
use App\Models\Edition;
use App\Services\EditionService;
use App\Services\FileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EditionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $editions = Edition::publiclyVisible()->orderByDesc('year')->paginate($this->perPage($request));

        return $this->paginated($editions, EditionResource::class);
    }

    public function current(EditionService $editions): JsonResponse
    {
        $edition = $editions->current() ?? throw new ApiException('Aucune édition en cours pour le moment.', 404);

        return $this->ok(new EditionResource($edition->load('days.events')), 'Édition en cours récupérée avec succès.');
    }

    public function show(int $id): JsonResponse
    {
        $edition = Edition::publiclyVisible()->with('days.events')->findOrFail($id);

        return $this->ok(new EditionResource($edition), 'Édition récupérée avec succès.');
    }

    public function program(int $id): JsonResponse
    {
        $edition = Edition::publiclyVisible()->with('days.events')->findOrFail($id);

        return $this->ok([
            'edition' => ['id' => $edition->id, 'year' => $edition->year, 'title' => $edition->title],
            'days' => ProgramDayResource::collection($edition->days)->resolve(request()),
        ], 'Programme récupéré avec succès.');
    }

    public function poster(int $id, FileStorage $files): StreamedResponse
    {
        $edition = Edition::publiclyVisible()->findOrFail($id);

        return $files->response($edition->official_poster, 'affiche-'.$edition->year.'.'.pathinfo((string) $edition->official_poster, PATHINFO_EXTENSION), request()->boolean('download'));
    }

    public function announcement(int $id, FileStorage $files): StreamedResponse
    {
        $edition = Edition::publiclyVisible()->findOrFail($id);

        return $files->response($edition->official_announcement, 'communique-'.$edition->year.'.pdf', request()->boolean('download'));
    }
}
