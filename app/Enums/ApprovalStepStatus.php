<?php

namespace App\Enums;

enum ApprovalStepStatus: string
{
    case WAITING = 'waiting';
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case VOID = 'void';

    public function label(): string
    {
        return match ($this) {
            self::WAITING => 'Waiting / 等待中',
            self::PENDING => 'Pending / 待審批',
            self::APPROVED => 'Approved / 已批准',
            self::REJECTED => 'Rejected / 已拒絕',
            self::VOID => 'Superseded / 已取代',
        };
    }
}
