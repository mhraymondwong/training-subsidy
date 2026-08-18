<?php

namespace App\Livewire\Admin;

use App\Models\User;
use App\Services\EmployeeImportService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithFileUploads;

class EmployeeImport extends Component
{
    use WithFileUploads;

    public $file;

    public ?int $importedCount = null;

    public function import(): void
    {
        Gate::authorize('create', User::class);
        $this->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $result = app(EmployeeImportService::class)->import($this->file, auth()->user());
        $this->importedCount = $result['count'];
        $this->reset('file');
        session()->flash('success', "Imported {$this->importedCount} employee records. / 已匯入 {$this->importedCount} 筆員工資料。");
    }

    public function render()
    {
        Gate::authorize('create', User::class);

        return view('livewire.admin.employee-import')->layout('layouts.app', [
            'title' => 'Employee import / 員工匯入',
        ]);
    }
}
