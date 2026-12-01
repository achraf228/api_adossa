<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Suivi par la candidate elle-même, via son code de suivi. */
class CandidateStatusResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'tracking_code' => $this->tracking_code, 'status' => $this->status->value,
            'rejection_reason' => $this->rejection_reason,
            'submitted_at' => $this->created_at?->toIso8601String(), 'reviewed_at' => $this->reviewed_at?->toIso8601String(),
        ];
    }
}
