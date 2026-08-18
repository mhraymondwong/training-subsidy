<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubsidyPolicyDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'subsidy_policy_id',
        'document_code',
        'label_en',
        'label_zh',
        'allowed_mimes',
        'max_size_kb',
        'is_required',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'allowed_mimes' => 'array',
            'max_size_kb' => 'integer',
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(SubsidyPolicy::class, 'subsidy_policy_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(SubsidyApplicationAttachment::class);
    }

    public function label(string $locale = 'en'): string
    {
        return $locale === 'zh_CN' ? $this->label_zh : $this->label_en;
    }
}
