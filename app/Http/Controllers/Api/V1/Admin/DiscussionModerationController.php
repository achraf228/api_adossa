<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\ModerationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\DiscussionResource;
use App\Http\Resources\ReplyResource;
use App\Models\Discussion;
use App\Models\DiscussionReply;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Modération : masquer / rétablir / supprimer discussions et réponses. */
class DiscussionModerationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('moderate', Discussion::class);

        $items = Discussion::with('user:id,name')->withCount('replies')
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('search'), fn ($q, $s) => $q->where('title', 'like', '%'.addcslashes((string) $s, '%_\\').'%'))
            ->latest()->paginate($this->perPage($request));

        return $this->paginated($items, DiscussionResource::class);
    }

    public function hide(Discussion $discussion): JsonResponse
    {
        return $this->setStatus($discussion, ModerationStatus::Hidden, 'Discussion masquée.');
    }

    public function restore(Discussion $discussion): JsonResponse
    {
        return $this->setStatus($discussion, ModerationStatus::Published, 'Discussion rétablie.');
    }

    public function destroy(Discussion $discussion): JsonResponse
    {
        $this->authorize('moderate', Discussion::class);
        $discussion->delete();

        return $this->noContent();
    }

    public function hideReply(Discussion $discussion, DiscussionReply $reply): JsonResponse
    {
        return $this->setReplyStatus($discussion, $reply, ModerationStatus::Hidden, 'Réponse masquée.');
    }

    public function restoreReply(Discussion $discussion, DiscussionReply $reply): JsonResponse
    {
        return $this->setReplyStatus($discussion, $reply, ModerationStatus::Published, 'Réponse rétablie.');
    }

    public function destroyReply(Discussion $discussion, DiscussionReply $reply): JsonResponse
    {
        $this->authorize('moderate', Discussion::class);
        abort_unless($reply->discussion_id === $discussion->id, 404);
        $reply->delete();

        return $this->noContent();
    }

    private function setStatus(Discussion $discussion, ModerationStatus $status, string $message): JsonResponse
    {
        $this->authorize('moderate', Discussion::class);
        $discussion->update(['status' => $status->value]);

        return $this->ok(new DiscussionResource($discussion->load('user:id,name')), $message);
    }

    private function setReplyStatus(Discussion $discussion, DiscussionReply $reply, ModerationStatus $status, string $message): JsonResponse
    {
        $this->authorize('moderate', Discussion::class);
        abort_unless($reply->discussion_id === $discussion->id, 404);
        $reply->update(['status' => $status->value]);

        return $this->ok(new ReplyResource($reply->load('user:id,name')), $message);
    }
}
