<?php

namespace App\Livewire\Approvals;

use App\Models\SubsidyApprovalStep;
use App\Services\ApprovalWorkflowService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Queue extends Component
{
    public ?int $rejectingStepId = null;

    public string $rejectionComment = '';

    public function approve(int $stepId): void
    {
        $step = SubsidyApprovalStep::with('application')->findOrFail($stepId);
        Gate::authorize('review', $step->application);
        app(ApprovalWorkflowService::class)->approve($step, auth()->user(), null);
        session()->flash('success', 'Approval recorded. / 審批已記錄。');
    }

    public function startReject(int $stepId): void
    {
        $step = SubsidyApprovalStep::with('application')->findOrFail($stepId);
        Gate::authorize('review', $step->application);
        $this->rejectingStepId = $stepId;
        $this->rejectionComment = '';
    }

    public function cancelReject(): void
    {
        $this->rejectingStepId = null;
        $this->rejectionComment = '';
    }

    public function reject(): void
    {
        $this->validate(['rejectionComment' => ['required', 'string', 'min:5', 'max:2000']]);
        $step = SubsidyApprovalStep::with('application')->findOrFail($this->rejectingStepId);
        Gate::authorize('review', $step->application);
        app(ApprovalWorkflowService::class)->reject($step, auth()->user(), $this->rejectionComment);
        $this->cancelReject();
        session()->flash('success', 'Application rejected. / 申請已拒絕。');
    }

    public function render()
    {
        return view('livewire.approvals.queue', [
            'steps' => app(ApprovalWorkflowService::class)->currentQueue(auth()->user()),
        ])->layout('layouts.app', [
            'title' => 'Approval queue / 審批隊列',
        ]);
    }
}
