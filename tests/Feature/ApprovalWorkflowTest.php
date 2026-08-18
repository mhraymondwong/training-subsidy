<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStepStatus;
use App\Enums\PolicyStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\SubsidyApplication;
use App\Models\SubsidyPolicy;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ApprovalWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_approval_moves_sequentially_and_final_hr_decision_approves_application(): void
    {
        [$employee, $senior, $head, $hr, $application] = $this->applicationFixture();
        $service = app(ApprovalWorkflowService::class);

        $submitted = $service->submit($application, $employee);
        $this->assertSame(ApplicationStatus::PENDING_SENIOR, $submitted->status);
        $this->assertSame(3, $submitted->approvalSteps->count());
        $this->assertSame(ApprovalStepStatus::PENDING, $submitted->approvalSteps->first()->status);

        $service->approve($submitted->approvalSteps->first(), $senior);
        $submitted->refresh();
        $this->assertSame(ApplicationStatus::PENDING_DEPARTMENT_HEAD, $submitted->status);

        $departmentStep = $submitted->approvalSteps()->where('approver_id', $head->id)->firstOrFail();
        $service->approve($departmentStep, $head);
        $submitted->refresh();
        $this->assertSame(ApplicationStatus::PENDING_HR, $submitted->status);

        $hrStep = $submitted->approvalSteps()->where('approver_id', $hr->id)->firstOrFail();
        $service->approve($hrStep, $hr);
        $submitted->refresh();

        $this->assertSame(ApplicationStatus::APPROVED, $submitted->status);
        $this->assertSame('800.00', $submitted->approved_amount);
    }

    public function test_rejection_requires_reason_and_resubmission_starts_a_new_round(): void
    {
        [$employee, $senior, $head, $hr, $application] = $this->applicationFixture();
        $service = app(ApprovalWorkflowService::class);
        $submitted = $service->submit($application, $employee);
        $seniorStep = $submitted->approvalSteps->first();

        $this->expectException(\DomainException::class);
        $service->reject($seniorStep, $senior, '');
    }

    public function test_rejection_preserves_the_old_round_and_resubmission_creates_the_next_round(): void
    {
        [$employee, $senior, $head, $hr, $application] = $this->applicationFixture();
        $service = app(ApprovalWorkflowService::class);
        $submitted = $service->submit($application, $employee);
        $seniorStep = $submitted->approvalSteps->first();

        $service->reject($seniorStep, $senior, 'Please add the course outline.');
        $submitted->refresh();
        $this->assertSame(ApplicationStatus::REJECTED, $submitted->status);

        $resubmitted = $service->submit($submitted, $employee);
        $this->assertSame(2, $resubmitted->approval_round);
        $this->assertSame(6, $resubmitted->approvalSteps()->count());
        $this->assertSame(ApprovalStepStatus::PENDING, $resubmitted->approvalSteps()->where('approval_round', 2)->firstOrFail()->status);
        $this->assertSame(ApprovalStepStatus::VOID, $resubmitted->approvalSteps()->where('approval_round', 1)->where('step_order', 2)->firstOrFail()->status);
    }

    public function test_missing_manager_uses_a_distinct_hr_fallback(): void
    {
        [$employee, $senior, $head, $hr, $application] = $this->applicationFixture(false);
        $resolved = app(ApprovalWorkflowService::class)->resolveApprovers($employee);

        $this->assertSame($hr->id, $resolved['senior']->id);
        $this->assertSame($head->id, $resolved['department_head']->id);
        $this->assertNotSame($resolved['senior']->id, $resolved['hr']->id);
    }

    private function applicationFixture(bool $withManager = true): array
    {
        $department = Department::create(['code' => 'OPS', 'name_en' => 'Operations', 'name_zh' => '營運部']);
        $employee = User::factory()->create(['employee_id' => 'EMP200', 'department_id' => $department->id]);
        $head = User::factory()->create(['employee_id' => 'MGR200', 'department_id' => $department->id]);
        $senior = User::factory()->create(['employee_id' => 'SUP200', 'department_id' => $department->id]);
        $hr = User::factory()->create(['employee_id' => 'HR200', 'role' => UserRole::HR]);
        User::factory()->create(['employee_id' => 'HR201', 'role' => UserRole::HR]);
        $department->update(['head_user_id' => $head->id]);
        if ($withManager) {
            $employee->update(['manager_id' => $senior->id]);
        }
        SystemSetting::setValue('hr_fallback_user_id', $hr->id);

        $policy = SubsidyPolicy::create([
            'code' => 'FLOW-200',
            'version' => 1,
            'name_en' => 'Workflow policy',
            'name_zh' => '流程政策',
            'status' => PolicyStatus::PUBLISHED,
            'currency' => 'HKD',
            'maximum_per_application' => 1000,
            'reimbursement_percentage' => 100,
            'effective_from' => now()->subDay(),
            'eligibility_rules' => [],
        ]);
        $application = SubsidyApplication::create([
            'application_number' => 'TS-FLOW-200',
            'applicant_id' => $employee->id,
            'subsidy_policy_id' => $policy->id,
            'policy_version' => 1,
            'policy_snapshot' => [],
            'training_title' => 'Workflow training',
            'provider' => 'Provider',
            'objectives' => 'Improve skills',
            'training_start_date' => now()->addMonth(),
            'training_end_date' => now()->addMonth()->addDay(),
            'delivery_mode' => 'online',
            'requested_amount' => 800,
            'eligible_amount' => 800,
            'currency' => 'HKD',
            'status' => ApplicationStatus::DRAFT,
        ]);

        return [$employee, $senior, $head, $hr, $application];
    }
}
