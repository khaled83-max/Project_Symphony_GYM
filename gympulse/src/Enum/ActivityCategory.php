<?php

namespace App\Enum;

enum ActivityCategory: string
{
    case CARDIO = 'Cardio';
    case STRENGTH = 'Strength';
    case YOGA = 'Yoga';
    case PILATES = 'Pilates';
    case COMBAT = 'Combat';
    case OTHER = 'Other';

    public function getColor(): string
    {
        return match ($this) {
            self::CARDIO => 'neon',
            self::STRENGTH => 'fire',
            self::YOGA => 'ice',
            self::PILATES => 'ice',
            self::COMBAT => 'fire',
            self::OTHER => 'muted',
        };
    }

    public static function getAll(): array
    {
        return array_column(self::cases(), 'value');
    }
}