@push('page-header-actions')
    <flux:button variant="ghost" size="sm" icon="cog-6-tooth"
        x-on:click="$dispatch('open-modal', { name: 'json-formatter-settings' })">
        Settings
    </flux:button>
@endpush

{{-- The Alpine state sits on the outermost element so the card's header actions share it. --}}
<div class="w-full space-y-6" wire:key="json-formatter" x-data="{
            input: '',
            output: '',
            error: '',
            copied: false,
            mode: '',
            indent: '2',
            init() {
                try {
                    const saved = JSON.parse(localStorage.getItem('json-formatter-settings') || 'null');
                    if (saved && saved.indent) this.indent = String(saved.indent);
                } catch (e) {}
                this.$watch('indent', () => {
                    try { localStorage.setItem('json-formatter-settings', JSON.stringify({ indent: this.indent })); } catch (e) {}
                });
            },
            lineCount(t) { return t === '' ? 0 : t.split('\n').length; },
            run(minify = false) {
                this.error = '';
                this.output = '';
                this.mode = '';
                if (!this.input.trim()) return;
                try {
                    const parsed = JSON.parse(this.input);
                    this.output = minify ? JSON.stringify(parsed) : JSON.stringify(parsed, null, Number(this.indent));
                    this.mode = minify ? 'minified' : 'formatted';
                } catch (e) {
                    this.error = e.message;
                }
            },
            async paste() {
                try { this.input = await navigator.clipboard.readText(); this.run(false); } catch (e) { this.$refs.source.focus(); }
            },
            async copy() {
                if (!this.output) return;
                await navigator.clipboard.writeText(this.output);
                this.copied = true;
                setTimeout(() => this.copied = false, 1500);
            },
            clear() { this.input = ''; this.output = ''; this.error = ''; this.mode = ''; }
        }">
    <x-admin-section-card icon="code-bracket" title="JSON Formatter" icon-color="bg-sky-500/10 text-sky-600"
        description="Paste JSON to validate, pretty-print or minify it. Nothing is sent to the server.">

        <x-slot:actions>
            <div class="flex flex-wrap items-center justify-end gap-x-4 gap-y-2">
                <div class="flex items-center gap-2">
                    <flux:button type="button" size="sm" variant="primary" icon="code-bracket" x-on:click="run(false)">Format</flux:button>
                    <flux:button type="button" size="sm" variant="outline" icon="arrows-pointing-in" x-on:click="run(true)">Minify</flux:button>
                </div>
            </div>
        </x-slot:actions>

        <div class="space-y-5">

            {{-- Settings modal --}}
            <flux:modal name="json-formatter-settings" class="md:w-[28rem]"
                x-on:open-modal.window="if ($event.detail.name === 'json-formatter-settings') $flux.modal('json-formatter-settings').show()"
                x-on:close-modal.window="if ($event.detail.name === 'json-formatter-settings') $flux.modal('json-formatter-settings').close()">
                <div class="space-y-5">
                    <div class="flex items-center gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10">
                            <flux:icon.cog-6-tooth class="size-5 text-primary" />
                        </div>
                        <div>
                            <flux:heading>JSON Formatter settings</flux:heading>
                            <flux:text class="text-xs text-zinc-500">Saved in this browser.</flux:text>
                        </div>
                    </div>

                    <label class="flex items-center justify-between gap-3 text-sm font-medium text-zinc-700 dark:text-zinc-200">
                        Indent size
                        <select x-model="indent"
                            class="rounded-md border border-zinc-200 bg-white py-1.5 pl-2 pr-8 text-sm text-zinc-700 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                            <option value="1">1 space</option>
                            <option value="2">2 spaces</option>
                            <option value="4">4 spaces</option>
                        </select>
                    </label>

                    <div class="flex justify-end">
                        <flux:modal.close>
                            <flux:button size="sm" variant="primary">Done</flux:button>
                        </flux:modal.close>
                    </div>
                </div>
            </flux:modal>

            {{-- Validation status --}}
            <div x-show="error" x-cloak class="flex items-start gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:border-rose-800 dark:bg-rose-900/20 dark:text-rose-300">
                <flux:icon.exclamation-triangle variant="mini" class="mt-0.5 size-4 shrink-0" />
                <span><span class="font-semibold">Invalid JSON.</span> <span x-text="error" class="font-mono text-xs"></span></span>
            </div>

            {{-- Side-by-side panes --}}
            <div class="grid gap-4 lg:grid-cols-2">
                {{-- Input --}}
                <div class="flex flex-col overflow-hidden rounded-lg border bg-white dark:bg-zinc-900"
                    :class="error ? 'border-rose-300 dark:border-rose-700' : 'border-zinc-200 dark:border-zinc-700'">
                    <div class="flex items-center justify-between border-b border-zinc-200 bg-zinc-50 px-3 py-2 dark:border-zinc-700 dark:bg-zinc-800/60">
                        <span class="text-xs font-semibold uppercase tracking-wide text-zinc-600 dark:text-zinc-300">Input</span>
                        <div class="flex items-center gap-1">
                            <flux:button type="button" size="xs" variant="ghost" icon="clipboard" x-on:click="paste()">Paste</flux:button>
                            <flux:button type="button" size="xs" variant="ghost" icon="trash" x-on:click="clear()">Clear</flux:button>
                        </div>
                    </div>
                    <textarea x-ref="source" x-model="input" rows="20" spellcheck="false" placeholder='{"name": "Codeware", "tags": ["a", "b"]}'
                        class="min-h-[28rem] w-full flex-1 resize-y border-0 bg-transparent p-4 font-mono text-sm leading-relaxed text-zinc-800 placeholder-zinc-400 focus:outline-none focus:ring-0 dark:text-zinc-200"></textarea>
                    <div class="flex items-center gap-4 border-t border-zinc-200 bg-zinc-50 px-3 py-1.5 text-xs text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800/60">
                        <span><span class="font-medium text-zinc-700 dark:text-zinc-300" x-text="input.length"></span> characters</span>
                        <span><span class="font-medium text-zinc-700 dark:text-zinc-300" x-text="lineCount(input)"></span> lines</span>
                    </div>
                </div>

                {{-- Output --}}
                <div class="flex flex-col overflow-hidden rounded-lg border bg-white dark:bg-zinc-900"
                    :class="mode ? 'border-emerald-300 dark:border-emerald-700' : 'border-zinc-200 dark:border-zinc-700'">
                    <div class="flex items-center justify-between border-b px-3 py-2"
                        :class="mode ? 'border-emerald-200 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-900/20' : 'border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800/60'">
                        <span class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide"
                            :class="mode ? 'text-emerald-700 dark:text-emerald-300' : 'text-zinc-600 dark:text-zinc-300'">
                            Output
                            <template x-if="mode">
                                <span class="inline-flex items-center gap-1 normal-case tracking-normal">
                                    <flux:icon.check-circle variant="mini" class="size-4" />
                                    <span class="font-medium">Valid JSON · <span x-text="mode"></span></span>
                                </span>
                            </template>
                        </span>
                        <flux:button type="button" size="xs" variant="ghost" icon="clipboard-document" x-on:click="copy()" x-bind:disabled="!output">
                            <span x-show="!copied">Copy</span>
                            <span x-show="copied" x-cloak>Copied!</span>
                        </flux:button>
                    </div>
                    <textarea x-model="output" rows="20" readonly spellcheck="false" placeholder="The formatted result appears here…"
                        class="min-h-[28rem] w-full flex-1 resize-y border-0 bg-transparent p-4 font-mono text-sm leading-relaxed text-zinc-800 placeholder-zinc-400 focus:outline-none focus:ring-0 dark:text-zinc-200"></textarea>
                    <div class="flex items-center gap-4 border-t px-3 py-1.5 text-xs text-zinc-500"
                        :class="mode ? 'border-emerald-200 bg-emerald-50/60 dark:border-emerald-800 dark:bg-emerald-900/10' : 'border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800/60'">
                        <span><span class="font-medium text-zinc-700 dark:text-zinc-300" x-text="output.length"></span> characters</span>
                        <span><span class="font-medium text-zinc-700 dark:text-zinc-300" x-text="lineCount(output)"></span> lines</span>
                        <template x-if="mode === 'minified' && input.length > output.length">
                            <span class="ml-auto font-medium text-emerald-600" x-text="'−' + (input.length - output.length) + ' characters saved'"></span>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </x-admin-section-card>
</div>
