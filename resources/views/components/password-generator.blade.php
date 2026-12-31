{{--
    "Generate Password" for any form that sets a password: it fills every
    input[autocomplete="new-password"] of the form it sits in and prints the value
    underneath the fields, which are masked. The slot is the form's submit button.

    Plain onclick handlers, not Alpine: the themes' reset-password pages are plain
    HTML forms, and Alpine is not guaranteed to be on them.
--}}
@php
    $generate = <<<'JS'
        const form = this.closest('form'), box = this.closest('[data-password-generator]').querySelector('[data-generated]');
        const sets = ['abcdefghijkmnpqrstuvwxyz', 'ABCDEFGHJKLMNPQRSTUVWXYZ', '23456789', '!@#$%^&*-_=+?'];
        const all = sets.join('');
        let password;
        do {
            password = Array.from(crypto.getRandomValues(new Uint32Array(16)), n => all[n % all.length]).join('');
        } while (! sets.every(set => [...password].some(c => set.includes(c))));

        const inputs = form.querySelectorAll('input[autocomplete="new-password"]');
        inputs.forEach(input => {
            input.value = password;
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });

        box.querySelector('code').textContent = password;
        box.querySelector('[data-copy]').textContent = box.dataset.copyLabel;
        box.hidden = false;

        const hide = () => box.hidden = true;
        form.addEventListener('submit', hide, { once: true });
        inputs.forEach(input => input.addEventListener('input', hide, { once: true }));
    JS;

    // navigator.clipboard only exists on https; the selection fallback covers a plain http site.
    $copy = <<<'JS'
        const box = this.closest('[data-generated]'), code = box.querySelector('code');
        const done = () => this.textContent = box.dataset.copiedLabel;
        if (navigator.clipboard) {
            navigator.clipboard.writeText(code.textContent).then(done);
        } else {
            window.getSelection().selectAllChildren(code);
            document.execCommand('copy') && done();
        }
    JS;
@endphp

<div {{ $attributes->class('space-y-3') }} data-password-generator>
    <div wire:ignore>
        <div data-generated hidden data-copy-label="{{ __('Copy') }}" data-copied-label="{{ __('Copied') }}"
            class="flex items-center justify-between gap-3 rounded-md border border-zinc-200 bg-zinc-50 px-3 py-2">
            <code class="text-sm text-zinc-900 break-all"></code>
            <button type="button" data-copy onclick="{{ $copy }}"
                class="shrink-0 rounded-md border border-zinc-200 bg-white px-2 py-1 text-xs font-medium text-zinc-700 hover:bg-zinc-100">{{ __('Copy') }}</button>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>{{ $slot }}</div>
        <button type="button" onclick="{{ $generate }}" data-test="generate-password-button"
            class="ml-auto inline-flex items-center gap-1.5 rounded-md border border-zinc-200 bg-white px-3 py-1.5 text-sm font-medium text-zinc-700 shadow-sm hover:bg-zinc-50">
            {{ __('Generate Password') }}
        </button>
    </div>
</div>
