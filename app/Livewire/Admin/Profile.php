<?php

namespace App\Livewire\Admin;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Support\SafeUpload;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Profile extends Component
{
    use PasswordValidationRules, ProfileValidationRules, WithFileUploads;

    public string $name = '';

    public string $email = '';

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = auth()->user();

        $this->name = $user->name;
        $this->email = $user->email;
    }

    public function updatedPhoto(): void
    {
        try {
            $this->validate(['photo' => 'nullable|image|mimes:jpg,jpeg,png,webp,avif|max:2048']);
        } catch (ValidationException $e) {
            $this->reset('photo');

            $this->dispatch('notify', type: 'error', message: $e->validator->errors()->first('photo'));

            throw $e;
        }
    }

    public function updateProfile(): void
    {
        $user = auth()->user();

        $validated = $this->validate([
            'name' => $this->nameRules(),
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp,avif|max:2048',
        ]);

        $data = ['name' => $validated['name']];

        if (! empty($this->photo)) {
            $path = $this->photo->storeAs(
                'profiles',
                Str::uuid()->toString().'.'.SafeUpload::extension($this->photo),
                'public',
            );

            if ($user->photo && Storage::disk('public')->exists($user->photo)) {
                Storage::disk('public')->delete($user->photo);
            }

            $data['photo'] = $path;
        }

        $user->update($data);

        $this->reset('photo');

        $this->dispatch('notify', message: 'Profile updated successfully');
        $this->dispatch('profile-updated', name: $user->fresh()->name);
    }

    public function removePhoto(): void
    {
        $user = auth()->user();

        if ($user->photo && Storage::disk('public')->exists($user->photo)) {
            Storage::disk('public')->delete($user->photo);
        }

        $user->update(['photo' => null]);

        $this->dispatch('notify', message: 'Photo removed');
    }

    /** Fill the new password fields with a random one, and hand it back so the screen can show it. */
    public function generatePassword(): string
    {
        // Str::password() does not promise both letter cases, which the password rules may ask for.
        do {
            $password = Str::password(16);
        } while (! preg_match('/[a-z]/', $password) || ! preg_match('/[A-Z]/', $password));

        $this->password = $this->password_confirmation = $password;
        $this->resetValidation(['password', 'password_confirmation']);

        return $password;
    }

    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => $this->currentPasswordRules(),
                'password' => $this->passwordRules(),
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        auth()->user()->update(['password' => $validated['password']]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('notify', message: 'Password updated successfully');
    }

    public function render()
    {
        return view('livewire.admin.profile', [
            'user' => auth()->user(),
        ])->layout('layouts.admin', ['title' => 'My Profile']);
    }
}
