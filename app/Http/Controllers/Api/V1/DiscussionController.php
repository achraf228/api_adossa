<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveDiscussionRequest;
use App\Http\Resources\DiscussionResource;
use App\Http\Resources\ReplyResource;
use App\Models\Discussion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiscussionController extends Controller
{
    private function publishedWithCounts()
    {
        return Discussion::published()->with('user:id,name')
            ->withCount(['replies as replies_count' => fn ($q) => $q->where('status', 'published')]);
    }

    public function index(Request $request): JsonResponse
    {
        $items = $this->publishedWithCounts()
            ->when($request->query('search'), fn ($q, $s) => $q->where('title', 'like', '%'.addcslashes((string) $s, '%_\\').'%'))
            ->latest()->paginate($this->perPage($request));

        return $this->paginated($items, DiscussionResource::class);
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok(new DiscussionResource($this->publishedWithCounts()->findOrFail($id)), 'Discussion récupérée avec succès.');
    }

    public function replies(int $id, Request $request): JsonResponse
    {
        $discussion = Discussion::published()->findOrFail($id);
        $replies = $discussion->replies()->published()->with('user:id,name')->oldest()->paginate($this->perPage($request));

        return $this->paginated($replies, ReplyResource::class, 'Réponses récupérées avec succès.');
    }

    public function store(SaveDiscussionRequest $request): JsonResponse
    {
        $discussion = $request->user()->discussions()->create($request->validated());

        return $this->created(new DiscussionResource($discussion->load('user:id,name')), 'Discussion créée avec succès.');
    }

    public function update(SaveDiscussionRequest $request, Discussion $discussion): JsonResponse
    {
        $this->authorize('update', $discussion);
        $discussion->update($request->validated());

        return $this->ok(new DiscussionResource($discussion->load('user:id,name')), 'Discussion mise à jour.');
    }

    public function destroy(Discussion $discussion): JsonResponse
    {
        $this->authorize('delete', $discussion);
        $discussion->delete();

        return $this->noContent();
    }
}
