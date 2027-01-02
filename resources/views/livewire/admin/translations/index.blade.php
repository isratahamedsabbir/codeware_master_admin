@php
    $stat = $stats[$current?->code] ?? ['translated' => 0, 'total' => 0, 'percent' => 0];
    // English is what the texts are written in: a blank box there means "as it is".
    $isSource = $current?->code === \App\Support\TranslationKeys::LANGUAGE;
    $sourceLabel = $current?->is_default ? 'English' : ($primary?->name ?? 'English');
@endphp

@push('page-header-actions')
    <flux:button variant="ghost" size="sm" icon="globe-alt" href="{{ route('admin.languages') }}" wire:navigate>{{ __('Languages') }}</flux:button>
@endpush

<div class="space-y-5"
    x-data="{
        translated: {{ $stat['translated'] }},
        total: {{ $stat['total'] }},
        get percent() { return this.total ? Math.floor(this.translated / this.total * 100) : 0 },
    }"
    wire:key="translations-{{ $current?->code }}-{{ $stat['translated'] }}-{{ $stat['total'] }}">

    {{-- Language and progress: one line, with the progress along the card's bottom edge --}}
    <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center gap-x-8 gap-y-4 px-5 py-4">
            {{-- A list, not a row of buttons: it stays this size with any number of languages. --}}
            <div class="flex max-w-full items-center gap-3">
                <flux:dropdown position="bottom" align="start">
                    <button type="button" aria-label="{{ __('Translate into') }}: {{ $current?->name }}"
                        class="flex h-8 w-60 max-w-full cursor-pointer items-center gap-2 rounded-lg border border-zinc-300 bg-white px-3 text-sm font-medium text-zinc-900 transition hover:border-primary focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        @if ($current?->flag)<span class="text-base leading-none" aria-hidden="true">{{ $current->flag }}</span>@endif
                        <span class="min-w-0 flex-1 truncate text-left">{{ $current?->native_name ?: $current?->name }}</span>
                        <flux:icon.chevron-down class="size-4 shrink-0 text-zinc-400" />
                    </button>
                    <flux:menu class="max-h-80 w-72 overflow-y-auto">
                        @foreach ($locales as $language)
                            <flux:menu.item wire:key="locale-{{ $language->code }}" wire:click="$set('localeFilter', '{{ $language->code }}')">
                                <span class="flex w-full min-w-0 items-center gap-2 {{ $language->code === $current?->code ? 'font-semibold text-primary' : '' }}">
                                    @if ($language->flag)<span class="text-base leading-none" aria-hidden="true">{{ $language->flag }}</span>@endif
                                    <span class="min-w-0 flex-1 truncate">{{ $language->native_name ?: $language->name }}@if ($language->native_name && $language->native_name !== $language->name) <span class="font-normal text-zinc-500">({{ $language->name }})</span>@endif</span>
                                    <span class="shrink-0 text-xs tabular-nums text-zinc-500">{{ $language->code === \App\Support\TranslationKeys::LANGUAGE ? __('Original') : ($stats[$language->code]['percent'] ?? 0).'%' }}</span>
                                </span>
                            </flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>
            </div>

            @if ($isSource)
                <p class="min-w-[240px] flex-1 text-sm text-zinc-600">{{ __('The site is written in this language. Change any wording you like, or leave a box empty to keep the original.') }}</p>
            @else
                <dl class="flex items-center divide-x divide-zinc-200">
                    <div class="pr-6">
                        <dt class="text-xs text-zinc-500">{{ __('Progress') }}</dt>
                        <dd class="text-lg font-semibold leading-6 tabular-nums" :class="percent >= 100 ? 'text-emerald-600' : 'text-primary'" x-text="percent + '%'">{{ $stat['percent'] }}%</dd>
                    </div>
                    <div class="px-6">
                        <dt class="text-xs text-zinc-500">{{ __('Translated') }}</dt>
                        <dd class="text-lg font-semibold leading-6 tabular-nums text-zinc-900" x-text="translated.toLocaleString()">{{ number_format($stat['translated']) }}</dd>
                    </div>
                    <div class="pl-6">
                        <dt class="text-xs text-zinc-500">{{ __('Left') }}</dt>
                        <dd class="text-lg font-semibold leading-6 tabular-nums" :class="total > translated ? 'text-amber-600' : 'text-zinc-900'" x-text="(total - translated).toLocaleString()">{{ number_format($stat['total'] - $stat['translated']) }}</dd>
                    </div>
                </dl>
            @endif

            <div class="ml-auto flex flex-wrap items-center gap-2">
                <flux:modal.trigger name="translation-add">
                    <flux:button size="sm" variant="outline" icon="plus">{{ __('Add') }}</flux:button>
                </flux:modal.trigger>
                <flux:button size="sm" variant="{{ $newTexts > 0 ? 'primary' : 'outline' }}" icon="arrow-path" wire:click="scan" wire:loading.attr="disabled" wire:target="scan"
                    :tooltip="__('Looks through the site, themes and plugins for texts that are not in this list yet.')">{{ $newTexts > 0 ? __('Bring in :count new texts', ['count' => number_format($newTexts)]) : __('Find new texts') }}</flux:button>
            </div>
        </div>

        @unless ($isSource)
            <div class="h-1 bg-zinc-100" role="progressbar" aria-label="{{ __('Progress') }}" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="percent">
                <div class="h-full transition-all duration-500" :class="percent >= 100 ? 'bg-emerald-500' : 'bg-primary'" :style="`width:${percent}%`"></div>
            </div>
        @endunless
    </div>

    {{-- Texts --}}
    <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center gap-3 border-b border-zinc-200 px-5 py-4">
            @unless ($isSource)
            <div class="inline-flex h-8 rounded-lg bg-zinc-100 p-0.5" role="group" aria-label="{{ __('Show') }}">
                @foreach (['all' => __('All'), 'untranslated' => __('Not translated'), 'translated' => __('Translated')] as $value => $label)
                    <button type="button" wire:key="filter-{{ $value }}" wire:click="$set('filter', '{{ $value }}')" aria-pressed="{{ $filter === $value ? 'true' : 'false' }}"
                        class="h-7 rounded-md px-3 text-sm font-medium transition {{ $filter === $value ? 'bg-white text-zinc-900 shadow-sm' : 'text-zinc-500 hover:text-zinc-800' }}">{{ $label }}</button>
                @endforeach
            </div>
            @endunless

            <select wire:model.live="area" aria-label="{{ __('Where the text is shown') }}"
                class="h-8 rounded-lg border border-zinc-200 bg-white px-3 text-sm text-zinc-700 outline-none focus:border-primary">
                <option value="">{{ __('Website and admin panel') }}</option>
                <option value="website">{{ __('Website only') }}</option>
                <option value="admin">{{ __('Admin panel only') }}</option>
            </select>

            <div class="relative min-w-[220px] flex-1 sm:ml-auto sm:max-w-xs">
                <flux:icon.magnifying-glass class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="{{ __('Search any text…') }}" aria-label="{{ __('Search any text…') }}"
                    class="h-8 w-full rounded-lg border border-zinc-200 pl-9 pr-3 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20" />
            </div>
        </div>

        <div class="hidden grid-cols-2 gap-6 border-b border-zinc-200 bg-zinc-50 px-5 py-2.5 text-xs font-semibold text-zinc-500 md:grid">
            <span>{{ __('Original text') }} ({{ $sourceLabel }})</span>
            <span class="flex items-center justify-between gap-3">
                {{ $current?->native_name ?: $current?->name }}
                <span class="font-normal">{{ __('Saved by itself when you leave the box') }}</span>
            </span>
        </div>

        <div class="divide-y divide-zinc-100" wire:loading.class="opacity-50" wire:target="search, filter, area, localeFilter, perPage, scan, gotoPage, nextPage, previousPage">
            @forelse ($rows as $row)
                @php
                    $byLocale = $cells["{$row->group}|{$row->key}"] ?? collect();
                    $cell = $byLocale->get($current?->code);
                    // The wording the site's main language really shows, when it was reworded.
                    $original = $current?->is_default ? $row->key : ($byLocale->get($primary?->code)?->value ?: $row->key);
                @endphp
                @continue(! $cell)
                <div wire:key="text-{{ $cell->id }}" class="group grid gap-x-6 gap-y-2 px-5 py-3.5 md:grid-cols-2"
                    x-data="{
                        saved: @js((string) $cell->value),
                        value: @js((string) $cell->value),
                        state: '',
                        missing: [],
                        async save() {
                            if (this.value.trim() === this.saved) { this.value = this.saved; return }
                            this.state = 'saving';
                            try {
                                const done = await $wire.saveValue({{ $cell->id }}, this.value);
                                if (! done) throw new Error();
                                this.saved = this.value = done.value;
                                this.missing = done.missing;
                                translated = done.translated; total = done.total;
                                this.state = 'saved';
                                setTimeout(() => { if (this.state === 'saved') this.state = '' }, 2000);
                            } catch (e) { this.state = 'failed' }
                        },
                    }">
                    <div class="flex min-w-0 items-start gap-2 md:pt-1">
                        @unless ($isSource)<span class="mt-1.5 size-2 shrink-0 rounded-full" :class="saved ? 'bg-emerald-500' : 'bg-amber-400'" :title="saved ? '{{ __('Translated') }}' : '{{ __('Not translated') }}'"></span>@endunless
                        <div class="min-w-0 flex-1">
                            <p class="whitespace-pre-line break-words text-sm leading-relaxed text-zinc-800">{{ $original }}</p>
                            @if ($row->group !== '*')
                                <span class="mt-1 inline-flex rounded bg-zinc-100 px-1.5 py-0.5 text-[11px] font-medium text-zinc-500">{{ $row->group }}</span>
                            @endif
                        </div>
                        <button type="button" wire:click="confirmDelete({{ \Illuminate\Support\Js::from($row->group) }}, {{ \Illuminate\Support\Js::from($row->key) }})"
                            title="{{ __('Delete this text') }}" aria-label="{{ __('Delete this text') }}"
                            class="inline-flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-md text-zinc-400 transition hover:bg-red-50 hover:text-red-600 focus:opacity-100 md:opacity-0 md:group-hover:opacity-100">
                            <flux:icon.trash class="size-4" />
                        </button>
                    </div>

                    <div class="min-w-0">
                        <textarea rows="1" x-model="value" x-on:change="save()" x-on:keydown.ctrl.enter.prevent="$el.blur()" x-on:input="state = ''"
                            dir="{{ $current->direction }}" lang="{{ $current->code }}" aria-label="{{ $current->name }}: {{ $original }}"
                            placeholder="{{ $current->is_default ? $row->key : __('Write the translation…') }}"
                            class="block min-h-8 w-full resize-none rounded-lg border border-zinc-200 bg-white px-3 py-[5px] text-sm leading-5 text-zinc-900 outline-none transition [field-sizing:content] hover:border-zinc-300 focus:border-primary focus:ring-2 focus:ring-primary/20">{{ $cell->value }}</textarea>
                        <p class="mt-1 text-xs" x-show="state || missing.length" x-cloak aria-live="polite">
                            <span x-show="state === 'saving'" class="text-zinc-500">{{ __('Saving...') }}</span>
                            <span x-show="state === 'saved'" class="font-medium text-emerald-600">✓ {{ __('Saved') }}</span>
                            <span x-show="state === 'failed'" class="font-medium text-red-600">{{ __('Could not save. Check your connection and try again.') }} <button type="button" class="underline" x-on:click="save()">{{ __('Try again') }}</button></span>
                            <span x-show="missing.length" class="text-amber-700">{{ __('Left out:') }} <b x-text="missing.join(', ')"></b>. {{ __('The site puts a name or number there, so keep it in the text.') }}</span>
                        </p>
                    </div>
                </div>
            @empty
                <div class="px-6 py-16 text-center">
                    @if ($filter === 'untranslated' && $search === '')
                        <flux:icon.check-circle class="mx-auto mb-3 size-10 text-emerald-500" />
                        <p class="text-sm font-medium text-zinc-700">{{ __('Everything here is translated.') }}</p>
                    @else
                        <flux:icon.language class="mx-auto mb-3 size-10 text-zinc-300" />
                        <p class="text-sm font-medium text-zinc-700">{{ __('No texts found.') }}</p>
                        <p class="mt-1 text-sm text-zinc-500">{{ $search !== '' ? __('Try another word, or show all texts.') : __('Press “Find new texts” to fill this list.') }}</p>
                    @endif
                </div>
            @endforelse
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 px-5 py-3">
            <x-per-page-select :options="$this->perPageOptions()" />
            <div class="min-w-0 flex-1">{{ $rows->links() }}</div>
        </div>
    </div>

    {{-- Add Key Modal --}}
    <flux:modal name="translation-add" class="md:w-96">
        <div class="space-y-4">
            <flux:heading>{{ __('Add a text by hand') }}</flux:heading>
            <flux:text class="text-sm text-zinc-500">
                {{ __('For a text of your own, such as a menu label. Type it exactly as the site shows it.') }}
            </flux:text>

            <flux:field>
                <flux:label>{{ __('Text') }}</flux:label>
                <flux:input wire:model="newKey" placeholder="{{ __('e.g. Save changes') }}" />
                <flux:error name="newKey" />
            </flux:field>

            <div class="flex gap-2 pt-1">
                <button wire:click="addKey" wire:loading.attr="disabled" wire:target="addKey"
                    class="admin-btn-save inline-flex items-center gap-2 px-4 h-8 text-sm font-medium rounded-lg text-white disabled:opacity-60 transition-colors border-none cursor-pointer">
                    {{ __('Add') }}
                </button>
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>

    {{-- Delete Key Modal --}}
    <flux:modal name="translation-delete" class="md:w-96"
        x-on:open-modal.window="if ($event.detail.name === 'translation-delete') $flux.modal('translation-delete').show()"
        x-on:close-modal.window="if ($event.detail.name === 'translation-delete') $flux.modal('translation-delete').close()">
        <div class="space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-red-50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-red-500" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2">
                        <polyline points="3 6 5 6 21 6" />
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                    </svg>
                </div>
                <flux:heading>{{ __('Delete this text?') }}</flux:heading>
            </div>
            <flux:text class="text-sm text-zinc-500">
                {{ __('Its translation in every language is removed. It comes back with “Find new texts” if the site still uses it.') }}
            </flux:text>
            @if ($deletingKey)
                <p class="text-sm text-zinc-600 bg-zinc-50 border border-zinc-100 rounded px-3 py-2 break-words">
                    {{ $deletingKey }}
                </p>
            @endif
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
