<?php

namespace App\Enums;

enum TicketPriority: string
{
    case LOW = 'low';
    case NORMAL = 'normal';
    case HIGH = 'high';
    case URGENT = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::LOW => 'ต่ำ',
            self::NORMAL => 'ปกติ',
            self::HIGH => 'สูง',
            self::URGENT => 'ด่วนที่สุด',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::LOW => 'priority-pill priority-pill--low',
            self::NORMAL => 'priority-pill priority-pill--normal',
            self::HIGH => 'priority-pill priority-pill--high',
            self::URGENT => 'priority-pill priority-pill--urgent',
        };
    }

    public function slaHours(): int
    {
        return match ($this) {
            self::URGENT => 4,
            self::HIGH => 8,
            self::NORMAL => 24,
            self::LOW => 48,
        };
    }

    public function sortWeight(): int
    {
        return match ($this) {
            self::URGENT => 4,
            self::HIGH => 3,
            self::NORMAL => 2,
            self::LOW => 1,
        };
    }
}
