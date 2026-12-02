<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveEditionRequest;
use App\Http\Resources\EditionResource;
use App\Models\Edition;
use App\Services\EditionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EditionController extends Controller
{
    public function __construct(private EditionService $editions) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', Rule::enum(PublicationStatus::class)]]);

        $items = Edition::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->integer('year'), fn ($q, $y) => $q->where('year', $y))
            ->orderByDesc('year')->paginate($this->perPage($request));

        return $this->paginated($items, EditionResource::class);
    }

    public function show(Edition $edition): JsonResponse
    {
        return $this->ok(new EditionResource($edition->load('days.events')), 'Édition récupérée avec succès.');
    }

    public function store(SaveEditionRequest $request): JsonResponse
    {
        $edition = $this->editions->create(
            $request->validated(),
            $request->user(),
            $request->file('official_poster'),
            $request->file('official_announcement_file'),
        );

        return $this->created(new EditionResource($edition), 'Édition créée en brouillon.');
    }

    public function update(SaveEditionRequest $request, Edition $edition): JsonResponse
    {
        $edition = $this->editions->update(
            $edition,
            $request->validated(),
            $request->file('official_poster'),
            $request->file('official_announcement_file'),
        );

        return $this->ok(new EditionResource($edition), 'Édition mise à jour.');
    }

    public function destroy(Edition $edition): JsonResponse
    {
        $this->editions->delete($edition);

        return $this->noContent();
    }

    public function publish(Edition $edition): JsonResponse
    {
        return $this->ok(new EditionResource($this->editions->publish($edition)->load('days.events')), 'Édition publiée.');
    }

    public function archive(Edition $edition): JsonResponse
    {
        return $this->ok(new EditionResource($this->editions->archive($edition)->load('days.events')), 'Édition archivée.');
    }
}
