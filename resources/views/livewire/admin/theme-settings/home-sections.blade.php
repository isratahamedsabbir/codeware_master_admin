{{-- One row per home section the theme ships. Drag a row by its handle to reorder; the
     switch hides it. Saved on drop / click — see App\Livewire\Admin\ThemeSettings\HomeSections. --}}
<div>
    @if ($sections !== [])
        <x-admin-collapse-section icon="arrows-up-down" title="Home page sections"
            description="Drag to reorder the sections of the home page, or switch one off." :badge="count($sections).' sections'">
            <div x-data="{
                    init() {
                        if (typeof Sortable === 'undefined') return;
                        new Sortable(this.$refs.list, {
                            animation: 150,
                            handle: '.drag-handle',
                            ghostClass: 'bg-blue-50',
                            onEnd: () => $wire.reorder([...this.$refs.list.querySelectorAll(':scope > [data-section-key]')].map(r => r.dataset.sectionKey)),
                        });
                    },
                }">
                <ul x-ref="list" class="divide-y divide-zinc-100 rounded-lg border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-700">
                    @foreach ($sections as $section)
                        <li data-section-key="{{ $section['key'] }}" wire:key="home-section-{{ $section['key'] }}"
                            class="flex items-center gap-3 bg-white px-3 py-2.5 dark:bg-zinc-900">
                            <span class="drag-handle cursor-grab touch-none text-zinc-400 hover:text-zinc-600" title="Drag to reorder" aria-label="Drag to reorder {{ $section['label'] }}">
                                <flux:icon name="bars-3" variant="mini" class="size-5" />
                            </span>
                            <div @class(['min-w-0 flex-1', 'opacity-50' => ! $section['enabled']])>
                                <p class="truncate text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ $section['label'] }}</p>
                                @if ($section['description'] !== '')
                                    <p class="truncate text-xs text-zinc-500">{{ $section['description'] }}</p>
                                @endif
                            </div>
                            <code class="hidden rounded bg-zinc-100 px-1.5 py-0.5 text-[11px] text-zinc-500 sm:inline dark:bg-zinc-800">{{ $section['view'] }}</code>
                            <flux:switch :checked="$section['enabled']" wire:click="toggle('{{ $section['key'] }}')" aria-label="Show {{ $section['label'] }}" />
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="mt-3 flex justify-end">
                <flux:button size="xs" variant="ghost" wire:click="resetOrder" wire:confirm="Restore the theme's default order and show every section?">Reset to default</flux:button>
            </div>
        </x-admin-collapse-section>
    @endif
</div>
