<?php

namespace App\Concerns;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Locked;

/**
 * "Type your password to continue" in front of the actions that hand out access,
 * so an unattended open tab cannot be used to make somebody an admin.
 *
 *     if (! $this->passwordConfirmed('save')) { return; }
 *
 * asks when needed and runs the same method again once the password is right. It
 * then holds for CONFIRMED_FOR seconds. The screen includes
 * partials._admin-confirm-password.
 */
trait ConfirmsPassword
{
    public string $confirmationPassword = '';

    /** The method waiting for the password, and its arguments. Only the server sets these. */
    #[Locked]
    public ?string $pendingAction = null;

    /** @var array<int, mixed> */
    #[Locked]
    public array $pendingArguments = [];

    /** @param  array<int, mixed>  $arguments */
    protected function passwordConfirmed(string $action, array $arguments = []): bool
    {
        $user = auth()->user();

        // An account that signs in with a social login has no password to type.
        if (blank($user?->password) || $this->confirmedRecently((int) $user->id)) {
            return true;
        }

        $this->pendingAction = $action;
        $this->pendingArguments = $arguments;
        $this->reset('confirmationPassword');
        $this->resetErrorBag('confirmationPassword');
        $this->dispatch('open-modal', name: 'confirm-password');

        return false;
    }

    public function confirmPassword(): void
    {
        $user = auth()->user();
        $key = 'confirm-password:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('confirmationPassword', __('Too many tries. Wait :seconds seconds.', ['seconds' => RateLimiter::availableIn($key)]));

            return;
        }

        if (! Hash::check($this->confirmationPassword, (string) $user->password)) {
            RateLimiter::hit($key);
            $this->reset('confirmationPassword');
            $this->addError('confirmationPassword', 'That is not your password.');

            return;
        }

        RateLimiter::clear($key);
        Session::put(self::confirmationKey(), ['user' => $user->id, 'at' => now()->getTimestamp()]);

        [$action, $arguments] = [$this->pendingAction, $this->pendingArguments];
        $this->reset('confirmationPassword', 'pendingAction', 'pendingArguments');
        $this->dispatch('close-modal', name: 'confirm-password');

        if ($action !== null) {
            $this->{$action}(...$arguments);
        }
    }

    public static function confirmationKey(): string
    {
        return 'admin.password_confirmed';
    }

    private function confirmedRecently(int $userId): bool
    {
        $confirmed = Session::get(self::confirmationKey());

        return ($confirmed['user'] ?? null) === $userId
            && now()->getTimestamp() - (int) ($confirmed['at'] ?? 0) < 1800;
    }
}
