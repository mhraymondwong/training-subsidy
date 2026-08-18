<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmployeeImportService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function import(UploadedFile|string $source, User $actor): array
    {
        $path = $source instanceof UploadedFile ? $source->getRealPath() : $source;
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'The CSV file could not be opened.']);
        }

        $headers = array_map(fn ($header) => strtolower(trim((string) $header)), fgetcsv($handle) ?: []);
        $required = ['employee_id', 'name', 'email', 'role', 'department_code', 'manager_employee_id', 'job_grade', 'employment_type', 'is_active'];
        $missing = array_diff($required, $headers);
        if ($missing !== []) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => 'Missing CSV columns: '.implode(', ', $missing).'.']);
        }

        $rows = [];
        $errors = [];
        $line = 1;
        while (($values = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($values, static fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $row = array_pad(array_combine($headers, array_pad($values, count($headers), null)) ?: [], count($headers), null);
            $row = array_map(static fn ($value) => trim((string) $value), $row);
            $role = UserRole::tryFrom($row['role']);
            $department = Department::query()->where('code', $row['department_code'])->first();

            if ($row['employee_id'] === '' || $row['name'] === '' || ! filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Line {$line}: employee ID, name, and a valid email are required.";
            }
            if (! $role) {
                $errors[] = "Line {$line}: invalid role '{$row['role']}'.";
            }
            if (! $department) {
                $errors[] = "Line {$line}: department '{$row['department_code']}' does not exist.";
            }

            $rows[] = $row + ['department' => $department, 'line' => $line, 'role_enum' => $role];
        }
        fclose($handle);

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        return DB::transaction(function () use ($rows, $actor) {
            $users = [];
            foreach ($rows as $row) {
                $user = User::query()->where('employee_id', $row['employee_id'])->first();
                $attributes = [
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'role' => $row['role_enum'],
                    'department_id' => $row['department']->id,
                    'job_grade' => $row['job_grade'] ?: null,
                    'employment_type' => $row['employment_type'] ?: null,
                    'is_active' => $row['is_active'] === '' || filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN),
                ];

                if (! $user) {
                    $attributes['password'] = Hash::make(Str::random(32));
                    $attributes['must_change_password'] = true;
                    $user = User::create(['employee_id' => $row['employee_id'], ...$attributes]);
                } else {
                    $user->update($attributes);
                }

                $users[$row['employee_id']] = $user;
            }

            foreach ($rows as $row) {
                $managerEmployeeId = $row['manager_employee_id'] ?? '';
                $managerId = $managerEmployeeId === ''
                    ? null
                    : ($users[$managerEmployeeId]->id ?? User::query()->where('employee_id', $managerEmployeeId)->value('id'));

                $users[$row['employee_id']]->update(['manager_id' => $managerId]);
            }

            $this->auditLogService->log($actor, AuditAction::IMPORTED, null, null, ['count' => count($users)], ['source' => 'employee_csv']);

            return ['count' => count($users), 'users' => collect($users)->values()];
        });
    }
}
