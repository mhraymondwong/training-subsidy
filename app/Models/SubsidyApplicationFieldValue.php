<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubsidyApplicationFieldValue extends Model
{
    use HasFactory;

    protected $fillable = [
        'subsidy_application_id',
        'subsidy_policy_field_id',
        'field_key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(SubsidyApplication::class, 'subsidy_application_id');
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(SubsidyPolicyField::class, 'subsidy_policy_field_id');
    }
}
