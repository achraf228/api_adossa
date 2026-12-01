<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProgramEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'title' => $this->title, 'description' => $this->description,
            'starts_at' => $this->starts_at ? substr($this->starts_at, 0, 5) : null,
            'ends_at' => $this->ends_at ? substr($this->ends_at, 0, 5) : null,
            'location' => $this->location, 'position' => $this->position,
        ];
    }
}
