<?php

namespace Database\Seeders;

use App\Enums\PolicyFieldType;
use App\Enums\PolicyStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\SubsidyPolicy;
use App\Models\SystemSetting;
use App\Models\TrainingCategory;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $seedPassword = env('SEED_DEFAULT_PASSWORD') ?: Str::random(32).'A1!';
        if (! env('SEED_DEFAULT_PASSWORD')) {
            $this->command?->warn('No SEED_DEFAULT_PASSWORD was provided; a random temporary password was generated for seeded accounts.');
            $this->command?->info('Seeded account password: '.$seedPassword);
        }

        $provision = function (array $lookup, array $attributes) use ($seedPassword): User {
            $user = User::firstOrNew($lookup);
            $isNew = ! $user->exists;
            $user->fill($attributes);
            if ($isNew) {
                $user->password = Hash::make($seedPassword);
                $user->must_change_password = true;
            }
            $user->save();

            return $user;
        };

        $operations = Department::updateOrCreate([
            'code' => 'OPS',
        ], [
            'name_en' => 'Operations',
            'name_zh' => '營運部',
            'is_active' => true,
        ]);
        $finance = Department::updateOrCreate([
            'code' => 'FIN',
        ], [
            'name_en' => 'Finance',
            'name_zh' => '財務部',
            'is_active' => true,
        ]);

        $admin = $provision(['email' => 'admin@example.com'], [
            'employee_id' => 'SYS001',
            'name' => 'System Administrator',
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);
        $hr = $provision(['email' => 'hr@example.com'], [
            'employee_id' => 'HR001',
            'name' => 'HR Administrator',
            'role' => UserRole::HR,
            'is_active' => true,
        ]);
        $head = $provision(['email' => 'head@example.com'], [
            'employee_id' => 'MGR001',
            'name' => 'Operations Department Head',
            'role' => UserRole::EMPLOYEE,
            'department_id' => $operations->id,
            'is_active' => true,
        ]);
        $senior = $provision(['email' => 'senior@example.com'], [
            'employee_id' => 'SUP001',
            'name' => 'Training Senior',
            'role' => UserRole::EMPLOYEE,
            'department_id' => $operations->id,
            'manager_id' => $head->id,
            'is_active' => true,
        ]);
        $employee = $provision(['email' => 'employee@example.com'], [
            'employee_id' => 'EMP001',
            'name' => 'Sample Employee',
            'role' => UserRole::EMPLOYEE,
            'department_id' => $operations->id,
            'manager_id' => $senior->id,
            'job_grade' => 'G1',
            'employment_type' => 'full_time',
            'is_active' => true,
        ]);

        $operations->update(['head_user_id' => $head->id]);
        $finance->update(['head_user_id' => $hr->id]);

        TrainingCategory::updateOrCreate(['code' => 'GENERAL'], [
            'name_en' => 'General professional development',
            'name_zh' => '一般專業發展',
            'is_active' => true,
        ]);
        TrainingCategory::updateOrCreate(['code' => 'TECH'], [
            'name_en' => 'Technical skills',
            'name_zh' => '技術技能',
            'is_active' => true,
        ]);

        SystemSetting::setValue('hr_fallback_user_id', $hr->id);
        SystemSetting::setValue('default_locale', 'en');
        SystemSetting::setValue('default_timezone', 'Asia/Hong_Kong');
        SystemSetting::setValue('default_currency', 'HKD');

        $policy = SubsidyPolicy::updateOrCreate(['code' => 'PLACEHOLDER', 'version' => 1], [
            'name_en' => 'Placeholder professional training subsidy',
            'name_zh' => '示例專業培訓津貼',
            'description_en' => 'Replace this seeded policy with the company-approved rules before production use.',
            'description_zh' => '正式使用前請以公司批准的規則取代此示例政策。',
            'status' => PolicyStatus::PUBLISHED,
            'currency' => 'HKD',
            'maximum_per_application' => 10000,
            'reimbursement_percentage' => 80,
            'annual_limit' => 20000,
            'effective_from' => now()->startOfYear(),
            'effective_to' => null,
            'eligibility_rules' => ['departments' => [], 'job_grades' => [], 'employment_types' => [], 'training_categories' => []],
            'created_by' => $admin->id,
        ]);
        $policy->fields()->updateOrCreate(['field_key' => 'learning_outcome'], [
            'label_en' => 'Expected learning outcome',
            'label_zh' => '預期學習成果',
            'field_type' => PolicyFieldType::TEXTAREA,
            'is_required' => true,
            'sort_order' => 1,
        ]);
        $policy->fields()->updateOrCreate(['field_key' => 'business_priority'], [
            'label_en' => 'Business priority',
            'label_zh' => '業務優先級',
            'field_type' => PolicyFieldType::SELECT,
            'options' => ['normal' => 'Normal / 一般', 'high' => 'High / 高'],
            'is_required' => true,
            'sort_order' => 2,
        ]);
        $policy->documents()->updateOrCreate(['document_code' => 'quotation'], [
            'label_en' => 'Course quotation',
            'label_zh' => '課程報價單',
            'allowed_mimes' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'png'],
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $employee->refresh();
    }
}
