<?php

namespace App\Enums;

enum ApprovalLevel: string
{
    case SENIOR = 'senior';
    case DEPARTMENT_HEAD = 'department_head';
    case HR = 'hr';

    public function order(): int
    {
        return match ($this) {
            self::SENIOR => 1,
            self::DEPARTMENT_HEAD => 2,
            self::HR => 3,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::SENIOR => 'Senior / 上司',
            self::DEPARTMENT_HEAD => 'Department head / 部門主管',
            self::HR => 'HR / 人力資源',
        };
    }

    public function applicationStatus(): ApplicationStatus
    {
        return match ($this) {
            self::SENIOR => ApplicationStatus::PENDING_SENIOR,
            self::DEPARTMENT_HEAD => ApplicationStatus::PENDING_DEPARTMENT_HEAD,
            self::HR => ApplicationStatus::PENDING_HR,
        };
    }
}
