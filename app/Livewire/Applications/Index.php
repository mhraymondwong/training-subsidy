<?php

namespace App\Livewire\Applications;

use App\Enums\ApplicationStatus;
use App\Models\SubsidyApplication;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $status = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $applications = SubsidyApplication::query()
            ->visibleTo(auth()->user())
            ->with(['applicant', 'policy', 'trainingCategory'])
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->latest()
            ->paginate(10);

        return view('livewire.applications.index', [
            'applications' => $applications,
            'statuses' => ApplicationStatus::cases(),
        ])->layout('layouts.app', [
            'title' => 'Applications / 申請',
        ]);
    }
}
