<?php

namespace App\Enums;

enum ContentCategory: string
{
    case Histoire = 'histoire';
    case Gadao = 'gadao';
    case Kosso = 'kosso';
    case Tenues = 'tenues';
    case Symboles = 'symboles';
    case Traditions = 'traditions';
    case Actualites = 'actualites';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
