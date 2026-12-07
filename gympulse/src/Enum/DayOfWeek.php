<?php

namespace App\Enum;

enum DayOfWeek: string
{
    case MONDAY = 'Monday';
    case TUESDAY = 'Tuesday';
    case WEDNESDAY = 'Wednesday';
    case THURSDAY = 'Thursday';
    case FRIDAY = 'Friday';
    case SATURDAY = 'Saturday';
    case SUNDAY = 'Sunday';

    public static function getOrderedCases(): array
    {
        return [
            self::MONDAY,
            self::TUESDAY,
            self::WEDNESDAY,
            self::THURSDAY,
            self::FRIDAY,
            self::SATURDAY,
            self::SUNDAY,
        ];
    }

    public function getOrder(): int
    {
        return array_search($this, self::getOrderedCases(), true) + 1;
    }

    public static function getAll(): array
    {
        return array_column(self::cases(), 'value');
    }
}