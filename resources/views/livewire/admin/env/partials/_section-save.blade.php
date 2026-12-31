{{-- The Save button at the bottom right of one Developer Tools card. Takes $click,
     the Livewire call that saves that card only. --}}
<div class="flex justify-end pt-2">
    <flux:button variant="primary" size="sm" wire:click="{{ $click }}" wire:loading.attr="disabled" wire:target="{{ $click }}">{{ __('Save') }}</flux:button>
</div>
