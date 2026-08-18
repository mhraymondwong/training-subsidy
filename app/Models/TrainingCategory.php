<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name_en',
        'name_zh',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(SubsidyApplication::class);
    }

    public function label(string $locale = 'en'): string
    {
        return $locale === 'zh_CN' ? $this->name_zh : $this->name_en;
    }
}
