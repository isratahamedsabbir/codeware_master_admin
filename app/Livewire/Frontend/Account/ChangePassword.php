<?php

namespace App\Livewire\Frontend\Account;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class ChangePassword extends Component
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function save(): void
    {
        $validated = $this->validate([
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = Auth::user();
        $user->password = Hash::make($validated['password']);
        $user->save();

        $this->reset('current_password', 'password', 'password_confirmation');
        $this->dispatch('notify', message: __('Password updated.'), type: 'success');
    }

    public function render()
    {
        return view('livewire.frontend.account-change-password');
    }
}
