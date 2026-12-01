<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportRequest;
use App\Models\Discussion;
use App\Models\DiscussionReply;
use Illuminate\Http\JsonResponse;

/** Signalement d'un contenu par un membre connecté. Un membre ne peut signaler qu'une fois le même contenu. */
class ReportController extends Controller
{
    public function discussion(ReportRequest $request, Discussion $discussion): JsonResponse
    {
        abort_unless($discussion->status->value === 'published', 404);

        return $this->file($request, $discussion->reports());
    }

    public function reply(ReportRequest $request, Discussion $discussion, DiscussionReply $reply): JsonResponse
    {
        abort_unless($reply->discussion_id === $discussion->id && $reply->status->value === 'published', 404);

        return $this->file($request, $reply->reports());
    }

    private function file(ReportRequest $request, $relation): JsonResponse
    {
        $relation->firstOrCreate(['user_id' => $request->user()->id], $request->validated());

        return $this->created(null, 'Signalement transmis à la modération. Merci.');
    }
}
