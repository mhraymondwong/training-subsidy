<?php

namespace App\Livewire\Admin;

use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Departments extends Component
{
    public ?int $editingId = null;

    public string $code = '';

    public string $nameEn = '';

    public string $nameZh = '';

    public string $headUserId = '';

    public bool $isActive = true;

    public function edit(int $id): void
    {
        $department = Department::findOrFail($id);
        Gate::authorize('update', $department);
        $this->editingId = $department->id;
        $this->code = $department->code;
        $this->nameEn = $department->name_en;
        $this->nameZh = $department->name_zh;
        $this->headUserId = (string) ($department->head_user_id ?? '');
        $this->isActive = $department->is_active;
    }

    public function save(): void
    {
        $department = $this->editingId ? Department::findOrFail($this->editingId) : null;
        Gate::authorize($department ? 'update' : 'create', $department ?? Department::class);
        $this->validate([
            'code' => ['required', 'string', 'max:50', 'unique:departments,code,'.$this->editingId],
            'nameEn' => ['required', 'string', 'max:255'],
            'nameZh' => ['required', 'string', 'max:255'],
            'headUserId' => ['nullable', 'exists:users,id'],
        ]);

        $data = [
            'code' => strtoupper($this->code),
            'name_en' => $this->nameEn,
            'name_zh' => $this->nameZh,
            'head_user_id' => $this->headUserId ?: null,
            'is_active' => $this->isActive,
        ];
        $department ? $department->update($data) : Department::create($data);
        session()->flash('success', 'Department saved. / 部門已儲存。');
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->reset(['editingId', 'code', 'nameEn', 'nameZh', 'headUserId']);
        $this->isActive = true;
    }

    public function render()
    {
        Gate::authorize('viewAny', Department::class);

        return view('livewire.admin.departments', [
            'departments' => Department::with('head')->orderBy('code')->get(),
            'users' => User::where('is_active', true)->orderBy('name')->get(),
        ])->layout('layouts.app', [
            'title' => 'Departments / 部門',
        ]);
    }
}
