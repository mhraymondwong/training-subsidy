<?php

namespace App\Livewire;

use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStepStatus;
use App\Models\SubsidyApplication;
use App\Models\SubsidyApprovalStep;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();
        $applications = SubsidyApplication::query()->visibleTo($user);
        $myApplications = SubsidyApplication::query()->where('applicant_id', $user->id);
        $approvalCount = SubsidyApprovalStep::query()
            ->where('approver_id', $user->id)
            ->where('status', ApprovalStepStatus::PENDING->value)
            ->count();

        return view('livewire.dashboard', [
            'totalApplications' => $applications->count(),
            'pendingApplications' => (clone $applications)->whereIn('status', [
                ApplicationStatus::PENDING_SENIOR->value,
                ApplicationStatus::PENDING_DEPARTMENT_HEAD->value,
                ApplicationStatus::PENDING_HR->value,
            ])->count(),
            'approvedApplications' => (clone $applications)->where('status', ApplicationStatus::APPROVED->value)->count(),
            'myDrafts' => $myApplications->where('status', ApplicationStatus::DRAFT->value)->count(),
            'approvalCount' => $approvalCount,
            'recentApplications' => $applications->with(['applicant', 'policy'])->latest()->limit(5)->get(),
        ])->layout('layouts.app', [
            'title' => 'Dashboard / 控制台',
        ]);
    }
}
