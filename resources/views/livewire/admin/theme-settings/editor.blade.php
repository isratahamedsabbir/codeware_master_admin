{{--
    One page's content, edited from the storefront's on-site editor drawer.
    See App\Livewire\Admin\ThemeSettings\Editor. Same state and Save as the
    Theme Settings screen; only the picked page's group is shown.
--}}
<div class="flex min-h-screen flex-col" x-on:site-editor-saved.window="window.parent.postMessage({ type: 'site-editor-saved' }, '*')">
    <div class="flex-1 space-y-4 p-4">
        @if ($psGroup && $psGroupView)
            <div wire:key="editor-group-{{ $psGroup['key'] }}" class="space-y-3">
                @include($psGroupView)
            </div>
        @elseif ($psSelected)
            @include('livewire.admin.theme-settings.partials._page-panel')
        @else
            <p class="rounded-lg border border-zinc-200 bg-white p-6 text-center text-sm text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800">
                This page has no settings of its own to edit.
            </p>
        @endif
    </div>

    <div class="sticky bottom-0 z-10 flex items-center justify-between gap-3 border-t border-zinc-200 bg-white/95 px-4 py-3 backdrop-blur dark:border-zinc-700 dark:bg-zinc-800/95">
        <p class="text-xs text-zinc-400">Saved changes go live on the site.</p>
        <div class="flex items-center gap-2">
            <flux:button variant="outline" wire:click="resetSettings" size="sm">Discard</flux:button>
            <flux:button variant="primary" wire:click="save" wire:loading.attr="disabled" wire:target="save" size="sm">
                <span wire:loading.remove wire:target="save">Save Changes</span>
                <span wire:loading wire:target="save">Saving…</span>
            </flux:button>
        </div>
    </div>

    <livewire:admin.media-library.picker-modal key="theme-editor-picker-modal" />
</div>
