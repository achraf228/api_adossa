<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class AdminMediaResource extends MediaResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'file_url' => route('api.v1.admin.media.file', $this->id),
            'thumbnail_url' => $this->thumbnail_path ? route('api.v1.admin.media.thumbnail', $this->id) : null,
            'source' => $this->source, 'original_name' => $this->original_name,
            'uploaded_by' => new UserSummaryResource($this->whenLoaded('uploader')),
        ]);
    }
}
