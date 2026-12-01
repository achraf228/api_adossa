<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

class Publication
{
    /** Renseigne published_at la première fois qu'un contenu passe à « published ». */
    public static function stamp(array $data, ?Model $current = null): array
    {
        $status = $data['status'] ?? null;
        if ($status === 'published' && empty($current?->published_at)) {
            $data['published_at'] = now();
        }

        return $data;
    }
}
