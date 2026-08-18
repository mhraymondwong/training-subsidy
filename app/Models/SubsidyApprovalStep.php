<?php

namespace App\Models;

use App\Enums\ApprovalLevel;
use App\Enums\ApprovalStepStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubsidyApprovalStep extends Model
{
    use HasFactory;

    protected $fillable = [
        'subsidy_application_id',
        'approval_round',
        'level',
        'step_order',
        'approver_id',
        'approver_name',
        'approver_email',
        'status',
        'comment',
        'acted_at',
    ];

    protected function casts(): array
    {
        return [
            'level' => ApprovalLevel::class,
            'status' => ApprovalStepStatus::class,
            'step_order' => 'integer',
            'approval_round' => 'integer',
            'acted_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(SubsidyApplication::class, 'subsidy_application_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
