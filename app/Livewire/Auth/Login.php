<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function submit(): void
    {
        $credentials = $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true], $this->remember)) {
            $this->addError('email', 'The email or password is incorrect, or the account is inactive.');

            return;
        }

        request()->session()->regenerate();
        $this->redirectRoute('dashboard');
    }

    public function render()
    {
        return view('livewire.auth.login')->layout('layouts.app', [
            'title' => 'Sign in / 登入',
        ]);
    }
}
