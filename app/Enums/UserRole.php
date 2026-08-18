<?php

namespace App\Enums;

enum UserRole: string
{
    case EMPLOYEE = 'employee';
    case HR = 'hr';
    case ADMIN = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::EMPLOYEE => 'Employee / 員工',
            self::HR => 'HR / 人力資源',
            self::ADMIN => 'System administrator / 系統管理員',
        };
    }

    public function canManagePolicies(): bool
    {
        return in_array($this, [self::HR, self::ADMIN], true);
    }

    public function canManageUsers(): bool
    {
        return $this === self::ADMIN;
    }

    public function isPrivileged(): bool
    {
        return in_array($this, [self::HR, self::ADMIN], true);
    }
}
