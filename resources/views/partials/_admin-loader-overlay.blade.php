{{-- Shows Settings → General → Loader (a GIF) over the panel while something
     slow is in flight: a wire:navigate page transition, or any Livewire request
     (saves, filters, pagination). Falls back to the bundled default GIF.

     The request half is driven from Livewire.interceptMessage, not wire:loading:
     this partial sits in a layout, outside every component, and Livewire ignores
     wire: directives there.

     Not raised for: requests that finish within 300ms, polls (notification bell,
     chat), async actions, and screens already showing their own loader, marked
     with [data-inline-loader]. --}}
@php
    $loaderUrl = \App\Models\Setting::get('loader') ?: asset('default/loader.gif');
@endphp
<div id="admin-request-loader"
    class="fixed inset-0 z-[9999] hidden items-center justify-center bg-white/70 backdrop-blur-sm dark:bg-zinc-900/70">
    <img src="{{ $loaderUrl }}" alt="Loading" class="max-w-[150px] object-contain">
</div>

<div x-data="{ show: false }" x-init="
        window.addEventListener('livewire:navigating', () => show = true);
        window.addEventListener('livewire:navigated', () => show = false);
    " x-show="show" x-cloak
    class="fixed inset-0 z-[9999] flex items-center justify-center bg-white/70 backdrop-blur-sm dark:bg-zinc-900/70">
    <img src="{{ $loaderUrl }}" alt="Loading" class="max-w-[150px] object-contain">
</div>

<script>
    (() => {
        // wire:navigate re-runs body scripts; the interceptor must be added once.
        if (window.__adminRequestLoader) return;
        window.__adminRequestLoader = true;

        let pending = 0;
        let timer = null;

        // Looked up each time: navigation replaces the element.
        const toggle = (on) => {
            const el = document.getElementById('admin-request-loader');
            el?.classList.toggle('hidden', ! on);
            el?.classList.toggle('flex', on);
        };

        const hasInlineLoader = () => [...document.querySelectorAll('[data-inline-loader]')]
            .some((el) => el.getClientRects().length > 0);

        const register = () => window.Livewire.interceptMessage(({ message, onSend, onFinish, onSkipped }) => {
            let counted = false;

            const done = () => {
                if (! counted) return;
                counted = false;
                if (--pending > 0) return;
                clearTimeout(timer);
                timer = null;
                toggle(false);
            };

            onSend(() => {
                const actions = Array.from(message.actions);
                if (message.isAsync() || actions.every((action) => action.metadata.type === 'poll')) return;

                counted = true;
                pending++;
                timer ??= setTimeout(() => toggle(! hasInlineLoader()), 300);
            });
            onFinish(done);
            onSkipped(done);
        });

        window.Livewire ? register() : document.addEventListener('livewire:init', register, { once: true });
    })();
</script>
