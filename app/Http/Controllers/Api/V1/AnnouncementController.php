<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use App\Services\FileStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnnouncementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = Announcement::published()->with('edition:id,year')
            ->when($request->integer('edition_id'), fn ($q, $id) => $q->where('edition_id', $id))
            ->when($request->integer('year'), fn ($q, $y) => $q->whereHas('edition', fn ($e) => $e->where('year', $y)))
            ->orderByDesc('published_at')->paginate($this->perPage($request));

        return $this->paginated($items, AnnouncementResource::class);
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok(new AnnouncementResource(Announcement::published()->with('edition:id,year')->findOrFail($id)), 'Communiqué récupéré avec succès.');
    }

    public function download(int $id, FileStorage $files): StreamedResponse
    {
        $a = Announcement::published()->findOrFail($id);

        return $files->response($a->document_path, Str::slug($a->title).'.pdf', true);
    }
}
