<?php

namespace App\Enum;

enum BookingStatus: string
{
    case CONFIRMED = 'confirmed';
    case CANCELLED = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::CONFIRMED => 'Confirmed',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function getBadgeClass(): string
    {
        return match ($this) {
            self::CONFIRMED => 'badge-success',
            self::CANCELLED => 'badge-danger',
        };
    }

    public static function getAll(): array
    {
        return array_column(self::cases(), 'value');
    }
}