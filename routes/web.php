<?php

use App\Http\Controllers\SubsidyApplicationAttachmentController;
use App\Livewire\Admin\Departments;
use App\Livewire\Admin\EmployeeImport;
use App\Livewire\Admin\Policies;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Users;
use App\Livewire\Applications\Form;
use App\Livewire\Applications\Index;
use App\Livewire\Applications\Show;
use App\Livewire\Approvals\Queue;
use App\Livewire\Auth\ForcePasswordChange;
use App\Livewire\Auth\Login;
use App\Livewire\Dashboard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::middleware(['auth', 'active', 'force-password-change'])->group(function () {
    Route::get('/', Dashboard::class)->name('dashboard');
    Route::get('/password/change', ForcePasswordChange::class)->name('password.change');
    Route::post('/locale', function (Request $request) {
        $locale = $request->string('locale')->toString();
        abort_unless(array_key_exists($locale, config('subsidy.locales', [])), 422);
        $request->session()->put('locale', $locale);

        return back();
    })->name('locale.switch');

    Route::get('/applications', Index::class)->name('applications.index');
    Route::get('/applications/create', Form::class)->name('applications.create');
    Route::get('/applications/{application}/edit', Form::class)->name('applications.edit');
    Route::get('/applications/{application}', Show::class)->name('applications.show');
    Route::get('/attachments/{attachment}/download', [SubsidyApplicationAttachmentController::class, 'download'])->name('attachments.download');
    Route::get('/approvals', Queue::class)->name('approvals.queue');

    Route::middleware('role:hr,admin')->prefix('admin')->group(function () {
        Route::get('/policies', Policies::class)->name('admin.policies');
        Route::get('/departments', Departments::class)->name('admin.departments');
        Route::get('/settings', Settings::class)->name('admin.settings');
        Route::get('/employees/import', EmployeeImport::class)->name('admin.employee-import');
    });

    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/users', Users::class)->name('admin.users');
    });
});
