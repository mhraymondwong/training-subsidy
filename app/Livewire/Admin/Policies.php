<?php

namespace App\Livewire\Admin;

use App\Enums\PolicyFieldType;
use App\Enums\PolicyStatus;
use App\Models\SubsidyPolicy;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Policies extends Component
{
    public ?int $editingId = null;

    public ?int $clonePolicyId = null;

    public string $code = '';

    public int $version = 1;

    public string $nameEn = '';

    public string $nameZh = '';

    public string $descriptionEn = '';

    public string $descriptionZh = '';

    public string $status = 'draft';

    public string $currency = 'HKD';

    public string $maximumPerApplication = '';

    public string $reimbursementPercentage = '100';

    public string $annualLimit = '';

    public string $effectiveFrom = '';

    public string $effectiveTo = '';

    public string $departments = '';

    public string $jobGrades = '';

    public string $employmentTypes = '';

    public string $trainingCategories = '';

    public string $newFieldKey = '';

    public string $newFieldLabelEn = '';

    public string $newFieldLabelZh = '';

    public string $newFieldType = 'text';

    public string $newFieldOptions = '';

    public bool $newFieldRequired = false;

    public string $newDocumentCode = '';

    public string $newDocumentLabelEn = '';

    public string $newDocumentLabelZh = '';

    public string $newDocumentMimes = 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png';

    public bool $newDocumentRequired = true;

    public function mount(): void
    {
        Gate::authorize('viewAny', SubsidyPolicy::class);
        $this->resetEditor();
    }

    public function edit(int $id): void
    {
        $policy = SubsidyPolicy::with(['fields', 'documents'])->findOrFail($id);
        Gate::authorize('view', $policy);
        $this->fillEditor($policy);
        $this->editingId = $policy->id;
        $this->clonePolicyId = null;
    }

    public function startNewVersion(int $id): void
    {
        $policy = SubsidyPolicy::with(['fields', 'documents'])->findOrFail($id);
        Gate::authorize('create', SubsidyPolicy::class);
        $this->fillEditor($policy);
        $this->editingId = null;
        $this->clonePolicyId = $policy->id;
        $this->version = $policy->version + 1;
        $this->status = PolicyStatus::DRAFT->value;
    }

    public function savePolicy(): void
    {
        Gate::authorize($this->editingId ? 'update' : 'create', $this->editingId ? SubsidyPolicy::findOrFail($this->editingId) : SubsidyPolicy::class);
        $this->validate([
            'code' => ['required', 'string', 'max:50'],
            'version' => ['required', 'integer', 'min:1'],
            'nameEn' => ['required', 'string', 'max:255'],
            'nameZh' => ['required', 'string', 'max:255'],
            'currency' => ['required', 'size:3', 'alpha'],
            'maximumPerApplication' => ['nullable', 'numeric', 'min:0'],
            'reimbursementPercentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'annualLimit' => ['nullable', 'numeric', 'min:0'],
            'effectiveFrom' => ['required', 'date'],
            'effectiveTo' => ['nullable', 'date', 'after_or_equal:effectiveFrom'],
            'status' => ['required', 'in:draft,published,retired'],
        ]);

        $editingPolicy = $this->editingId ? SubsidyPolicy::findOrFail($this->editingId) : null;
        if ($editingPolicy?->status === PolicyStatus::PUBLISHED) {
            $this->addError('status', 'Published policies are immutable. Create a new version or retire it.');

            return;
        }

        $existing = SubsidyPolicy::query()->where('code', $this->code)->where('version', $this->version)->when($this->editingId, fn ($query) => $query->where('id', '!=', $this->editingId))->exists();
        if ($existing) {
            $this->addError('version', 'This policy code and version already exists.');

            return;
        }

        $data = [
            'code' => strtoupper($this->code),
            'version' => $this->version,
            'name_en' => $this->nameEn,
            'name_zh' => $this->nameZh,
            'description_en' => $this->descriptionEn ?: null,
            'description_zh' => $this->descriptionZh ?: null,
            'status' => $this->status,
            'currency' => strtoupper($this->currency),
            'maximum_per_application' => $this->maximumPerApplication ?: null,
            'reimbursement_percentage' => $this->reimbursementPercentage,
            'annual_limit' => $this->annualLimit ?: null,
            'effective_from' => $this->effectiveFrom,
            'effective_to' => $this->effectiveTo ?: null,
            'eligibility_rules' => [
                'departments' => $this->list($this->departments),
                'job_grades' => $this->list($this->jobGrades),
                'employment_types' => $this->list($this->employmentTypes),
                'training_categories' => $this->list($this->trainingCategories),
            ],
            'created_by' => auth()->id(),
        ];
        $policy = $this->editingId ? SubsidyPolicy::findOrFail($this->editingId) : SubsidyPolicy::create($data);
        if ($this->editingId) {
            $policy->update($data);
        }

        if ($this->clonePolicyId) {
            $source = SubsidyPolicy::with(['fields', 'documents'])->findOrFail($this->clonePolicyId);
            foreach ($source->fields as $field) {
                $policy->fields()->create($field->only(['field_key', 'label_en', 'label_zh', 'help_text_en', 'help_text_zh', 'field_type', 'options', 'validation_rules', 'is_required', 'sort_order']));
            }
            foreach ($source->documents as $document) {
                $policy->documents()->create($document->only(['document_code', 'label_en', 'label_zh', 'allowed_mimes', 'max_size_kb', 'is_required', 'sort_order']));
            }
        }

        $this->editingId = $policy->id;
        $this->clonePolicyId = null;
        session()->flash('success', 'Policy saved. / 政策已儲存。');
    }

    public function publish(int $id): void
    {
        $policy = SubsidyPolicy::findOrFail($id);
        Gate::authorize('update', $policy);
        $overlap = SubsidyPolicy::query()
            ->where('code', $policy->code)
            ->where('status', PolicyStatus::PUBLISHED)
            ->where('id', '!=', $policy->id)
            ->whereDate('effective_from', '<=', $policy->effective_to ?? '9999-12-31')
            ->where(function ($query) use ($policy) {
                $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $policy->effective_from);
            })
            ->exists();
        if ($overlap) {
            $this->addError('status', 'Published policies with the same code cannot have overlapping effective dates.');

            return;
        }

        $policy->update(['status' => PolicyStatus::PUBLISHED]);
        session()->flash('success', 'Policy published. / 政策已發布。');
    }

    public function retire(int $id): void
    {
        $policy = SubsidyPolicy::findOrFail($id);
        Gate::authorize('retire', $policy);
        $policy->update(['status' => PolicyStatus::RETIRED]);
        session()->flash('success', 'Policy retired. / 政策已停用。');
    }

    public function addField(): void
    {
        $policy = $this->currentPolicy();
        Gate::authorize('manageFields', $policy);
        $this->validate([
            'newFieldKey' => ['required', 'regex:/^[a-z][a-z0-9_]*$/', 'max:80'],
            'newFieldLabelEn' => ['required', 'string', 'max:255'],
            'newFieldLabelZh' => ['required', 'string', 'max:255'],
            'newFieldType' => ['required', 'in:'.implode(',', array_map(fn ($type) => $type->value, PolicyFieldType::cases()))],
        ]);
        $options = [];
        foreach (array_filter(array_map('trim', explode(',', $this->newFieldOptions))) as $item) {
            [$key, $label] = array_pad(explode('=', $item, 2), 2, $item);
            $options[trim($key)] = trim($label);
        }
        $policy->fields()->create([
            'field_key' => $this->newFieldKey,
            'label_en' => $this->newFieldLabelEn,
            'label_zh' => $this->newFieldLabelZh,
            'field_type' => $this->newFieldType,
            'options' => $options ?: null,
            'is_required' => $this->newFieldRequired,
            'sort_order' => $policy->fields()->count() + 1,
        ]);
        $this->reset(['newFieldKey', 'newFieldLabelEn', 'newFieldLabelZh', 'newFieldOptions']);
        $this->newFieldType = 'text';
        $this->newFieldRequired = false;
    }

    public function addDocument(): void
    {
        $policy = $this->currentPolicy();
        Gate::authorize('manageFields', $policy);
        $this->validate([
            'newDocumentCode' => ['required', 'regex:/^[a-z][a-z0-9_]*$/', 'max:80'],
            'newDocumentLabelEn' => ['required', 'string', 'max:255'],
            'newDocumentLabelZh' => ['required', 'string', 'max:255'],
            'newDocumentMimes' => ['required', 'string'],
        ]);
        $policy->documents()->create([
            'document_code' => $this->newDocumentCode,
            'label_en' => $this->newDocumentLabelEn,
            'label_zh' => $this->newDocumentLabelZh,
            'allowed_mimes' => $this->list($this->newDocumentMimes),
            'is_required' => $this->newDocumentRequired,
            'sort_order' => $policy->documents()->count() + 1,
        ]);
        $this->reset(['newDocumentCode', 'newDocumentLabelEn', 'newDocumentLabelZh']);
        $this->newDocumentMimes = 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png';
        $this->newDocumentRequired = true;
    }

    public function newPolicy(): void
    {
        $this->resetEditor();
    }

    private function currentPolicy(): SubsidyPolicy
    {
        if (! $this->editingId) {
            throw new \RuntimeException('Save the policy before adding fields or documents.');
        }

        return SubsidyPolicy::findOrFail($this->editingId);
    }

    private function fillEditor(SubsidyPolicy $policy): void
    {
        $this->code = $policy->code;
        $this->version = $policy->version;
        $this->nameEn = $policy->name_en;
        $this->nameZh = $policy->name_zh;
        $this->descriptionEn = $policy->description_en ?? '';
        $this->descriptionZh = $policy->description_zh ?? '';
        $this->status = $policy->status->value;
        $this->currency = $policy->currency;
        $this->maximumPerApplication = (string) ($policy->maximum_per_application ?? '');
        $this->reimbursementPercentage = (string) $policy->reimbursement_percentage;
        $this->annualLimit = (string) ($policy->annual_limit ?? '');
        $this->effectiveFrom = $policy->effective_from?->format('Y-m-d') ?? '';
        $this->effectiveTo = $policy->effective_to?->format('Y-m-d') ?? '';
        $rules = $policy->eligibility_rules ?? [];
        $this->departments = implode(',', $rules['departments'] ?? []);
        $this->jobGrades = implode(',', $rules['job_grades'] ?? []);
        $this->employmentTypes = implode(',', $rules['employment_types'] ?? []);
        $this->trainingCategories = implode(',', $rules['training_categories'] ?? []);
    }

    private function resetEditor(): void
    {
        $this->reset([
            'editingId', 'clonePolicyId', 'code', 'nameEn', 'nameZh', 'descriptionEn', 'descriptionZh',
            'maximumPerApplication', 'annualLimit', 'departments', 'jobGrades', 'employmentTypes', 'trainingCategories',
        ]);
        $this->version = 1;
        $this->status = PolicyStatus::DRAFT->value;
        $this->currency = config('subsidy.default_currency', 'HKD');
        $this->reimbursementPercentage = '100';
        $this->effectiveFrom = now()->format('Y-m-d');
        $this->effectiveTo = '';
    }

    private function list(string $value): array
    {
        return array_values(array_filter(array_map(fn ($item) => trim(strtolower($item)), explode(',', $value))));
    }

    public function render()
    {
        return view('livewire.admin.policies', [
            'policies' => SubsidyPolicy::with(['fields', 'documents'])->orderBy('code')->orderByDesc('version')->get(),
            'selectedPolicy' => $this->editingId ? SubsidyPolicy::with(['fields', 'documents'])->find($this->editingId) : null,
            'fieldTypes' => PolicyFieldType::cases(),
        ])->layout('layouts.app', [
            'title' => 'Subsidy policies / 津貼政策',
        ]);
    }
}
