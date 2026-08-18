<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\PolicyStatus;
use App\Models\SubsidyApplication;
use App\Models\SubsidyApplicationAttachment;
use App\Models\SubsidyPolicy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unrelated_employee_cannot_download_an_attachment(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['employee_id' => 'EMP500']);
        $other = User::factory()->create(['employee_id' => 'EMP501']);
        $policy = SubsidyPolicy::create([
            'code' => 'ATT-500',
            'version' => 1,
            'name_en' => 'Attachment policy',
            'name_zh' => '文件政策',
            'status' => PolicyStatus::PUBLISHED,
            'currency' => 'HKD',
            'reimbursement_percentage' => 100,
            'effective_from' => now()->subDay(),
            'eligibility_rules' => [],
        ]);
        $application = SubsidyApplication::create([
            'application_number' => 'TS-ATT-500',
            'applicant_id' => $owner->id,
            'subsidy_policy_id' => $policy->id,
            'policy_version' => 1,
            'policy_snapshot' => [],
            'training_title' => 'Private training',
            'provider' => 'Provider',
            'objectives' => 'Test private access',
            'training_start_date' => now()->addMonth(),
            'training_end_date' => now()->addMonth()->addDay(),
            'delivery_mode' => 'online',
            'requested_amount' => 100,
            'currency' => 'HKD',
            'status' => ApplicationStatus::DRAFT,
        ]);
        Storage::disk('local')->put('subsidy-applications/'.$application->id.'/secret.pdf', 'private');
        $attachment = SubsidyApplicationAttachment::create([
            'subsidy_application_id' => $application->id,
            'document_code' => 'quotation',
            'disk' => 'local',
            'path' => 'subsidy-applications/'.$application->id.'/secret.pdf',
            'original_name' => 'secret.pdf',
            'mime_type' => 'application/pdf',
            'size' => 7,
            'uploaded_by' => $owner->id,
        ]);

        $this->actingAs($other)->get(route('attachments.download', $attachment))->assertForbidden();
        $this->actingAs($owner)->get(route('attachments.download', $attachment))->assertOk();
    }
}
