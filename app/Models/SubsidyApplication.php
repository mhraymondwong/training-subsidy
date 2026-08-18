<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class SubsidyApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_number',
        'applicant_id',
        'subsidy_policy_id',
        'policy_version',
        'policy_snapshot',
        'training_category_id',
        'training_title',
        'provider',
        'objectives',
        'training_start_date',
        'training_end_date',
        'delivery_mode',
        'location',
        'requested_amount',
        'eligible_amount',
        'approved_amount',
        'currency',
        'status',
        'approval_round',
        'submitted_at',
        'decided_at',
        'withdrawn_at',
        'last_decision_comment',
    ];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'policy_snapshot' => 'array',
            'training_start_date' => 'date',
            'training_end_date' => 'date',
            'requested_amount' => 'decimal:2',
            'eligible_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'approval_round' => 'integer',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applicant_id');
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(SubsidyPolicy::class, 'subsidy_policy_id');
    }

    public function trainingCategory(): BelongsTo
    {
        return $this->belongsTo(TrainingCategory::class);
    }

    public function fieldValues(): HasMany
    {
        return $this->hasMany(SubsidyApplicationFieldValue::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(SubsidyApplicationAttachment::class);
    }

    public function approvalSteps(): HasMany
    {
        return $this->hasMany(SubsidyApprovalStep::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin() || $user->isHr()) {
            return $query;
        }

        return $query->where('applicant_id', $user->id);
    }

    public function isEditable(): bool
    {
        return $this->status->canApplicantEdit();
    }

    public function isPending(): bool
    {
        return $this->status->isPending();
    }

    public function overlapsTrainingPeriod(Carbon $start, Carbon $end): bool
    {
        return $this->training_start_date->lte($end)
            && $this->training_end_date->gte($start);
    }
}
