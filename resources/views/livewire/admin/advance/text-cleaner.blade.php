@push('page-header-actions')
    <flux:button variant="ghost" size="sm" icon="cog-6-tooth"
        x-on:click="$dispatch('open-modal', { name: 'text-cleaner-settings' })">
        Settings
    </flux:button>
@endpush

{{-- The Alpine state sits on the outermost element so the card's header actions share it. --}}
<div class="w-full space-y-6" wire:key="text-cleaner" x-data="{
            input: '',
            output: '',
            copied: false,
            cleaned: false,
            textCase: 'keep',
            init() {
                try {
                    const saved = JSON.parse(localStorage.getItem('text-cleaner-settings') || 'null');
                    if (saved && saved.opts) {
                        Object.keys(this.opts).forEach(k => { if (k in saved.opts) this.opts[k] = !!saved.opts[k]; });
                        if (saved.textCase) this.textCase = saved.textCase;
                    }
                } catch (e) {}
                this.$watch('opts', () => this.persist());
                this.$watch('textCase', () => this.persist());
            },
            persist() {
                try { localStorage.setItem('text-cleaner-settings', JSON.stringify({ opts: this.opts, textCase: this.textCase })); } catch (e) {}
            },
            activeCount() { return Object.values(this.opts).filter(Boolean).length + (this.textCase !== 'keep' ? 1 : 0); },
            opts: {
                html: true, spaces: true, lines: true, blank: true, quotes: true, invisible: true,
                markdown: false, bullets: false, urls: false, emails: false, emojis: false,
                punctuation: false, duplicates: false, join: false,
            },
            labels: {
                html: 'Remove HTML tags',
                spaces: 'Collapse extra spaces',
                lines: 'Trim each line',
                blank: 'Remove extra blank lines',
                quotes: 'Straighten quotes & dashes',
                invisible: 'Remove hidden characters',
                markdown: 'Remove Markdown symbols',
                bullets: 'Remove bullets & numbering',
                urls: 'Remove URLs',
                emails: 'Remove email addresses',
                emojis: 'Remove emojis',
                punctuation: 'Fix spacing around punctuation',
                duplicates: 'Remove duplicate lines',
                join: 'Join lines into one paragraph',
            },
            toggleAll(state) { Object.keys(this.opts).forEach(k => this.opts[k] = state); },
            applyCase(t) {
                switch (this.textCase) {
                    case 'lower': return t.toLowerCase();
                    case 'upper': return t.toUpperCase();
                    case 'title': return t.toLowerCase().replace(/(^|[\s(\[{&quot;'-])(\p{L})/gu, (m, a, b) => a + b.toUpperCase());
                    case 'sentence': return t.toLowerCase().replace(/(^|[.!?]\s+|\n)(\p{L})/gu, (m, a, b) => a + b.toUpperCase());
                    default: return t;
                }
            },
            words(t) { const m = t.trim().match(/\S+/g); return m ? m.length : 0; },
            lineCount(t) { return t === '' ? 0 : t.split('\n').length; },
            clean() {
                let t = this.input;
                this.output = '';
                this.cleaned = false;
                if (!t.trim()) return;
                t = t.replace(/\r\n?/g, '\n');
                if (this.opts.html) {
                    t = t.replace(/<br\s*\/?>|<\/(p|div|li|h[1-6]|tr)>/gi, '\n').replace(/<[^>]+>/g, '');
                    const el = document.createElement('textarea');
                    el.innerHTML = t;
                    t = el.value;
                }
                if (this.opts.invisible) {
                    t = t.replace(/[​-‍⁠﻿­]/g, '').replace(/ /g, ' ');
                }
                if (this.opts.quotes) {
                    t = t.replace(/[‘’‚]/g, String.fromCharCode(39))
                         .replace(/[“”„]/g, String.fromCharCode(34))
                         .replace(/[–—]/g, '-')
                         .replace(/…/g, '...');
                }
                if (this.opts.markdown) {
                    t = t.replace(/^\s{0,3}#{1,6}\s+/gm, '').replace(/^\s{0,3}>\s?/gm, '')
                         .replace(/(\*\*|__)(.+?)\1/g, '$2').replace(/(\*|_)(.+?)\1/g, '$2')
                         .replace(/~~(.+?)~~/g, '$1').replace(/`+([^`]*)`+/g, '$1')
                         .replace(/!?\[([^\]]*)\]\([^)]*\)/g, '$1');
                }
                if (this.opts.bullets) {
                    t = t.replace(/^[ \t]*(?:[-*+•●◦▪‣⁃]|\d{1,3}[.)]|[a-zA-Z][.)])[ \t]+/gm, '');
                }
                if (this.opts.urls) t = t.replace(/(?:https?:\/\/|www\.)\S+/gi, '');
                if (this.opts.emails) t = t.replace(/[\w.+-]+@[\w-]+(?:\.[\w-]+)+/g, '');
                if (this.opts.emojis) t = t.replace(/[\p{Extended_Pictographic}️⃣]/gu, '');
                if (this.opts.punctuation) {
                    t = t.replace(/[ \t]+([,.;:!?।])/g, '$1').replace(/([,;:!?])(?=[^\s\d\n,;:!?\)\]'&quot;])/g, '$1 ');
                }
                if (this.opts.spaces) t = t.replace(/[ \t]{2,}/g, ' ');
                if (this.opts.lines) t = t.split('\n').map(l => l.trim()).join('\n');
                if (this.opts.duplicates) {
                    const seen = new Set();
                    t = t.split('\n').filter(l => { const k = l.trim().toLowerCase(); if (k === '') return true; if (seen.has(k)) return false; seen.add(k); return true; }).join('\n');
                }
                if (this.opts.join) t = t.split('\n').map(l => l.trim()).filter(Boolean).join(' ');
                if (this.opts.blank) t = t.replace(/\n{3,}/g, '\n\n');
                this.output = this.applyCase(t.trim());
                this.cleaned = true;
            },
            async paste() {
                try { this.input = await navigator.clipboard.readText(); this.clean(); } catch (e) { this.$refs.source.focus(); }
            },
            async copy() {
                if (!this.output) return;
                await navigator.clipboard.writeText(this.output);
                this.copied = true;
                setTimeout(() => this.copied = false, 1500);
            },
            clear() { this.input = ''; this.output = ''; this.cleaned = false; }
        }">
    <x-admin-section-card icon="sparkles" title="Text Cleaner" icon-color="bg-emerald-500/10 text-emerald-600"
        description="Paste text copied from a website, Word or a PDF and clean it up before using it in a post. Nothing is sent to the server.">

        <x-slot:actions>
            <flux:button type="button" size="sm" variant="primary" icon="sparkles" x-on:click="clean()">Clean text</flux:button>
        </x-slot:actions>

        <div class="space-y-5">

            {{-- Settings modal — every cleaning rule lives here --}}
            <flux:modal name="text-cleaner-settings" class="md:w-160"
                x-on:open-modal.window="if ($event.detail.name === 'text-cleaner-settings') $flux.modal('text-cleaner-settings').show()"
                x-on:close-modal.window="if ($event.detail.name === 'text-cleaner-settings') $flux.modal('text-cleaner-settings').close()">
                <div class="space-y-5">
                    <div class="flex items-center gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10">
                            <flux:icon.cog-6-tooth class="size-5 text-primary" />
                        </div>
                        <div>
                            <flux:heading>Text Cleaner settings</flux:heading>
                            <flux:text class="text-xs text-zinc-500">Choose what gets cleaned. Saved in this browser.</flux:text>
                        </div>
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Cleaning rules</span>
                            <span class="flex items-center gap-1 text-xs">
                                <button type="button" class="font-medium text-primary hover:underline" x-on:click="toggleAll(true)">Select all</button>
                                <span class="text-zinc-300">|</span>
                                <button type="button" class="font-medium text-zinc-500 hover:underline" x-on:click="toggleAll(false)">None</button>
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="(label, key) in labels" :key="key">
                                <label class="inline-flex cursor-pointer select-none items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-medium transition"
                                    :class="opts[key]
                                        ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300'
                                        : 'border-zinc-200 bg-white text-zinc-500 hover:border-zinc-300 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400'">
                                    <input type="checkbox" x-model="opts[key]" class="sr-only">
                                    <flux:icon.check x-show="opts[key]" x-cloak variant="micro" class="size-3.5" />
                                    <span x-text="label"></span>
                                </label>
                            </template>
                        </div>
                    </div>

                    <div class="border-t border-zinc-200 pt-4 dark:border-zinc-700">
                        <label class="flex items-center justify-between gap-3 text-sm font-medium text-zinc-700 dark:text-zinc-200">
                            Change case
                            <select x-model="textCase"
                                class="rounded-md border border-zinc-200 bg-white py-1.5 pl-2 pr-8 text-sm text-zinc-700 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">
                                <option value="keep">Keep as is</option>
                                <option value="lower">lowercase</option>
                                <option value="upper">UPPERCASE</option>
                                <option value="sentence">Sentence case</option>
                                <option value="title">Title Case</option>
                            </select>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2">
                        <flux:modal.close>
                            <flux:button size="sm" variant="primary">Done</flux:button>
                        </flux:modal.close>
                    </div>
                </div>
            </flux:modal>

            {{-- Side-by-side panes --}}
            <div class="grid gap-4 lg:grid-cols-2">
                {{-- Original --}}
                <div class="flex flex-col overflow-hidden rounded-lg border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex items-center justify-between border-b border-zinc-200 bg-zinc-50 px-3 py-2 dark:border-zinc-700 dark:bg-zinc-800/60">
                        <span class="text-xs font-semibold uppercase tracking-wide text-zinc-600 dark:text-zinc-300">Original text</span>
                        <div class="flex items-center gap-1">
                            <flux:button type="button" size="xs" variant="ghost" icon="clipboard" x-on:click="paste()">Paste</flux:button>
                            <flux:button type="button" size="xs" variant="ghost" icon="trash" x-on:click="clear()">Clear</flux:button>
                        </div>
                    </div>
                    <textarea x-ref="source" x-model="input" rows="20" spellcheck="false" placeholder="Paste your text here…"
                        class="min-h-112 w-full flex-1 resize-y border-0 bg-transparent p-4 text-sm leading-relaxed text-zinc-800 placeholder-zinc-400 focus:outline-none focus:ring-0 dark:text-zinc-200"></textarea>
                    <div class="flex items-center gap-4 border-t border-zinc-200 bg-zinc-50 px-3 py-1.5 text-xs text-zinc-500 dark:border-zinc-700 dark:bg-zinc-800/60">
                        <span><span class="font-medium text-zinc-700 dark:text-zinc-300" x-text="input.length"></span> characters</span>
                        <span><span class="font-medium text-zinc-700 dark:text-zinc-300" x-text="words(input)"></span> words</span>
                        <span><span class="font-medium text-zinc-700 dark:text-zinc-300" x-text="lineCount(input)"></span> lines</span>
                    </div>
                </div>

                {{-- Cleaned --}}
                <div class="flex flex-col overflow-hidden rounded-lg border bg-white dark:bg-zinc-900"
                    :class="cleaned ? 'border-emerald-300 dark:border-emerald-700' : 'border-zinc-200 dark:border-zinc-700'">
                    <div class="flex items-center justify-between border-b px-3 py-2"
                        :class="cleaned ? 'border-emerald-200 bg-emerald-50 dark:border-emerald-800 dark:bg-emerald-900/20' : 'border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800/60'">
                        <span class="flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide"
                            :class="cleaned ? 'text-emerald-700 dark:text-emerald-300' : 'text-zinc-600 dark:text-zinc-300'">
                            Cleaned text
                            <flux:icon.check-circle x-show="cleaned" x-cloak variant="mini" class="size-4" />
                        </span>
                        <flux:button type="button" size="xs" variant="ghost" icon="clipboard-document" x-on:click="copy()" x-bind:disabled="!output">
                            <span x-show="!copied">Copy</span>
                            <span x-show="copied" x-cloak>Copied!</span>
                        </flux:button>
                    </div>
                    <textarea x-model="output" rows="20" readonly spellcheck="false" placeholder="The cleaned text appears here…"
                        class="min-h-112 w-full flex-1 resize-y border-0 bg-transparent p-4 text-sm leading-relaxed text-zinc-800 placeholder-zinc-400 focus:outline-none focus:ring-0 dark:text-zinc-200"></textarea>
                    <div class="flex items-center gap-4 border-t px-3 py-1.5 text-xs text-zinc-500"
                        :class="cleaned ? 'border-emerald-200 bg-emerald-50/60 dark:border-emerald-800 dark:bg-emerald-900/10' : 'border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800/60'">
                        <span><span class="font-medium text-zinc-700 dark:text-zinc-300" x-text="output.length"></span> characters</span>
                        <span><span class="font-medium text-zinc-700 dark:text-zinc-300" x-text="words(output)"></span> words</span>
                        <span><span class="font-medium text-zinc-700 dark:text-zinc-300" x-text="lineCount(output)"></span> lines</span>
                        <template x-if="cleaned && input.length > output.length">
                            <span class="ml-auto font-medium text-emerald-600" x-text="'−' + (input.length - output.length) + ' characters removed'"></span>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </x-admin-section-card>
</div>
