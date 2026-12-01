<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MemoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $staffOrOwner = $request->user() && ($request->user()->isStaff() || $request->user()->id === $this->user_id);

        return [
            'id' => $this->id, 'title' => $this->title, 'content' => $this->content, 'status' => $this->status->value,
            'image_url' => $this->media_id ? route('api.v1.media.file', $this->media_id) : null,
            'author' => new UserSummaryResource($this->whenLoaded('user')),
            'rejection_reason' => $this->when($staffOrOwner, $this->rejection_reason),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
