<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveReplyRequest;
use App\Http\Resources\ReplyResource;
use App\Models\Discussion;
use App\Models\DiscussionReply;
use Illuminate\Http\JsonResponse;

class DiscussionReplyController extends Controller
{
    public function store(SaveReplyRequest $request, Discussion $discussion): JsonResponse
    {
        abort_unless($discussion->status->value === 'published', 404);
        $reply = $discussion->replies()->create(['user_id' => $request->user()->id, 'content' => $request->validated('content')]);

        return $this->created(new ReplyResource($reply->load('user:id,name')), 'Réponse publiée.');
    }

    public function update(SaveReplyRequest $request, Discussion $discussion, DiscussionReply $reply): JsonResponse
    {
        abort_unless($reply->discussion_id === $discussion->id, 404);
        $this->authorize('update', $reply);
        $reply->update($request->validated());

        return $this->ok(new ReplyResource($reply->load('user:id,name')), 'Réponse mise à jour.');
    }

    public function destroy(Discussion $discussion, DiscussionReply $reply): JsonResponse
    {
        abort_unless($reply->discussion_id === $discussion->id, 404);
        $this->authorize('delete', $reply);
        $reply->delete();

        return $this->noContent();
    }
}
