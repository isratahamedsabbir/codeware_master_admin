{{-- Feedback while something slow is in flight, in two strengths.

     Full screen (Settings → General → Loader, a GIF; the bundled default
     otherwise): only while data is being written or sent, where a second click
     would do harm, and for slow wire:navigate page transitions.

     Thin bar at the top, never blocking: every other Livewire request (search,
     filters, pagination, toggles, opening a modal), so the admin keeps working.

     Driven from Livewire.interceptMessage, not wire:loading: this partial sits
     in a layout, outside every component, and Livewire ignores wire: directives
     there.

     Nothing at all for: requests that finish within 300ms, polls (notification
     bell, chat), async actions and row selection. A screen already showing its
     own loader marks it with [data-inline-loader]. --}}
@php
    $loaderUrl = versioned_asset(\App\Models\Setting::get('loader') ?: '/default/loader.gif');
@endphp
<div id="admin-request-loader"
    class="fixed inset-0 z-[9999] hidden items-center justify-center bg-white/70 backdrop-blur-sm dark:bg-zinc-900/70">
    <img src="{{ $loaderUrl }}" alt="Loading" class="max-w-[150px] object-contain">
</div>

<div id="admin-request-bar" role="progressbar" aria-label="Loading"
    class="pointer-events-none fixed inset-x-0 top-0 z-[9999] hidden h-0.5 overflow-hidden">
    <div class="h-full w-1/3 bg-primary" style="animation: admin-request-bar 1s ease-in-out infinite"></div>
</div>
<style>
    @keyframes admin-request-bar {
        from { transform: translateX(-100%); }
        to { transform: translateX(300%); }
    }
</style>

<div x-data="{ show: false, timer: null }" x-init="
        window.addEventListener('livewire:navigating', () => timer = setTimeout(() => show = true, 300));
        window.addEventListener('livewire:navigated', () => { clearTimeout(timer); show = false; });
    " x-show="show" x-cloak
    class="fixed inset-0 z-[9999] flex items-center justify-center bg-white/70 backdrop-blur-sm dark:bg-zinc-900/70">
    <img src="{{ $loaderUrl }}" alt="Loading" class="max-w-[150px] object-contain">
</div>

<script>
    (() => {
        // wire:navigate re-runs body scripts; the interceptor must be added once.
        if (window.__adminRequestLoader) return;
        window.__adminRequestLoader = true;

        // Actions that write or send, matched by the start of their name.
        const blockingActions = /^(save|delete|bulk|update|create|install|send(?!Message)|resend|generate|regenerate|restore|upload|extract|zip|place|submit|approve|reject|refund|authenticate|markPaid|applyUpdate|resetTheme|resetSettings|resetToDefault|openShift|closeShift|holdSale)/i;

        // Picking rows or files saves nothing: no feedback beyond the highlight.
        const quietActions = ['toggleSelect', 'selectAllOnPage', 'clearSelection', 'selectMedia', 'ctrlSelectMedia', 'deselectMedia'];

        // Ctrl/Cmd+click marks the row at once; the server's answer confirms it.
        document.addEventListener('click', (event) => {
            if (! (event.ctrlKey || event.metaKey)) return;

            const row = event.target.closest?.('tr');
            if (! row?.getAttribute('@click')?.includes('toggleSelect')) return;

            ['bg-indigo-50', 'ring-1', 'ring-inset', 'ring-indigo-300'].forEach((name) => row.classList.toggle(name));
        });

        const pending = { screen: 0, bar: 0 };
        let timer = null;

        // Looked up each time: navigation replaces the elements.
        const toggle = (id, on) => {
            const el = document.getElementById(id);
            el?.classList.toggle('hidden', ! on);
            el?.classList.toggle('flex', on && id === 'admin-request-loader');
            el?.classList.toggle('block', on && id === 'admin-request-bar');
        };

        const hasInlineLoader = () => [...document.querySelectorAll('[data-inline-loader]')]
            .some((el) => el.getClientRects().length > 0);

        const render = () => {
            const screen = pending.screen > 0 && ! hasInlineLoader();
            toggle('admin-request-loader', screen);
            toggle('admin-request-bar', ! screen && pending.bar > 0);
        };

        const settle = () => {
            if (pending.screen || pending.bar) return render();

            clearTimeout(timer);
            timer = null;
            render();
        };

        const register = () => window.Livewire.interceptMessage(({ message, onSend, onFinish, onSkipped }) => {
            let kind = null;

            const done = () => {
                if (! kind) return;
                pending[kind]--;
                kind = null;
                settle();
            };

            onSend(() => {
                const actions = Array.from(message.actions);
                if (message.isAsync() || actions.every((action) => action.metadata.type === 'poll')) return;
                if (actions.every((action) => quietActions.includes(action.name))) return;

                kind = actions.some((action) => blockingActions.test(action.name)) ? 'screen' : 'bar';
                pending[kind]++;
                timer ??= setTimeout(render, 300);
            });
            onFinish(done);
            onSkipped(done);
        });

        window.Livewire ? register() : document.addEventListener('livewire:init', register, { once: true });
    })();
</script>
