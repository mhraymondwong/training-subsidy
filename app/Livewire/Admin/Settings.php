<?php

namespace App\Livewire\Admin;

use App\Models\Department;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class Settings extends Component
{
    public string $fallbackUserId = '';

    public string $defaultLocale = 'en';

    public string $defaultTimezone = 'Asia/Hong_Kong';

    public string $defaultCurrency = 'HKD';

    public function mount(): void
    {
        Gate::authorize('viewAny', Department::class);
        $this->fallbackUserId = (string) (SystemSetting::getValue('hr_fallback_user_id') ?? '');
        $this->defaultLocale = (string) (SystemSetting::getValue('default_locale', 'en'));
        $this->defaultTimezone = (string) (SystemSetting::getValue('default_timezone', 'Asia/Hong_Kong'));
        $this->defaultCurrency = (string) (SystemSetting::getValue('default_currency', 'HKD'));
    }

    public function save(): void
    {
        $this->validate([
            'fallbackUserId' => ['required', 'exists:users,id'],
            'defaultLocale' => ['required', 'in:en,zh_CN'],
            'defaultTimezone' => ['required', 'timezone'],
            'defaultCurrency' => ['required', 'size:3', 'alpha'],
        ]);

        $fallback = User::whereKey($this->fallbackUserId)->where('role', 'hr')->where('is_active', true)->exists();
        if (! $fallback) {
            $this->addError('fallbackUserId', 'The fallback must be an active HR user.');

            return;
        }

        SystemSetting::setValue('hr_fallback_user_id', (int) $this->fallbackUserId);
        SystemSetting::setValue('default_locale', $this->defaultLocale);
        SystemSetting::setValue('default_timezone', $this->defaultTimezone);
        SystemSetting::setValue('default_currency', strtoupper($this->defaultCurrency));
        session()->flash('success', 'Settings saved. / 設定已儲存。');
    }

    public function render()
    {
        return view('livewire.admin.settings', [
            'hrUsers' => User::where('role', 'hr')->where('is_active', true)->orderBy('name')->get(),
        ])->layout('layouts.app', [
            'title' => 'System settings / 系統設定',
        ]);
    }
}
