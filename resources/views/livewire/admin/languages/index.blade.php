@push('page-header-actions')
    <flux:button variant="ghost" size="sm" icon="language" href="{{ route('admin.translations') }}" wire:navigate>{{ __('Translations') }}</flux:button>
@endpush

<div class="space-y-5">

    {{-- Only worth the space once there is something to look through. --}}
    @if ($hasMany || $search !== '' || $statusFilter !== '')
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative min-w-[220px] flex-1 sm:max-w-xs">
                <flux:icon.magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="{{ __('Search languages…') }}" aria-label="{{ __('Search languages…') }}"
                    class="h-8 w-full rounded-lg border border-zinc-200 bg-white pl-9 pr-3 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" />
            </div>
            <select wire:model.live="statusFilter" aria-label="{{ __('Status') }}" class="h-8 rounded-lg border border-zinc-200 bg-white px-3 text-sm text-zinc-700 outline-none focus:border-primary">
                <option value="">{{ __('All statuses') }}</option>
                <option value="active">{{ __('On the site') }}</option>
                <option value="inactive">{{ __('Hidden') }}</option>
            </select>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
        @foreach ($languages as $language)
            @php
                $done = min((int) ($translated[$language->code] ?? 0), $totalKeys);
                $percent = $totalKeys > 0 ? (int) floor($done / $totalKeys * 100) : 0;
                // English is what the texts are written in, so there is nothing to translate.
                $isSource = $language->code === \App\Support\TranslationKeys::LANGUAGE;
                $left = $isSource ? 0 : $totalKeys - $done;
                $percent = $isSource ? 100 : $percent;
            @endphp
            <div wire:key="language-{{ $language->id }}" class="flex flex-col rounded-xl border bg-white shadow-sm {{ $language->is_default ? 'border-primary/40' : 'border-zinc-200' }}">
                <div class="flex items-start gap-3 p-5 pb-4">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-xl {{ $language->is_active ? '' : 'opacity-50' }}" aria-hidden="true">{{ $language->flag ?: strtoupper(mb_substr($language->code, 0, 2)) }}</span>
                    <div class="min-w-0 flex-1">
                        <h3 class="truncate text-base font-semibold text-zinc-900">{{ $language->native_name ?: $language->name }}</h3>
                        <p class="truncate text-sm text-zinc-500">{{ $language->name }} · {{ $language->code }}@if ($language->direction === 'rtl') · {{ __('right to left') }}@endif</p>
                    </div>
                    @if ($language->is_default)
                        <span class="inline-flex shrink-0 items-center whitespace-nowrap gap-1.5 rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary" title="{{ __('Shown to everyone who has not picked a language. It cannot be hidden or deleted.') }}">
                            <flux:icon.star variant="micro" class="size-3.5" />{{ __('Main language') }}
                        </span>
                    @else
                        <flux:dropdown position="bottom" align="end">
                            <flux:button size="sm" variant="ghost" icon="ellipsis-vertical" square :aria-label="__('More actions')" />
                            <flux:menu>
                                <flux:menu.item icon="star" wire:click="makeDefault({{ $language->id }})" wire:confirm="{{ __('Make this the main language? Every visitor who has not picked a language will see the site in it.') }}">{{ __('Make main language') }}</flux:menu.item>
                                <flux:menu.separator />
                                <flux:menu.item icon="trash" variant="danger" wire:click="confirmDelete({{ $language->id }})">{{ __('Delete') }}</flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                    @endif
                </div>

                <div class="px-5 pb-5">
                    <div class="mb-1.5 flex items-baseline justify-between gap-3 text-xs text-zinc-500">
                        <span>{{ $left > 0 ? __(':count texts left to translate', ['count' => number_format($left)]) : ($isSource ? __('Original language of the site') : __('Fully translated')) }}</span>
                        <span class="font-semibold tabular-nums text-zinc-700">{{ $percent }}%</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-zinc-100">
                        <div class="h-full rounded-full {{ $percent >= 100 ? 'bg-emerald-500' : 'bg-primary' }}" style="width:{{ $percent }}%"></div>
                    </div>
                </div>

                <div class="mt-auto flex items-center justify-between gap-3 border-t border-zinc-100 px-5 py-3">
                    @if ($language->is_default)
                        {{-- Same switch as the other cards, locked on: the main language is always shown. --}}
                        <span class="inline-flex cursor-not-allowed items-center gap-2 whitespace-nowrap text-sm font-medium text-zinc-700" title="{{ __('The main language is always on the site.') }}">
                            <span class="relative h-5 w-9 rounded-full bg-primary opacity-50" aria-hidden="true">
                                <span class="absolute left-0.5 top-0.5 size-4 translate-x-4 rounded-full bg-white shadow"></span>
                            </span>
                            {{ __('On the site') }}
                        </span>
                    @else
                        <button type="button" role="switch" aria-checked="{{ $language->is_active ? 'true' : 'false' }}" wire:click="toggleActive({{ $language->id }})" wire:loading.attr="disabled" wire:target="toggleActive({{ $language->id }})"
                            class="inline-flex cursor-pointer items-center gap-2 whitespace-nowrap text-sm font-medium {{ $language->is_active ? 'text-zinc-700' : 'text-zinc-500' }}">
                            <span class="relative h-5 w-9 rounded-full transition {{ $language->is_active ? 'bg-primary' : 'bg-zinc-300' }}">
                                <span class="absolute left-0.5 top-0.5 size-4 rounded-full bg-white shadow transition {{ $language->is_active ? 'translate-x-4' : '' }}"></span>
                            </span>
                            {{ $language->is_active ? __('On the site') : __('Hidden') }}
                        </button>
                    @endif

                    <div class="ml-auto flex shrink-0 items-center gap-1.5">
                        <flux:button size="sm" variant="ghost" href="{{ route('admin.languages.edit', $language->id) }}" wire:navigate>{{ __('Edit') }}</flux:button>
                        @if ($language->is_active)
                            <flux:button size="sm" variant="{{ $left > 0 ? 'primary' : 'outline' }}" href="{{ route('admin.translations', array_filter(['locale' => $language->code, 'filter' => $left > 0 ? 'untranslated' : null])) }}" wire:navigate>{{ $isSource ? __('Wording') : __('Translate') }}</flux:button>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach

        @if ($search === '' && $statusFilter === '')
            <a href="{{ route('admin.languages.create') }}" wire:navigate
                class="flex min-h-44 flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-zinc-300 p-5 text-center text-sm font-medium text-zinc-500 transition hover:border-primary hover:text-primary">
                <flux:icon.plus class="size-6" />
                {{ __('Add language') }}
            </a>
        @endif
    </div>

    @if ($languages->isEmpty() && ($search !== '' || $statusFilter !== ''))
        <p class="rounded-xl border border-zinc-200 bg-white px-6 py-12 text-center text-sm text-zinc-500">{{ __('No languages found.') }}</p>
    @endif

    @if ($languages->hasPages())
        {{ $languages->links() }}
    @endif

    {{-- Delete Modal --}}
    <flux:modal name="language-delete" class="md:w-96"
        x-on:open-modal.window="if ($event.detail.name === 'language-delete') $flux.modal('language-delete').show()"
        x-on:close-modal.window="if ($event.detail.name === 'language-delete') $flux.modal('language-delete').close()">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-red-50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-red-500" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2">
                        <polyline points="3 6 5 6 21 6" />
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                    </svg>
                </div>
                <flux:heading>{{ __('Delete language?') }}</flux:heading>
            </div>
            <flux:text class="text-sm text-zinc-500">
                {{ __('This action cannot be undone. Every translation stored for this language will be deleted too.') }}
            </flux:text>
            <div class="flex gap-2 pt-1">
                <button wire:click="delete"
                    class="inline-flex items-center gap-2 px-4 h-8 text-sm font-medium rounded-lg text-white bg-red-600 hover:bg-red-700 transition-colors border-none cursor-pointer">
                    {{ __('Delete') }}
                </button>
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>

</div>
