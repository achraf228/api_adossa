<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProgramDayResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'title' => $this->title, 'description' => $this->description,
            'event_date' => $this->event_date?->toDateString(), 'position' => $this->position,
            'events' => ProgramEventResource::collection($this->whenLoaded('events')),
        ];
    }
}
