<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $target = $this->reportable;

        return [
            'id' => $this->id, 'reason' => $this->reason->value, 'details' => $this->details, 'status' => $this->status->value,
            'target_type' => $this->reportable_type, 'target_id' => $this->reportable_id,
            'target_excerpt' => $target ? mb_strimwidth((string) ($target->title ?? $target->content), 0, 140, '…') : null,
            'reporter' => new UserSummaryResource($this->whenLoaded('reporter')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
