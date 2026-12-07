<?php

namespace App\Enum;

enum MealType: string
{
    case BREAKFAST = 'breakfast';
    case LUNCH = 'lunch';
    case DINNER = 'dinner';
    case SNACK = 'snack';

    public function getLabel(): string
    {
        return match ($this) {
            self::BREAKFAST => 'Breakfast',
            self::LUNCH => 'Lunch',
            self::DINNER => 'Dinner',
            self::SNACK => 'Snack',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::BREAKFAST => '☀️',
            self::LUNCH => '🍽️',
            self::DINNER => '🌙',
            self::SNACK => '🍎',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::BREAKFAST => 'warn',
            self::LUNCH => 'fire',
            self::DINNER => 'ice',
            self::SNACK => 'neon',
        };
    }

    public static function getAll(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function getOrderedCases(): array
    {
        return [
            self::BREAKFAST,
            self::LUNCH,
            self::DINNER,
            self::SNACK,
        ];
    }
}