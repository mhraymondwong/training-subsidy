<?php

namespace App\Enums;

enum PolicyStatus: string
{
    case DRAFT = 'draft';
    case PUBLISHED = 'published';
    case RETIRED = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft / 草稿',
            self::PUBLISHED => 'Published / 已發布',
            self::RETIRED => 'Retired / 已停用',
        };
    }
}
