<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\SubsidyApplication;
use App\Models\SubsidyPolicy;
use App\Models\SubsidyPolicyField;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PolicyEvaluationService
{
    public function availablePolicies(User $user, ?Carbon $date = null): Collection
    {
        $date ??= now();

        return SubsidyPolicy::query()
            ->published()
            ->effectiveOn($date)
            ->with(['fields', 'documents'])
            ->get()
            ->filter(fn (SubsidyPolicy $policy) => $this->isEligible($user, $policy))
            ->values();
    }

    public function isEligible(User $user, SubsidyPolicy $policy, ?string $categoryCode = null): bool
    {
        $rules = $policy->eligibility_rules ?? [];
        $departmentCode = $user->department?->code;

        foreach ([
            'departments' => $departmentCode,
            'job_grades' => $user->job_grade,
            'employment_types' => $user->employment_type,
            'training_categories' => $categoryCode,
        ] as $ruleKey => $actualValue) {
            $allowed = $rules[$ruleKey] ?? [];

            if ($allowed !== [] && ! in_array($actualValue, $allowed, true)) {
                return false;
            }
        }

        return true;
    }

    public function validateForSubmission(
        User $user,
        SubsidyPolicy $policy,
        array $commonData,
        array $fieldValues,
        Collection $attachments,
    ): array {
        $trainingDate = Carbon::parse($commonData['training_start_date']);
        $trainingEndDate = Carbon::parse($commonData['training_end_date'] ?? $commonData['training_start_date']);

        if (! $policy->isEffectiveOn($trainingDate)) {
            throw ValidationException::withMessages([
                'subsidy_policy_id' => 'The selected policy is not effective for the training date.',
            ]);
        }

        $categoryCode = $commonData['training_category_code'] ?? null;
        if (! $this->isEligible($user, $policy, $categoryCode)) {
            throw ValidationException::withMessages([
                'subsidy_policy_id' => 'You are not eligible for the selected subsidy policy.',
            ]);
        }

        $rules = [];
        foreach ($policy->fields as $field) {
            $rules[$field->field_key] = $field->rules();
        }

        Validator::make($fieldValues, $rules)->validate();

        $requestedAmount = (float) $commonData['requested_amount'];
        if ($requestedAmount <= 0) {
            throw ValidationException::withMessages([
                'requested_amount' => 'The requested amount must be greater than zero.',
            ]);
        }

        $overlap = SubsidyApplication::query()
            ->where('applicant_id', $user->id)
            ->when($commonData['application_id'] ?? null, fn ($query, $applicationId) => $query->where('id', '!=', $applicationId))
            ->whereIn('status', [
                ApplicationStatus::PENDING_SENIOR->value,
                ApplicationStatus::PENDING_DEPARTMENT_HEAD->value,
                ApplicationStatus::PENDING_HR->value,
                ApplicationStatus::APPROVED->value,
            ])
            ->whereDate('training_start_date', '<=', $trainingEndDate)
            ->whereDate('training_end_date', '>=', $trainingDate)
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'training_start_date' => 'This training period overlaps another pending or approved application.',
            ]);
        }

        $eligibleAmount = $this->calculateEligibleAmount($user, $policy, $requestedAmount, $trainingDate->year);
        if ($eligibleAmount <= 0) {
            throw ValidationException::withMessages([
                'requested_amount' => 'No subsidy balance is available for this request.',
            ]);
        }

        $requiredCodes = $policy->documents
            ->where('is_required', true)
            ->pluck('document_code');
        $uploadedCodes = $attachments->pluck('document_code')->unique();
        $missingCodes = $requiredCodes->diff($uploadedCodes);

        if ($missingCodes->isNotEmpty()) {
            throw ValidationException::withMessages([
                'attachments' => 'Required supporting documents are missing: '.$missingCodes->implode(', ').'.',
            ]);
        }

        return [
            'eligible_amount' => number_format($eligibleAmount, 2, '.', ''),
            'currency' => $policy->currency,
            'policy_snapshot' => $this->snapshot($policy),
        ];
    }

    public function calculateEligibleAmount(User $user, SubsidyPolicy $policy, float $requestedAmount, int $year): float
    {
        $percentage = min(100, max(0, (float) $policy->reimbursement_percentage));
        $eligibleAmount = round($requestedAmount * $percentage / 100, 2);

        if ($policy->maximum_per_application !== null) {
            $eligibleAmount = min($eligibleAmount, (float) $policy->maximum_per_application);
        }

        if ($policy->annual_limit !== null) {
            $used = SubsidyApplication::query()
                ->where('applicant_id', $user->id)
                ->where('subsidy_policy_id', $policy->id)
                ->whereYear('training_start_date', $year)
                ->whereIn('status', [
                    ApplicationStatus::PENDING_SENIOR->value,
                    ApplicationStatus::PENDING_DEPARTMENT_HEAD->value,
                    ApplicationStatus::PENDING_HR->value,
                    ApplicationStatus::APPROVED->value,
                ])
                ->get(['eligible_amount', 'approved_amount'])
                ->sum(fn (SubsidyApplication $application) => (float) ($application->approved_amount ?? $application->eligible_amount ?? 0));

            $eligibleAmount = min($eligibleAmount, max(0, (float) $policy->annual_limit - $used));
        }

        return round(max(0, $eligibleAmount), 2);
    }

    public function snapshot(SubsidyPolicy $policy): array
    {
        return [
            'id' => $policy->id,
            'code' => $policy->code,
            'version' => $policy->version,
            'name_en' => $policy->name_en,
            'name_zh' => $policy->name_zh,
            'currency' => $policy->currency,
            'maximum_per_application' => $policy->maximum_per_application,
            'reimbursement_percentage' => $policy->reimbursement_percentage,
            'annual_limit' => $policy->annual_limit,
            'effective_from' => $policy->effective_from?->toDateString(),
            'effective_to' => $policy->effective_to?->toDateString(),
            'eligibility_rules' => $policy->eligibility_rules,
            'fields' => $policy->fields->map(fn (SubsidyPolicyField $field) => [
                'key' => $field->field_key,
                'label_en' => $field->label_en,
                'label_zh' => $field->label_zh,
                'type' => $field->field_type?->value,
                'required' => $field->is_required,
                'options' => $field->options,
            ])->values()->all(),
            'documents' => $policy->documents->map(fn ($document) => [
                'code' => $document->document_code,
                'label_en' => $document->label_en,
                'label_zh' => $document->label_zh,
                'required' => $document->is_required,
            ])->values()->all(),
        ];
    }
}
