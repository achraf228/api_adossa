<?php

namespace App\Enums;

enum MediaCategory: string
{
    case Ceremony = 'ceremony';
    case Dance = 'dance';
    case Culture = 'culture';
    case Poster = 'poster';
    case Announcement = 'announcement';
    case Other = 'other';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
