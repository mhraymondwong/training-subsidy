<?php

namespace App\Enums;

enum AuditAction: string
{
    case CREATED = 'created';
    case UPDATED = 'updated';
    case SUBMITTED = 'submitted';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case RESUBMITTED = 'resubmitted';
    case WITHDRAWN = 'withdrawn';
    case CANCELLED = 'cancelled';
    case IMPORTED = 'imported';
    case DOWNLOADED = 'downloaded';
}
