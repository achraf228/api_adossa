<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'edition_id' => $this->edition_id, 'title' => $this->title, 'description' => $this->description,
            'type' => $this->media_type->value, 'category' => $this->category->value, 'year' => $this->year,
            'is_featured' => $this->is_featured, 'status' => $this->status->value,
            'mime_type' => $this->mime_type, 'size_bytes' => $this->size_bytes,
            'file_url' => route('api.v1.media.file', $this->id),
            'thumbnail_url' => $this->thumbnail_path ? route('api.v1.media.thumbnail', $this->id) : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
