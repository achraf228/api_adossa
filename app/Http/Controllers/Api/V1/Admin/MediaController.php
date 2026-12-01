<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveMediaRequest;
use App\Http\Resources\AdminMediaResource;
use App\Models\Media;
use App\Services\FileStorage;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function __construct(private MediaService $media) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('manage', Media::class);

        $items = Media::query()->with('uploader:id,name')->where('source', 'admin')->filter($request->query())
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate($this->perPage($request));

        return $this->paginated($items, AdminMediaResource::class);
    }

    public function show(Media $media): JsonResponse
    {
        $this->authorize('manage', Media::class);

        return $this->ok(new AdminMediaResource($media->load('uploader:id,name')), 'Média récupéré avec succès.');
    }

    public function store(SaveMediaRequest $request): JsonResponse
    {
        $this->authorize('manage', Media::class);
        $media = $this->media->create(Arr::except($request->validated(), ['file', 'thumbnail']), $request->file('file'), $request->file('thumbnail'), $request->user());

        return $this->created(new AdminMediaResource($media), 'Média ajouté avec succès.');
    }

    public function update(SaveMediaRequest $request, Media $media): JsonResponse
    {
        $this->authorize('update', $media);
        $media = $this->media->update($media, Arr::except($request->validated(), ['file', 'thumbnail']), $request->file('file'), $request->file('thumbnail'));

        return $this->ok(new AdminMediaResource($media), 'Média mis à jour.');
    }

    public function destroy(Media $media): JsonResponse
    {
        $this->authorize('delete', $media);
        $this->media->delete($media);

        return $this->noContent();
    }

    public function file(Media $media, Request $request, FileStorage $files): StreamedResponse
    {
        $this->authorize('manage', Media::class);

        return $files->response($media->file_path, $media->original_name, $request->boolean('download'));
    }

    public function thumbnail(Media $media, FileStorage $files): StreamedResponse
    {
        $this->authorize('manage', Media::class);

        return $files->response($media->thumbnail_path);
    }
}
