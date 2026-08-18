<?php

namespace Tests\Unit;

use App\Enums\PolicyStatus;
use App\Models\SubsidyApplication;
use App\Models\SubsidyPolicy;
use App\Models\User;
use App\Services\PolicyEvaluationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolicyEvaluationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_applies_percentage_and_per_application_cap(): void
    {
        $employee = User::factory()->create(['employee_id' => 'EMP100']);
        $policy = $this->policy(['maximum_per_application' => 500, 'reimbursement_percentage' => 80]);

        $amount = app(PolicyEvaluationService::class)->calculateEligibleAmount($employee, $policy, 1000, now()->year);

        $this->assertSame(500.0, $amount);
    }

    public function test_it_respects_remaining_annual_limit(): void
    {
        $employee = User::factory()->create(['employee_id' => 'EMP101']);
        $policy = $this->policy(['maximum_per_application' => 5000, 'reimbursement_percentage' => 100, 'annual_limit' => 1000]);
        SubsidyApplication::create([
            'application_number' => 'TS-USED-001',
            'applicant_id' => $employee->id,
            'subsidy_policy_id' => $policy->id,
            'policy_version' => $policy->version,
            'policy_snapshot' => [],
            'training_title' => 'Existing course',
            'provider' => 'Provider',
            'objectives' => 'Existing',
            'training_start_date' => now()->startOfYear()->addDay(),
            'training_end_date' => now()->startOfYear()->addDays(2),
            'delivery_mode' => 'online',
            'requested_amount' => 800,
            'eligible_amount' => 800,
            'currency' => 'HKD',
            'status' => 'approved',
        ]);

        $amount = app(PolicyEvaluationService::class)->calculateEligibleAmount($employee, $policy, 500, now()->year);

        $this->assertSame(200.0, $amount);
    }

    private function policy(array $overrides = []): SubsidyPolicy
    {
        return SubsidyPolicy::create(array_merge([
            'code' => 'TEST-'.fake()->unique()->numerify('###'),
            'version' => 1,
            'name_en' => 'Test policy',
            'name_zh' => '測試政策',
            'status' => PolicyStatus::PUBLISHED,
            'currency' => 'HKD',
            'maximum_per_application' => 10000,
            'reimbursement_percentage' => 100,
            'annual_limit' => null,
            'effective_from' => now()->subDay(),
            'effective_to' => null,
            'eligibility_rules' => [],
        ], $overrides));
    }
}
