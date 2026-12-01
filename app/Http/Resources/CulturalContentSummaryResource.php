<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CulturalContentSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'title' => $this->title, 'slug' => $this->slug, 'category' => $this->category->value,
            'excerpt' => $this->excerpt, 'status' => $this->status->value,
            'cover_url' => $this->cover_image ? route('api.v1.cultural-contents.cover', $this->slug) : null,
            'published_at' => $this->published_at?->toIso8601String(),
            'author' => new UserSummaryResource($this->whenLoaded('author')),
        ];
    }
}
