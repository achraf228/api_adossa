<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveAnnouncementRequest;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use App\Services\FileStorage;
use App\Support\Publication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnnouncementController extends Controller
{
    public function __construct(private FileStorage $files) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('manage', Announcement::class);
        $items = Announcement::with('edition:id,year')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->integer('edition_id'), fn ($q, $id) => $q->where('edition_id', $id))
            ->latest()->paginate($this->perPage($request));

        return $this->paginated($items, AnnouncementResource::class);
    }

    public function store(SaveAnnouncementRequest $request): JsonResponse
    {
        $this->authorize('manage', Announcement::class);
        $data = Arr::except($request->validated(), ['document']);
        if ($doc = $request->file('document')) {
            $data['document_path'] = $this->files->store($doc, 'announcements', ['document'], 'document')['path'];
        }
        $announcement = Announcement::create(Publication::stamp($data) + ['created_by' => $request->user()->id]);

        return $this->created(new AnnouncementResource($announcement->load('edition:id,year')), 'Communiqué créé.');
    }

    public function update(SaveAnnouncementRequest $request, Announcement $announcement): JsonResponse
    {
        $this->authorize('update', $announcement);
        $data = Arr::except($request->validated(), ['document']);
        $old = null;
        if ($doc = $request->file('document')) {
            $old = $announcement->document_path;
            $data['document_path'] = $this->files->store($doc, 'announcements', ['document'], 'document')['path'];
        }
        $announcement->update(Publication::stamp($data, $announcement));
        $this->files->delete($old);

        return $this->ok(new AnnouncementResource($announcement->load('edition:id,year')), 'Communiqué mis à jour.');
    }

    public function destroy(Announcement $announcement): JsonResponse
    {
        $this->authorize('delete', $announcement);
        $this->files->delete($announcement->document_path);
        $announcement->delete();

        return $this->noContent();
    }

    public function download(Announcement $announcement): StreamedResponse
    {
        $this->authorize('manage', Announcement::class);

        return $this->files->response($announcement->document_path, Str::slug($announcement->title).'.pdf', true);
    }
}
