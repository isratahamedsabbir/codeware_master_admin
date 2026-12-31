<form wire:submit="save" class="space-y-5" x-data="{ saved: false }" x-on:notify.window="saved = $event.detail.message === 'Password updated.'; $timeout(() => saved = false, 3000)">
    <div>
        <label for="current_password" class="mb-1.5 block text-sm font-semibold text-zinc-700">{{ __('Current password') }}</label>
        <input id="current_password" wire:model="current_password" type="password" required autocomplete="current-password"
            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2.5 text-sm text-sf-text outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20">
        @error('current_password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password" class="mb-1.5 block text-sm font-semibold text-zinc-700">{{ __('New password') }}</label>
        <input id="password" wire:model="password" type="password" required autocomplete="new-password"
            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2.5 text-sm text-sf-text outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20">
        <p class="mt-1 text-xs text-zinc-500">{{ __('Use at least 8 characters.') }}</p>
        @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-zinc-700">{{ __('Confirm new password') }}</label>
        <input id="password_confirmation" wire:model="password_confirmation" type="password" required autocomplete="new-password"
            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2.5 text-sm text-sf-text outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20">
    </div>

    <x-password-generator />

    <div class="flex items-center gap-3 border-t border-zinc-100 pt-5">
        <button type="submit" class="inline-flex items-center justify-center rounded-full bg-sf-button px-6 py-2.5 text-sm font-semibold text-sf-button-text shadow-sm transition hover:opacity-90">
            {{ __('Update password') }}
        </button>
        <span x-show="saved" x-cloak class="text-sm font-medium text-green-600">{{ __('Password updated.') }}</span>
    </div>
</form>
