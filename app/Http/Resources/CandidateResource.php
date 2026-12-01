<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Vue ADMINISTRATION (données personnelles complètes). Jamais exposée publiquement. */
class CandidateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'tracking_code' => $this->tracking_code, 'edition_id' => $this->edition_id,
            'edition_year' => $this->whenLoaded('edition', fn () => $this->edition->year),
            'full_name' => $this->full_name, 'birth_date' => $this->birth_date?->toDateString(),
            'city' => $this->city, 'neighborhood' => $this->neighborhood, 'phone' => $this->phone,
            'photo_url' => $this->photo ? route('api.v1.admin.candidates.photo', $this->id) : null,
            'public_display_consent' => $this->public_display_consent,
            'status' => $this->status->value, 'rejection_reason' => $this->rejection_reason,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'reviewer' => new UserSummaryResource($this->whenLoaded('reviewer')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
