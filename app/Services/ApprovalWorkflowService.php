<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\ApprovalLevel;
use App\Enums\ApprovalStepStatus;
use App\Enums\AuditAction;
use App\Models\SubsidyApplication;
use App\Models\SubsidyApprovalStep;
use App\Models\SystemSetting;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;

class ApprovalWorkflowService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function resolveApprovers(User $applicant): array
    {
        $applicant->loadMissing(['manager', 'department.head']);
        $hrUsers = User::query()->where('role', 'hr')->where('is_active', true)->orderBy('id')->get();
        $fallbackId = SystemSetting::getValue('hr_fallback_user_id');
        $fallback = $fallbackId ? User::query()->whereKey($fallbackId)->where('is_active', true)->first() : null;
        $used = [];
        $resolved = [];

        $candidates = [
            ApprovalLevel::SENIOR->value => $applicant->manager,
            ApprovalLevel::DEPARTMENT_HEAD->value => $applicant->department?->head,
            ApprovalLevel::HR->value => $hrUsers->first(),
        ];

        foreach (ApprovalLevel::cases() as $level) {
            $candidate = $candidates[$level->value] ?? null;
            if (! $candidate?->is_active || isset($used[$candidate->id])) {
                $candidate = $this->fallbackCandidate($fallback, $hrUsers, $used);
            }

            if (! $candidate) {
                throw new DomainException('A distinct approver could not be resolved for '.$level->label().'. Configure the HR fallback approver.');
            }

            $resolved[$level->value] = $candidate;
            $used[$candidate->id] = true;
        }

        return $resolved;
    }

    public function submit(SubsidyApplication $application, User $actor): SubsidyApplication
    {
        return DB::transaction(function () use ($application, $actor) {
            $application = SubsidyApplication::query()->lockForUpdate()->findOrFail($application->id);
            if (! $application->status->canApplicantEdit()) {
                throw new DomainException('Only drafts and rejected applications can be submitted.');
            }

            $approvers = $this->resolveApprovers($application->applicant()->firstOrFail());
            $nextRound = $application->approval_round + 1;

            $application->approvalSteps()
                ->where('approval_round', $application->approval_round)
                ->whereIn('status', [ApprovalStepStatus::WAITING->value, ApprovalStepStatus::PENDING->value])
                ->update(['status' => ApprovalStepStatus::VOID->value]);

            foreach (ApprovalLevel::cases() as $level) {
                $approver = $approvers[$level->value];
                $application->approvalSteps()->create([
                    'approval_round' => $nextRound,
                    'level' => $level,
                    'step_order' => $level->order(),
                    'approver_id' => $approver->id,
                    'approver_name' => $approver->name,
                    'approver_email' => $approver->email,
                    'status' => $level === ApprovalLevel::SENIOR ? ApprovalStepStatus::PENDING : ApprovalStepStatus::WAITING,
                ]);
            }

            $fromStatus = $application->status->value;
            $application->update([
                'status' => ApprovalLevel::SENIOR->applicationStatus(),
                'approval_round' => $nextRound,
                'submitted_at' => now(),
                'decided_at' => null,
                'withdrawn_at' => null,
                'last_decision_comment' => null,
            ]);

            $application->statusHistory()->create([
                'actor_id' => $actor->id,
                'from_status' => $fromStatus,
                'to_status' => ApplicationStatus::PENDING_SENIOR->value,
                'metadata' => ['approval_round' => $nextRound],
            ]);
            $this->auditLogService->log($actor, $nextRound > 1 ? AuditAction::RESUBMITTED : AuditAction::SUBMITTED, $application, null, $application->fresh()->toArray(), ['approval_round' => $nextRound]);

            return $application->fresh(['policy', 'applicant', 'approvalSteps']);
        });
    }

    public function currentQueue(User $approver): EloquentCollection
    {
        return SubsidyApprovalStep::query()
            ->with(['application.applicant', 'application.trainingCategory', 'application.policy'])
            ->where('approver_id', $approver->id)
            ->where('status', ApprovalStepStatus::PENDING)
            ->orderBy('created_at')
            ->get();
    }

    public function approve(SubsidyApprovalStep $step, User $actor, ?string $comment = null): SubsidyApplication
    {
        return $this->decide($step, $actor, ApprovalStepStatus::APPROVED, $comment);
    }

    public function reject(SubsidyApprovalStep $step, User $actor, string $comment): SubsidyApplication
    {
        if (trim($comment) === '') {
            throw new DomainException('A rejection reason is required.');
        }

        return $this->decide($step, $actor, ApprovalStepStatus::REJECTED, $comment);
    }

    private function decide(SubsidyApprovalStep $step, User $actor, ApprovalStepStatus $decision, ?string $comment): SubsidyApplication
    {
        return DB::transaction(function () use ($step, $actor, $decision, $comment) {
            $lockedStep = SubsidyApprovalStep::query()->lockForUpdate()->findOrFail($step->id);
            $application = SubsidyApplication::query()->lockForUpdate()->findOrFail($lockedStep->subsidy_application_id);

            if ($lockedStep->status !== ApprovalStepStatus::PENDING || $lockedStep->approver_id !== $actor->id) {
                throw new DomainException('This approval step is no longer actionable by you.');
            }

            $lockedStep->update([
                'status' => $decision,
                'comment' => $comment,
                'acted_at' => now(),
            ]);

            $fromStatus = $application->status->value;
            if ($decision === ApprovalStepStatus::REJECTED) {
                $application->update([
                    'status' => ApplicationStatus::REJECTED,
                    'decided_at' => now(),
                    'last_decision_comment' => $comment,
                ]);
                $application->statusHistory()->create([
                    'actor_id' => $actor->id,
                    'from_status' => $fromStatus,
                    'to_status' => ApplicationStatus::REJECTED->value,
                    'comment' => $comment,
                    'metadata' => ['level' => $lockedStep->level->value, 'approval_round' => $lockedStep->approval_round],
                ]);
                $this->auditLogService->log($actor, AuditAction::REJECTED, $application, null, $application->fresh()->toArray(), ['level' => $lockedStep->level->value]);

                return $application->fresh(['policy', 'applicant', 'approvalSteps']);
            }

            $nextStep = SubsidyApprovalStep::query()
                ->where('subsidy_application_id', $application->id)
                ->where('approval_round', $lockedStep->approval_round)
                ->where('step_order', '>', $lockedStep->step_order)
                ->where('status', ApprovalStepStatus::WAITING)
                ->orderBy('step_order')
                ->first();

            if ($nextStep) {
                $nextStep->update(['status' => ApprovalStepStatus::PENDING]);
                $nextStatus = $nextStep->level->applicationStatus();
                $application->update(['status' => $nextStatus, 'last_decision_comment' => $comment]);
            } else {
                $nextStatus = ApplicationStatus::APPROVED;
                $application->update([
                    'status' => $nextStatus,
                    'approved_amount' => $application->eligible_amount,
                    'decided_at' => now(),
                    'last_decision_comment' => $comment,
                ]);
            }

            $application->statusHistory()->create([
                'actor_id' => $actor->id,
                'from_status' => $fromStatus,
                'to_status' => $nextStatus->value,
                'comment' => $comment,
                'metadata' => ['level' => $lockedStep->level->value, 'approval_round' => $lockedStep->approval_round],
            ]);
            $this->auditLogService->log($actor, AuditAction::APPROVED, $application, null, $application->fresh()->toArray(), ['level' => $lockedStep->level->value]);

            return $application->fresh(['policy', 'applicant', 'approvalSteps']);
        });
    }

    private function fallbackCandidate(?User $fallback, EloquentCollection $hrUsers, array $used): ?User
    {
        if ($fallback?->is_active && ! isset($used[$fallback->id])) {
            return $fallback;
        }

        return $hrUsers->first(fn (User $user) => ! isset($used[$user->id]));
    }
}
