<?php

namespace App\Enums;

enum ModerationStatus: string
{
    case Published = 'published';
    case Hidden = 'hidden';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
