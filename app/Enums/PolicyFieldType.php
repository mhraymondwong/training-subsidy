<?php

namespace App\Enums;

enum PolicyFieldType: string
{
    case TEXT = 'text';
    case TEXTAREA = 'textarea';
    case NUMBER = 'number';
    case DATE = 'date';
    case SELECT = 'select';
    case BOOLEAN = 'boolean';

    public function label(): string
    {
        return match ($this) {
            self::TEXT => 'Text / 文字',
            self::TEXTAREA => 'Long text / 長文字',
            self::NUMBER => 'Number / 數字',
            self::DATE => 'Date / 日期',
            self::SELECT => 'Select / 選項',
            self::BOOLEAN => 'Yes or no / 是或否',
        };
    }
}
