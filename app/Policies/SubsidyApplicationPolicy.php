<?php

namespace App\Policies;

use App\Enums\ApprovalStepStatus;
use App\Models\SubsidyApplication;
use App\Models\User;

class SubsidyApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, SubsidyApplication $application): bool
    {
        if ($user->isAdmin() || $user->isHr() || $application->applicant_id === $user->id) {
            return true;
        }

        return $application->approvalSteps()
            ->where('approver_id', $user->id)
            ->where('approval_round', $application->approval_round)
            ->exists();
    }

    public function update(User $user, SubsidyApplication $application): bool
    {
        return $application->applicant_id === $user->id && $application->isEditable();
    }

    public function submit(User $user, SubsidyApplication $application): bool
    {
        return $this->update($user, $application);
    }

    public function withdraw(User $user, SubsidyApplication $application): bool
    {
        return $application->applicant_id === $user->id && $application->isPending();
    }

    public function review(User $user, SubsidyApplication $application): bool
    {
        return $application->approvalSteps()
            ->where('approver_id', $user->id)
            ->where('approval_round', $application->approval_round)
            ->where('status', ApprovalStepStatus::PENDING)
            ->exists();
    }
}
