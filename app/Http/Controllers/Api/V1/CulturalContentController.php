<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ContentCategory;
use App\Http\Controllers\Controller;
use App\Http\Resources\CulturalContentResource;
use App\Http\Resources\CulturalContentSummaryResource;
use App\Models\CulturalContent;
use App\Services\FileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CulturalContentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['category' => ['nullable', Rule::enum(ContentCategory::class)], 'search' => ['nullable', 'string', 'max:100']]);

        $contents = CulturalContent::published()->with('author:id,name')
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->when($request->query('search'), fn ($q, $s) => $q->where('title', 'like', '%'.addcslashes($s, '%_\\').'%'))
            ->orderByDesc('published_at')->paginate($this->perPage($request));

        return $this->paginated($contents, CulturalContentSummaryResource::class);
    }

    public function show(string $slug): JsonResponse
    {
        $content = CulturalContent::published()->with('author:id,name')->where('slug', $slug)->firstOrFail();

        return $this->ok(new CulturalContentResource($content), 'Contenu récupéré avec succès.');
    }

    public function cover(string $slug, FileStorage $files): StreamedResponse
    {
        $content = CulturalContent::published()->where('slug', $slug)->firstOrFail();

        return $files->response($content->cover_image);
    }
}
