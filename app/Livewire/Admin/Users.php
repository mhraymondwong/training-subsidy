<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class Users extends Component
{
    use WithPagination;

    public ?int $editingId = null;

    public string $employeeId = '';

    public string $name = '';

    public string $email = '';

    public string $role = 'employee';

    public string $departmentId = '';

    public string $managerId = '';

    public string $jobGrade = '';

    public string $employmentType = '';

    public bool $isActive = true;

    public string $temporaryPassword = '';

    public string $generatedPassword = '';

    public function edit(int $id): void
    {
        $user = User::findOrFail($id);
        Gate::authorize('update', $user);
        $this->editingId = $user->id;
        $this->employeeId = $user->employee_id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role->value;
        $this->departmentId = (string) ($user->department_id ?? '');
        $this->managerId = (string) ($user->manager_id ?? '');
        $this->jobGrade = $user->job_grade ?? '';
        $this->employmentType = $user->employment_type ?? '';
        $this->isActive = $user->is_active;
        $this->temporaryPassword = '';
    }

    public function save(): void
    {
        $user = $this->editingId ? User::findOrFail($this->editingId) : null;
        Gate::authorize($user ? 'update' : 'create', $user ?? User::class);
        $this->validate([
            'employeeId' => ['required', 'string', 'max:50', 'unique:users,employee_id,'.$this->editingId],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$this->editingId],
            'role' => ['required', 'in:'.implode(',', array_map(fn ($role) => $role->value, UserRole::cases()))],
            'departmentId' => ['nullable', 'exists:departments,id'],
            'managerId' => ['nullable', 'exists:users,id'],
            'jobGrade' => ['nullable', 'string', 'max:50'],
            'employmentType' => ['nullable', 'string', 'max:50'],
            'temporaryPassword' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:12'],
        ]);

        $data = [
            'employee_id' => $this->employeeId,
            'name' => $this->name,
            'email' => $this->email,
            'role' => UserRole::from($this->role),
            'department_id' => $this->departmentId ?: null,
            'manager_id' => $this->managerId ?: null,
            'job_grade' => $this->jobGrade ?: null,
            'employment_type' => $this->employmentType ?: null,
            'is_active' => $this->isActive,
        ];

        if (! $user) {
            $this->generatedPassword = $this->temporaryPassword ?: Str::random(16).'A1!';
            $data['password'] = Hash::make($this->generatedPassword);
            $data['must_change_password'] = true;
            User::create($data);
            session()->flash('success', 'User created. Temporary password: '.$this->generatedPassword);
        } else {
            if ($this->temporaryPassword !== '') {
                $data['password'] = Hash::make($this->temporaryPassword);
                $data['must_change_password'] = true;
            }
            $user->update($data);
            session()->flash('success', 'User updated. / 使用者已更新。');
        }

        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'employeeId', 'name', 'email', 'departmentId', 'managerId', 'jobGrade', 'employmentType', 'temporaryPassword', 'generatedPassword']);
        $this->role = UserRole::EMPLOYEE->value;
        $this->isActive = true;
    }

    public function render()
    {
        return view('livewire.admin.users', [
            'users' => User::with(['department', 'manager'])->orderBy('name')->paginate(15),
            'departments' => Department::where('is_active', true)->orderBy('name_en')->get(),
            'managers' => User::where('is_active', true)->orderBy('name')->get(),
            'roles' => UserRole::cases(),
        ])->layout('layouts.app', [
            'title' => 'User administration / 使用者管理',
        ]);
    }
}
