<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Services\FileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate(['year' => ['nullable', 'integer'], 'category' => ['nullable', 'string'], 'type' => ['nullable', 'in:image,video,document'], 'edition_id' => ['nullable', 'integer']]);

        $media = Media::inPublicArchive()->filter($request->query())->latest('year')->latest('id')->paginate($this->perPage($request));

        return $this->paginated($media, MediaResource::class);
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok(new MediaResource(Media::inPublicArchive()->findOrFail($id)), 'Média récupéré avec succès.');
    }

    public function file(int $id, Request $request, FileStorage $files): StreamedResponse
    {
        $media = Media::where('status', PublicationStatus::Published->value)->findOrFail($id);

        return $files->response($media->file_path, $media->original_name, $request->boolean('download'));
    }

    public function thumbnail(int $id, FileStorage $files): StreamedResponse
    {
        $media = Media::where('status', PublicationStatus::Published->value)->findOrFail($id);

        return $files->response($media->thumbnail_path);
    }
}
