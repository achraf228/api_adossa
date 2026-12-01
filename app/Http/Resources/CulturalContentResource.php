<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class CulturalContentResource extends CulturalContentSummaryResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + ['content' => $this->content, 'updated_at' => $this->updated_at?->toIso8601String()];
    }
}
