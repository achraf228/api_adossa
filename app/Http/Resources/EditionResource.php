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
            'program' => ProgramDayResource::collection($this->whenLoaded('days')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
