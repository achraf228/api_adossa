<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ContentCategory;
use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCulturalContentRequest;
use App\Http\Resources\CulturalContentResource;
use App\Http\Resources\CulturalContentSummaryResource;
use App\Models\CulturalContent;
use App\Services\CulturalContentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CulturalContentController extends Controller
{
    public function __construct(private CulturalContentService $contents) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('manage', CulturalContent::class);
        $request->validate(['status' => ['nullable', Rule::enum(PublicationStatus::class)], 'category' => ['nullable', Rule::enum(ContentCategory::class)]]);

        $items = CulturalContent::with('author:id,name')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->when($request->query('search'), fn ($q, $s) => $q->where('title', 'like', '%'.addcslashes((string) $s, '%_\\').'%'))
            ->latest()->paginate($this->perPage($request));

        return $this->paginated($items, CulturalContentSummaryResource::class);
    }

    public function show(CulturalContent $culturalContent): JsonResponse
    {
        $this->authorize('manage', CulturalContent::class);

        return $this->ok(new CulturalContentResource($culturalContent->load('author:id,name')), 'Contenu récupéré avec succès.');
    }

    public function store(SaveCulturalContentRequest $request): JsonResponse
    {
        $this->authorize('manage', CulturalContent::class);
        $content = $this->contents->create($request->validated(), $request->user(), $request->file('cover_image'));

        return $this->created(new CulturalContentResource($content), 'Contenu créé en brouillon.');
    }

    public function update(SaveCulturalContentRequest $request, CulturalContent $culturalContent): JsonResponse
    {
        $this->authorize('update', $culturalContent);
        $content = $this->contents->update($culturalContent, $request->validated(), $request->file('cover_image'));

        return $this->ok(new CulturalContentResource($content), 'Contenu mis à jour.');
    }

    public function destroy(CulturalContent $culturalContent): JsonResponse
    {
        $this->authorize('delete', $culturalContent);
        $culturalContent->delete();

        return $this->noContent();
    }

    public function publish(CulturalContent $culturalContent): JsonResponse
    {
        $this->authorize('update', $culturalContent);

        return $this->ok(new CulturalContentResource($this->contents->publish($culturalContent)), 'Contenu publié.');
    }

    public function unpublish(CulturalContent $culturalContent): JsonResponse
    {
        $this->authorize('update', $culturalContent);

        return $this->ok(new CulturalContentResource($this->contents->unpublish($culturalContent)), 'Contenu repassé en brouillon.');
    }
}
