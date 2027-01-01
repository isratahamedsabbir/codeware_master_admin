@props(['scope', 'items'])

{{-- The on/off list inside the header's "Customize page" menu. Push this from a screen
     with @push('screen-options'); a screen that pushes nothing has no such button.
     $items is [id => ['label' => ..., 'icon' => ...]]; the screen hides each element
     with x-show="! $store.screenEls.isHidden(scope, id)". --}}
<div x-data="{
        ids: @js(array_map('strval', array_keys($items))),
        get hiddenCount() { return this.ids.filter(id => $store.screenEls.isHidden(@js($scope), id)).length; },
    }"
    x-effect="$dispatch('screen-options-hidden', hiddenCount)">
    <div class="flex min-h-11 items-center justify-between gap-3 border-b border-zinc-100 px-4 py-2 dark:border-zinc-700">
        <div>
            <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ __('Customize page') }}</p>
            <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Choose what you see on this page') }}</p>
        </div>
        <button type="button" x-show="hiddenCount > 0" x-cloak x-on:click="$store.screenEls.showAll(@js($scope))"
            class="shrink-0 rounded-md px-2 py-1 text-xs font-medium text-primary hover:bg-primary/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">{{ __('Show all') }}</button>
    </div>

    <div class="max-h-[min(24rem,calc(100vh-9rem))] overflow-y-auto p-1.5">
        @foreach ($items as $id => $item)
            <button type="button" role="switch"
                x-bind:aria-checked="(! $store.screenEls.isHidden(@js($scope), @js((string) $id))).toString()"
                x-on:click="$store.screenEls.toggle(@js($scope), @js((string) $id))"
                class="group flex w-full items-center gap-3 rounded-lg px-2.5 py-2 text-start text-sm text-zinc-700 transition-colors hover:bg-zinc-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 dark:text-zinc-200 dark:hover:bg-zinc-700/60">
                <flux:icon :name="$item['icon']" class="size-4 shrink-0 text-zinc-400" />
                <span class="min-w-0 flex-1 truncate group-aria-[checked=false]:text-zinc-400">{{ $item['label'] }}</span>
                <span aria-hidden="true" class="relative h-5 w-8 shrink-0 rounded-full bg-zinc-300 transition-colors group-aria-checked:bg-primary dark:bg-zinc-600">
                    <span class="absolute left-0.5 top-0.5 size-4 rounded-full bg-white shadow-sm transition-transform group-aria-checked:translate-x-3"></span>
                </span>
            </button>
        @endforeach
    </div>
</div>
