<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class ForcePasswordChange extends Component
{
    public string $currentPassword = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public function updatePassword(): void
    {
        $this->validate([
            'currentPassword' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'same:passwordConfirmation'],
        ]);

        auth()->user()->update([
            'password' => Hash::make($this->password),
            'must_change_password' => false,
        ]);

        $this->reset('currentPassword', 'password', 'passwordConfirmation');
        session()->flash('success', 'Your password has been updated. / 密碼已更新。');
        $this->redirectRoute('dashboard');
    }

    public function render()
    {
        return view('livewire.auth.force-password-change')->layout('layouts.app', [
            'title' => 'Change password / 更改密碼',
        ]);
    }
}
