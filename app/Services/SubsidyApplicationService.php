<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\AuditAction;
use App\Enums\PolicyStatus;
use App\Models\SubsidyApplication;
use App\Models\SubsidyApplicationAttachment;
use App\Models\SubsidyPolicy;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubsidyApplicationService
{
    public function __construct(
        private readonly PolicyEvaluationService $policyEvaluationService,
        private readonly ApprovalWorkflowService $approvalWorkflowService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function saveDraft(
        User $applicant,
        ?SubsidyApplication $application,
        array $data,
        array $fieldValues = [],
        array $uploads = [],
    ): SubsidyApplication {
        return DB::transaction(function () use ($applicant, $application, $data, $fieldValues, $uploads) {
            if ($application && ($application->applicant_id !== $applicant->id || ! $application->isEditable())) {
                throw ValidationException::withMessages(['application' => 'This application cannot be edited.']);
            }

            $policy = SubsidyPolicy::query()->with(['fields', 'documents'])->findOrFail($data['subsidy_policy_id']);
            if ($policy->status !== PolicyStatus::PUBLISHED) {
                throw ValidationException::withMessages(['subsidy_policy_id' => 'Only published subsidy policies can be used.']);
            }

            $application ??= new SubsidyApplication([
                'application_number' => $this->nextApplicationNumber(),
                'applicant_id' => $applicant->id,
                'status' => ApplicationStatus::DRAFT,
                'approval_round' => 0,
            ]);

            $application->fill([
                'subsidy_policy_id' => $policy->id,
                'policy_version' => $policy->version,
                'policy_snapshot' => $this->policyEvaluationService->snapshot($policy),
                'training_category_id' => $data['training_category_id'] ?? null,
                'training_title' => $data['training_title'] ?? '',
                'provider' => $data['provider'] ?? '',
                'objectives' => $data['objectives'] ?? '',
                'training_start_date' => $data['training_start_date'] ?? null,
                'training_end_date' => $data['training_end_date'] ?? null,
                'delivery_mode' => $data['delivery_mode'] ?? '',
                'location' => $data['location'] ?? null,
                'requested_amount' => $data['requested_amount'] ?? 0,
                'currency' => $policy->currency,
            ]);
            $application->save();

            foreach ($fieldValues as $key => $value) {
                $field = $policy->fields->firstWhere('field_key', $key);
                if (! $field) {
                    continue;
                }

                $application->fieldValues()->updateOrCreate(
                    ['field_key' => $key],
                    ['subsidy_policy_field_id' => $field->id, 'value' => $value],
                );
            }

            foreach ($uploads as $documentCode => $upload) {
                if (! $upload instanceof UploadedFile) {
                    continue;
                }

                $document = $policy->documents->firstWhere('document_code', $documentCode);
                if (! $document) {
                    throw ValidationException::withMessages(['attachments' => 'The selected document type is not valid for this policy.']);
                }

                $this->replaceAttachment($application, $document, $upload, $applicant);
            }

            return $application->fresh(['policy', 'fieldValues', 'attachments']);
        });
    }

    public function submit(SubsidyApplication $application, User $actor): SubsidyApplication
    {
        $application->loadMissing(['applicant', 'policy.fields', 'policy.documents', 'fieldValues', 'attachments', 'trainingCategory']);
        $fieldValues = $application->fieldValues->mapWithKeys(fn ($value) => [$value->field_key => $value->value])->all();
        $commonData = [
            'application_id' => $application->id,
            'training_start_date' => $application->training_start_date?->toDateString(),
            'training_end_date' => $application->training_end_date?->toDateString(),
            'training_category_code' => $application->trainingCategory?->code,
            'requested_amount' => $application->requested_amount,
        ];
        $evaluation = $this->policyEvaluationService->validateForSubmission(
            $application->applicant,
            $application->policy,
            $commonData,
            $fieldValues,
            $application->attachments,
        );

        $application->update([
            'eligible_amount' => $evaluation['eligible_amount'],
            'currency' => $evaluation['currency'],
            'policy_snapshot' => $evaluation['policy_snapshot'],
        ]);

        return $this->approvalWorkflowService->submit($application->fresh(), $actor);
    }

    public function withdraw(SubsidyApplication $application, User $actor, ?string $reason = null): SubsidyApplication
    {
        return DB::transaction(function () use ($application, $actor, $reason) {
            $locked = SubsidyApplication::query()->lockForUpdate()->findOrFail($application->id);
            if ($locked->applicant_id !== $actor->id || ! $locked->isPending()) {
                throw ValidationException::withMessages(['application' => 'Only your pending applications can be withdrawn.']);
            }

            $fromStatus = $locked->status->value;
            $locked->update([
                'status' => ApplicationStatus::WITHDRAWN,
                'withdrawn_at' => now(),
                'last_decision_comment' => $reason,
            ]);
            $locked->statusHistory()->create([
                'actor_id' => $actor->id,
                'from_status' => $fromStatus,
                'to_status' => ApplicationStatus::WITHDRAWN->value,
                'comment' => $reason,
            ]);
            $this->auditLogService->log($actor, AuditAction::WITHDRAWN, $locked, null, $locked->fresh()->toArray());

            return $locked->fresh();
        });
    }

    private function replaceAttachment(SubsidyApplication $application, $document, UploadedFile $upload, User $actor): void
    {
        $maxSize = min($document->max_size_kb, (int) config('subsidy.attachment_max_kb', 10240));
        $allowedMimes = $document->allowed_mimes ?: ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
        $extension = strtolower($upload->getClientOriginalExtension());

        if ($upload->getSize() > $maxSize * 1024 || ! in_array($extension, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'attachments' => "The {$document->document_code} file is too large or uses an unsupported file type.",
            ]);
        }

        $existing = $application->attachments()->where('document_code', $document->document_code)->first();
        if ($existing) {
            Storage::disk($existing->disk)->delete($existing->path);
            $existing->delete();
        }

        $path = $upload->store('subsidy-applications/'.$application->id, 'local');
        SubsidyApplicationAttachment::create([
            'subsidy_application_id' => $application->id,
            'subsidy_policy_document_id' => $document->id,
            'document_code' => $document->document_code,
            'disk' => 'local',
            'path' => $path,
            'original_name' => Str::limit($upload->getClientOriginalName(), 180, ''),
            'mime_type' => $upload->getMimeType() ?: 'application/octet-stream',
            'size' => $upload->getSize(),
            'uploaded_by' => $actor->id,
        ]);
    }

    private function nextApplicationNumber(): string
    {
        do {
            $number = 'TS-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (SubsidyApplication::query()->where('application_number', $number)->exists());

        return $number;
    }
}
