{{-- The password prompt of App\Concerns\ConfirmsPassword. --}}
<flux:modal name="confirm-password" class="md:w-96"
    x-on:open-modal.window="if ($event.detail.name === 'confirm-password') $flux.modal('confirm-password').show()"
    x-on:close-modal.window="if ($event.detail.name === 'confirm-password') $flux.modal('confirm-password').close()">
    <form wire:submit="confirmPassword" class="space-y-4">
        <flux:heading>Confirm your password</flux:heading>
        <flux:text class="text-sm text-zinc-500">This changes who can do what. Type your own password to continue.</flux:text>
        <flux:field>
            <flux:input type="password" wire:model="confirmationPassword" autocomplete="current-password" aria-label="Your password" autofocus viewable />
            <flux:error name="confirmationPassword" />
        </flux:field>
        <div class="flex gap-2">
            <flux:button type="submit" size="sm" variant="primary" wire:loading.attr="disabled" wire:target="confirmPassword">Confirm</flux:button>
            <flux:modal.close><flux:button size="sm" variant="ghost">Cancel</flux:button></flux:modal.close>
        </div>
    </form>
</flux:modal>
