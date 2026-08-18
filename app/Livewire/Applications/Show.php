<?php

namespace App\Livewire\Applications;

use App\Models\SubsidyApplication;
use App\Services\SubsidyApplicationService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Show extends Component
{
    public int $applicationId;

    public function mount(SubsidyApplication $application): void
    {
        Gate::authorize('view', $application);
        $this->applicationId = $application->id;
    }

    public function withdraw(): void
    {
        $application = $this->application();
        Gate::authorize('withdraw', $application);
        app(SubsidyApplicationService::class)->withdraw($application, auth()->user(), 'Withdrawn by applicant.');
        session()->flash('success', 'Application withdrawn. / 申請已撤回。');
        $this->redirectRoute('applications.show', $application);
    }

    private function application(): SubsidyApplication
    {
        return SubsidyApplication::with([
            'applicant',
            'policy.fields',
            'policy.documents',
            'trainingCategory',
            'fieldValues.field',
            'attachments.policyDocument',
            'approvalSteps' => fn ($query) => $query->orderBy('approval_round')->orderBy('step_order'),
            'statusHistory.actor',
        ])->findOrFail($this->applicationId);
    }

    public function render()
    {
        return view('livewire.applications.show', [
            'application' => $this->application(),
        ])->layout('layouts.app', [
            'title' => 'Application details / 申請詳情',
        ]);
    }
}
