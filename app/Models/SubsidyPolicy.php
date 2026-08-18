<?php

namespace App\Models;

use App\Enums\PolicyStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class SubsidyPolicy extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'version',
        'name_en',
        'name_zh',
        'description_en',
        'description_zh',
        'status',
        'currency',
        'maximum_per_application',
        'reimbursement_percentage',
        'annual_limit',
        'effective_from',
        'effective_to',
        'eligibility_rules',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => PolicyStatus::class,
            'effective_from' => 'date',
            'effective_to' => 'date',
            'maximum_per_application' => 'decimal:2',
            'reimbursement_percentage' => 'decimal:2',
            'annual_limit' => 'decimal:2',
            'eligibility_rules' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(SubsidyPolicyField::class)->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(SubsidyPolicyDocument::class)->orderBy('sort_order');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(SubsidyApplication::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', PolicyStatus::PUBLISHED->value);
    }

    public function scopeEffectiveOn(Builder $query, Carbon $date): Builder
    {
        return $query
            ->whereDate('effective_from', '<=', $date)
            ->where(function (Builder $builder) use ($date) {
                $builder->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date);
            });
    }

    public function isEffectiveOn(Carbon $date): bool
    {
        return $this->status === PolicyStatus::PUBLISHED
            && $this->effective_from->startOfDay()->lte($date)
            && ($this->effective_to === null || $this->effective_to->endOfDay()->gte($date));
    }

    public function label(string $locale = 'en'): string
    {
        return $locale === 'zh_CN' ? $this->name_zh : $this->name_en;
    }
}
