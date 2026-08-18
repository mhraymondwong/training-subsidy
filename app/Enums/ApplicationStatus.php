<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case DRAFT = 'draft';
    case PENDING_SENIOR = 'pending_senior';
    case PENDING_DEPARTMENT_HEAD = 'pending_department_head';
    case PENDING_HR = 'pending_hr';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case WITHDRAWN = 'withdrawn';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft / 草稿',
            self::PENDING_SENIOR => 'Pending senior / 等待上司審批',
            self::PENDING_DEPARTMENT_HEAD => 'Pending department head / 等待部門主管審批',
            self::PENDING_HR => 'Pending HR / 等待人力資源審批',
            self::APPROVED => 'Approved / 已批准',
            self::REJECTED => 'Rejected / 已拒絕',
            self::WITHDRAWN => 'Withdrawn / 已撤回',
            self::CANCELLED => 'Cancelled / 已取消',
        };
    }

    public function canApplicantEdit(): bool
    {
        return in_array($this, [self::DRAFT, self::REJECTED], true);
    }

    public function isPending(): bool
    {
        return in_array($this, [self::PENDING_SENIOR, self::PENDING_DEPARTMENT_HEAD, self::PENDING_HR], true);
    }
}
