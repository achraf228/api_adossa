<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Vue PUBLIQUE minimale : nom et photo d'une candidate validée ayant consenti. Rien d'autre. */
class PublicCandidateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'full_name' => $this->full_name, 'photo_url' => $this->photo ? route('api.v1.candidates.photo', $this->id) : null];
    }
}
