<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Unmarked = 'unmarked';
    case Arrived = 'arrived';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Unmarked => 'Без отметки',
            self::Arrived => 'Пришёл',
            self::NoShow => 'Не пришёл',
        };
    }
}
