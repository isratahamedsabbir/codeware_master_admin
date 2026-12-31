{{-- The three-dot menu of one theme: download, reset, delete. Takes $slug, $label,
     $activeTheme and $position. It can sit inside a <label>, so every click stops
     propagation or it would also pick the theme. --}}
<div class="{{ $position }}" x-data="{ open: false }"
    x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
    <button type="button" x-on:click.prevent.stop="open = ! open"
        aria-label="Actions for {{ $label }}" title="Theme actions"
        class="flex size-8 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-500 transition dark:border-zinc-700 hover:bg-zinc-50 hover:text-zinc-800 dark:bg-zinc-900/80 dark:text-zinc-300 dark:hover:bg-zinc-900 dark:hover:text-white">
        <flux:icon.ellipsis-horizontal class="size-4" />
    </button>

    <div x-show="open" x-cloak x-on:click.prevent.stop
        class="absolute right-0 bottom-full z-20 mb-1 w-56 overflow-hidden rounded-lg border border-zinc-200 bg-white py-1 shadow-lg dark:border-zinc-700 dark:bg-zinc-900">
        @php $blocked = \App\Support\Themes::undeletableBecause($slug); @endphp

        <button type="button" wire:click="downloadTheme('{{ $slug }}')"
            wire:loading.attr="disabled" wire:target="downloadTheme('{{ $slug }}')"
            class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 disabled:opacity-50 dark:text-zinc-200 dark:hover:bg-zinc-800">
            <flux:icon.arrow-down-tray class="size-4 shrink-0 text-zinc-400" />
            <span class="flex-1">Download as zip</span>
            <span wire:loading.remove wire:target="downloadTheme('{{ $slug }}')"
                class="font-mono text-[10px] text-zinc-400">.zip</span>
            <span wire:loading wire:target="downloadTheme('{{ $slug }}')"
                class="text-[10px] text-zinc-400">Preparing…</span>
        </button>

        <button type="button" wire:click="resetTheme('{{ $slug }}')"
            wire:confirm="Reset this theme to its default settings? Everything you saved in its Theme Settings and Page Settings is replaced."
            wire:loading.attr="disabled" wire:target="resetTheme('{{ $slug }}')"
            class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-xs font-medium text-zinc-700 transition hover:bg-zinc-100 disabled:opacity-50 dark:text-zinc-200 dark:hover:bg-zinc-800">
            <flux:icon.arrow-path class="size-4 shrink-0 text-zinc-400" />
            <span class="flex-1">Reset to default</span>
        </button>
        {{-- Delete, and the reason when there isn't one. Both come from
             Themes::undeletableBecause(), the same call deleteTheme()
             refuses on, so the menu cannot offer an action the server
             would only reject. A bundled theme, the live theme and
             the last one installed are all kept. --}}
        <div class="my-1 border-t border-zinc-100 dark:border-zinc-800"></div>

        @if ($blocked)
            <span class="block px-3 py-2 text-[11px] leading-relaxed text-zinc-500 dark:text-zinc-400"
                title="{{ $blocked }}">
                <span class="font-medium text-zinc-600 dark:text-zinc-300">Delete theme</span> — {{ $blocked }}
            </span>
        @else
            <button type="button" wire:click="confirmDelete('{{ $slug }}')"
                class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-xs font-medium text-red-600 transition hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">
                <flux:icon.trash class="size-4 shrink-0" />
                <span class="flex-1">Delete theme</span>
                <span class="text-[10px] text-zinc-400">and its files</span>
            </button>
        @endif
    </div>
</div>
