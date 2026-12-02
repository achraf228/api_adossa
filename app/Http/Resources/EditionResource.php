<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EditionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'year' => $this->year, 'title' => $this->title, 'theme' => $this->theme,
            'description' => $this->description,
            'start_date' => $this->start_date?->toDateString(), 'end_date' => $this->end_date?->toDateString(),
            'status' => $this->status->value, 'published_at' => $this->published_at?->toIso8601String(),
            'poster_url' => $this->official_poster ? route('api.v1.editions.poster', $this->id) : null,
            'poster_is_document' => $this->official_poster && strtolower(pathinfo($this->official_poster, PATHINFO_EXTENSION)) === 'pdf',
            'official_announcement_url' => $this->official_announcement ? route('api.v1.editions.announcement', $this->id) : null,
            'venue' => $this->venue,
            'access_transport' => $this->access_transport,
            'accommodation' => $this->accommodation,
            'organization' => $this->organization,
            'contact' => $this->contact,
            'program' => ProgramDayResource::collection($this->whenLoaded('days')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
