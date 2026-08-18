<?php

namespace App\Models;

use App\Enums\PolicyFieldType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubsidyPolicyField extends Model
{
    use HasFactory;

    protected $fillable = [
        'subsidy_policy_id',
        'field_key',
        'label_en',
        'label_zh',
        'help_text_en',
        'help_text_zh',
        'field_type',
        'options',
        'validation_rules',
        'is_required',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'field_type' => PolicyFieldType::class,
            'options' => 'array',
            'validation_rules' => 'array',
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(SubsidyPolicy::class, 'subsidy_policy_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(SubsidyApplicationFieldValue::class);
    }

    public function label(string $locale = 'en'): string
    {
        return $locale === 'zh_CN' ? $this->label_zh : $this->label_en;
    }

    public function helpText(string $locale = 'en'): ?string
    {
        return $locale === 'zh_CN' ? $this->help_text_zh : $this->help_text_en;
    }

    public function rules(): array
    {
        $rules = $this->validation_rules ?? [];

        if ($this->is_required) {
            array_unshift($rules, 'required');
        } else {
            array_unshift($rules, 'nullable');
        }

        return match ($this->field_type) {
            PolicyFieldType::NUMBER => array_merge($rules, ['numeric']),
            PolicyFieldType::DATE => array_merge($rules, ['date']),
            PolicyFieldType::BOOLEAN => array_merge($rules, ['boolean']),
            PolicyFieldType::SELECT => array_merge($rules, ['string'], $this->options ? ['in:'.implode(',', array_keys($this->options))] : []),
            default => array_merge($rules, ['string']),
        };
    }
}
