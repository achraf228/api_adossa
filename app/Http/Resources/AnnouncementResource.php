<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnnouncementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $admin = $request->routeIs('api.v1.admin.*');

        return [
            'id' => $this->id, 'edition_id' => $this->edition_id,
            'edition_year' => $this->whenLoaded('edition', fn () => $this->edition?->year),
            'title' => $this->title, 'description' => $this->description, 'status' => $this->status->value,
            'published_at' => $this->published_at?->toIso8601String(),
            'download_url' => $this->document_path ? route($admin ? 'api.v1.admin.announcements.download' : 'api.v1.announcements.download', $this->id) : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
