<?php

namespace App\Enums;

enum UserRole: string
{
    case USER = 'user';
    case TECHNICIAN = 'technician';
    case ADMIN = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::USER => 'ผู้แจ้งซ่อม',
            self::TECHNICIAN => 'ช่างเทคนิค',
            self::ADMIN => 'ผู้ดูแลระบบ',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::USER => 'role-pill role-pill--user',
            self::TECHNICIAN => 'role-pill role-pill--technician',
            self::ADMIN => 'role-pill role-pill--admin',
        };
    }
}
