<?php

namespace App\Livewire\Applications;

use App\Models\SubsidyApplication;
use App\Models\SubsidyPolicy;
use App\Models\TrainingCategory;
use App\Services\PolicyEvaluationService;
use App\Services\SubsidyApplicationService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithFileUploads;

class Form extends Component
{
    use WithFileUploads;

    public ?int $applicationId = null;

    public ?int $subsidyPolicyId = null;

    public ?int $trainingCategoryId = null;

    public string $trainingTitle = '';

    public string $provider = '';

    public string $objectives = '';

    public string $trainingStartDate = '';

    public string $trainingEndDate = '';

    public string $deliveryMode = 'in_person';

    public string $location = '';

    public string $requestedAmount = '';

    public array $fieldValues = [];

    public array $uploads = [];

    public function mount(?SubsidyApplication $application = null): void
    {
        if (! $application) {
            return;
        }

        Gate::authorize('update', $application);
        $application->load(['fieldValues', 'attachments']);
        $this->applicationId = $application->id;
        $this->subsidyPolicyId = $application->subsidy_policy_id;
        $this->trainingCategoryId = $application->training_category_id;
        $this->trainingTitle = $application->training_title;
        $this->provider = $application->provider;
        $this->objectives = $application->objectives;
        $this->trainingStartDate = $application->training_start_date?->format('Y-m-d') ?? '';
        $this->trainingEndDate = $application->training_end_date?->format('Y-m-d') ?? '';
        $this->deliveryMode = $application->delivery_mode;
        $this->location = $application->location ?? '';
        $this->requestedAmount = (string) $application->requested_amount;
        $this->fieldValues = $application->fieldValues->mapWithKeys(fn ($value) => [$value->field_key => $value->value])->all();
    }

    public function updatedSubsidyPolicyId(): void
    {
        $this->fieldValues = [];
    }

    public function saveDraft(): void
    {
        $application = $this->persistDraft();
        session()->flash('success', 'Draft saved. / 草稿已儲存。');
        $this->redirectRoute('applications.edit', $application);
    }

    public function submit(): void
    {
        $application = $this->persistDraft();
        $submitted = app(SubsidyApplicationService::class)->submit($application, auth()->user());
        session()->flash('success', 'Application submitted for approval. / 申請已提交審批。');
        $this->redirectRoute('applications.show', $submitted);
    }

    private function persistDraft(): SubsidyApplication
    {
        $this->validate($this->rules());

        $data = [
            'subsidy_policy_id' => $this->subsidyPolicyId,
            'training_category_id' => $this->trainingCategoryId,
            'training_title' => $this->trainingTitle,
            'provider' => $this->provider,
            'objectives' => $this->objectives,
            'training_start_date' => $this->trainingStartDate,
            'training_end_date' => $this->trainingEndDate,
            'delivery_mode' => $this->deliveryMode,
            'location' => $this->location,
            'requested_amount' => $this->requestedAmount,
        ];

        return app(SubsidyApplicationService::class)->saveDraft(
            auth()->user(),
            $this->applicationId ? SubsidyApplication::findOrFail($this->applicationId) : null,
            $data,
            $this->fieldValues,
            $this->uploads,
        );
    }

    private function rules(): array
    {
        $rules = [
            'subsidyPolicyId' => ['required', 'integer', 'exists:subsidy_policies,id'],
            'trainingCategoryId' => ['required', 'integer', 'exists:training_categories,id'],
            'trainingTitle' => ['required', 'string', 'max:255'],
            'provider' => ['required', 'string', 'max:255'],
            'objectives' => ['required', 'string', 'max:5000'],
            'trainingStartDate' => ['required', 'date'],
            'trainingEndDate' => ['required', 'date', 'after_or_equal:trainingStartDate'],
            'deliveryMode' => ['required', 'in:in_person,online,hybrid'],
            'location' => ['nullable', 'string', 'max:255'],
            'requestedAmount' => ['required', 'numeric', 'min:0.01'],
        ];

        $policy = $this->selectedPolicy();
        foreach ($policy?->fields ?? [] as $field) {
            $rules['fieldValues.'.$field->field_key] = $field->rules();
        }
        foreach ($policy?->documents ?? [] as $document) {
            $allowed = implode(',', $document->allowed_mimes ?: config('subsidy.attachment_extensions'));
            $rules['uploads.'.$document->document_code] = ['nullable', 'file', 'max:'.$document->max_size_kb, 'mimes:'.$allowed];
        }

        return $rules;
    }

    private function selectedPolicy(): ?SubsidyPolicy
    {
        if (! $this->subsidyPolicyId) {
            return null;
        }

        return SubsidyPolicy::query()->with(['fields', 'documents'])->find($this->subsidyPolicyId);
    }

    public function render()
    {
        $policies = app(PolicyEvaluationService::class)->availablePolicies(auth()->user());
        if ($this->subsidyPolicyId && ! $policies->contains('id', $this->subsidyPolicyId)) {
            $current = $this->selectedPolicy();
            if ($current) {
                $policies->push($current);
            }
        }

        return view('livewire.applications.form', [
            'policies' => $policies,
            'categories' => TrainingCategory::query()->where('is_active', true)->orderBy('name_en')->get(),
            'selectedPolicy' => $this->selectedPolicy(),
            'existingAttachments' => $this->applicationId
                ? SubsidyApplication::with('attachments')->find($this->applicationId)?->attachments
                : collect(),
        ])->layout('layouts.app', [
            'title' => $this->applicationId ? 'Edit application / 編輯申請' : 'New application / 新申請',
        ]);
    }
}
