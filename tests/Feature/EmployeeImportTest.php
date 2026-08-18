<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use App\Services\EmployeeImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EmployeeImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_import_creates_users_and_resolves_manager_references(): void
    {
        $department = Department::create(['code' => 'OPS', 'name_en' => 'Operations', 'name_zh' => '營運部']);
        $admin = User::factory()->create(['employee_id' => 'ADM600', 'role' => UserRole::ADMIN]);
        $csv = implode("\n", [
            'employee_id,name,email,role,department_code,manager_employee_id,job_grade,employment_type,is_active',
            'MGR600,Manager,manager@example.com,employee,OPS,,,full_time,1',
            'EMP600,Employee,employee@example.com,employee,OPS,MGR600,G1,full_time,1',
        ]);

        $result = app(EmployeeImportService::class)->import(
            UploadedFile::fake()->createWithContent('employees.csv', $csv),
            $admin,
        );

        $employee = User::where('employee_id', 'EMP600')->firstOrFail();
        $this->assertSame(2, $result['count']);
        $this->assertSame('MGR600', $employee->manager->employee_id);
        $this->assertTrue($employee->must_change_password);
        $this->assertSame($department->id, $employee->department_id);
    }
}
