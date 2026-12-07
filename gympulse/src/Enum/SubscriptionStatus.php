<?php

namespace App\Enum;

enum SubscriptionStatus: string
{
    case PENDING = 'pending';
    case ACTIVE = 'active';
    case EXPIRED = 'expired';
    case CANCELLED = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::PENDING => 'Pending',
            self::ACTIVE => 'Active',
            self::EXPIRED => 'Expired',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function getBadgeClass(): string
    {
        return match ($this) {
            self::PENDING => 'badge-warn',
            self::ACTIVE => 'badge-success',
            self::EXPIRED => 'badge-muted',
            self::CANCELLED => 'badge-danger',
        };
    }

    public static function getAll(): array
    {
        return array_column(self::cases(), 'value');
    }
}