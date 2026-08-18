<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\PolicyFieldType;
use App\Enums\PolicyStatus;
use App\Models\Department;
use App\Models\SubsidyApplication;
use App\Models\SubsidyPolicy;
use App\Models\SystemSetting;
use App\Models\TrainingCategory;
use App\Models\User;
use App\Services\SubsidyApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ApplicationSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_submission_rejects_missing_required_policy_field(): void
    {
        [$employee, $policy, $application] = $this->fixture();
        $policy->fields()->create([
            'field_key' => 'justification',
            'label_en' => 'Justification',
            'label_zh' => '理據',
            'field_type' => PolicyFieldType::TEXTAREA,
            'is_required' => true,
        ]);

        $this->expectException(ValidationException::class);
        app(SubsidyApplicationService::class)->submit($application, $employee);
    }

    public function test_submission_calculates_eligible_amount_and_creates_pending_round(): void
    {
        [$employee, $policy, $application] = $this->fixture();
        $department = $employee->department;
        $head = User::factory()->create(['employee_id' => 'HEAD400', 'department_id' => $department->id]);
        $senior = User::factory()->create(['employee_id' => 'SUP400', 'department_id' => $department->id]);
        $hr = User::factory()->create(['employee_id' => 'HR400', 'role' => 'hr']);
        $department->update(['head_user_id' => $head->id]);
        $employee->update(['manager_id' => $senior->id]);
        SystemSetting::setValue('hr_fallback_user_id', $hr->id);

        $submitted = app(SubsidyApplicationService::class)->submit($application, $employee);

        $this->assertSame(ApplicationStatus::PENDING_SENIOR, $submitted->status);
        $this->assertSame('800.00', $submitted->eligible_amount);
        $this->assertSame(1, $submitted->approval_round);
        $this->assertCount(3, $submitted->approvalSteps);
    }

    private function fixture(): array
    {
        $department = Department::create(['code' => 'OPS', 'name_en' => 'Operations', 'name_zh' => '營運部']);
        $employee = User::factory()->create(['employee_id' => 'EMP400', 'department_id' => $department->id]);
        $category = TrainingCategory::create(['code' => 'TECH', 'name_en' => 'Technical', 'name_zh' => '技術']);
        $policy = SubsidyPolicy::create([
            'code' => 'SUB-400',
            'version' => 1,
            'name_en' => 'Submission policy',
            'name_zh' => '申請政策',
            'status' => PolicyStatus::PUBLISHED,
            'currency' => 'HKD',
            'maximum_per_application' => 1000,
            'reimbursement_percentage' => 80,
            'effective_from' => now()->subDay(),
            'eligibility_rules' => [],
        ]);
        $application = SubsidyApplication::create([
            'application_number' => 'TS-SUB-400',
            'applicant_id' => $employee->id,
            'subsidy_policy_id' => $policy->id,
            'policy_version' => 1,
            'policy_snapshot' => [],
            'training_category_id' => $category->id,
            'training_title' => 'Laravel course',
            'provider' => 'Provider',
            'objectives' => 'Improve skills',
            'training_start_date' => now()->addMonth(),
            'training_end_date' => now()->addMonth()->addDay(),
            'delivery_mode' => 'online',
            'requested_amount' => 1000,
            'currency' => 'HKD',
            'status' => ApplicationStatus::DRAFT,
        ]);

        return [$employee, $policy, $application];
    }
}
