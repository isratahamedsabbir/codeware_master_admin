<div class="w-full" wire:key="image-editor">
    <div wire:ignore x-data="imageEditor()" x-init="boot(@js($initial))"
        x-on:keydown.window.ctrl.z.prevent="undo()" x-on:keydown.window.ctrl.y.prevent="redo()"
        x-on:pointermove.window="move($event)" x-on:pointerup.window="up($event)"
        x-bind:style="boxH ? 'height:' + boxH + 'px' : ''"
        class="relative flex flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white text-sm text-zinc-800 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">

        <input type="file" x-ref="file" class="hidden" accept="image/png,image/jpeg,image/webp,image/gif,image/avif" x-on:change="onFile($event)">

        {{-- ===== Menu bar ===== --}}
        <div class="relative z-30 flex items-center gap-1 border-b border-zinc-200 px-2 py-1 dark:border-zinc-700">
            <template x-for="m in menus" x-bind:key="m.key">
                <div class="relative">
                    <button type="button" x-on:click="menu = menu === m.key ? null : m.key" x-on:mouseenter="if (menu) menu = m.key"
                        class="rounded-md px-3 py-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-800"
                        x-bind:class="menu === m.key && 'bg-zinc-100 dark:bg-zinc-800'" x-text="m.label"></button>
                    <div x-show="menu === m.key" x-cloak x-on:click.outside="menu === m.key && (menu = null)"
                        class="absolute left-0 top-full mt-1 w-56 rounded-lg border border-zinc-200 bg-white p-1 shadow-lg dark:border-zinc-700 dark:bg-zinc-800">
                        <template x-for="it in m.items" x-bind:key="it.label">
                            <button type="button" x-on:click="menu = null; it.run()"
                                class="flex w-full items-center justify-between rounded-md px-3 py-1.5 text-left hover:bg-zinc-100 dark:hover:bg-zinc-700">
                                <span x-text="it.label"></span><span class="text-xs text-zinc-400" x-text="it.key || ''"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <span class="mx-2 h-5 w-px bg-zinc-200 dark:bg-zinc-700"></span>
            <button type="button" title="Save to gallery" x-on:click="saveToGallery()" x-bind:disabled="saving" class="rounded-md p-1.5 hover:bg-zinc-100 disabled:opacity-40 dark:hover:bg-zinc-800"><flux:icon.photo class="size-5" /></button>
            <button type="button" title="Download" x-on:click="download()" class="rounded-md p-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-800"><flux:icon.arrow-down-tray class="size-5" /></button>
            <span class="mx-2 h-5 w-px bg-zinc-200 dark:bg-zinc-700"></span>
            <button type="button" title="Undo (Ctrl+Z)" x-on:click="undo()" x-bind:disabled="!history.length" class="rounded-md p-1.5 hover:bg-zinc-100 disabled:opacity-30 dark:hover:bg-zinc-800"><flux:icon.arrow-uturn-left class="size-5" /></button>
            <button type="button" title="Redo (Ctrl+Y)" x-on:click="redo()" x-bind:disabled="!redoStack.length" class="rounded-md p-1.5 hover:bg-zinc-100 disabled:opacity-30 dark:hover:bg-zinc-800"><flux:icon.arrow-uturn-right class="size-5" /></button>

            <span class="ml-auto truncate pr-2 text-xs text-zinc-400" x-text="name"></span>
        </div>

        {{-- ===== Ribbon ===== --}}
        <div class="relative z-20 flex items-stretch overflow-x-auto border-b border-zinc-200 bg-zinc-50 px-2 py-2 dark:border-zinc-700 dark:bg-zinc-950/40">

            {{-- Selection --}}
            <div class="flex flex-col items-center px-3">
                <div class="flex flex-1 items-center">
                    <button type="button" x-on:click="setTool('crop')" class="flex w-16 flex-col items-center gap-1 rounded-lg p-2 hover:bg-zinc-200/60 dark:hover:bg-zinc-800"
                        x-bind:class="tool === 'crop' && 'bg-sky-100 ring-1 ring-sky-400 dark:bg-sky-950'">
                        <flux:icon.scissors class="size-7" /><span class="text-[11px]">Crop</span>
                    </button>
                </div>
                <div class="mt-1 text-[11px] text-zinc-500">Selection</div>
            </div>
            <div class="mx-1 w-px bg-zinc-200 dark:bg-zinc-700"></div>

            {{-- Image --}}
            <div class="flex flex-col items-center px-3">
                <div class="grid flex-1 grid-cols-3 content-center gap-1">
                    <button type="button" title="Resize" x-on:click="togglePanel('resize')" class="rounded-lg p-2 hover:bg-zinc-200/60 dark:hover:bg-zinc-800" x-bind:class="panel === 'resize' && 'bg-sky-100 dark:bg-sky-950'"><flux:icon.arrows-pointing-out class="size-6" /></button>
                    <button type="button" title="Rotate left" x-on:click="rotate(270)" class="rounded-lg p-2 hover:bg-zinc-200/60 dark:hover:bg-zinc-800"><flux:icon.arrow-uturn-left class="size-6" /></button>
                    <button type="button" title="Rotate right" x-on:click="rotate(90)" class="rounded-lg p-2 hover:bg-zinc-200/60 dark:hover:bg-zinc-800"><flux:icon.arrow-uturn-right class="size-6" /></button>
                    <button type="button" title="Adjust (brightness, contrast…)" x-on:click="togglePanel('adjust')" class="rounded-lg p-2 hover:bg-zinc-200/60 dark:hover:bg-zinc-800" x-bind:class="panel === 'adjust' && 'bg-sky-100 dark:bg-sky-950'"><flux:icon.adjustments-horizontal class="size-6" /></button>
                    <button type="button" title="Flip horizontal" x-on:click="flip(true)" class="rounded-lg p-2 hover:bg-zinc-200/60 dark:hover:bg-zinc-800"><flux:icon.arrows-right-left class="size-6" /></button>
                    <button type="button" title="Flip vertical" x-on:click="flip(false)" class="rounded-lg p-2 hover:bg-zinc-200/60 dark:hover:bg-zinc-800"><flux:icon.arrows-up-down class="size-6" /></button>
                </div>
                <div class="mt-1 text-[11px] text-zinc-500">Image</div>
            </div>
            <div class="mx-1 w-px bg-zinc-200 dark:bg-zinc-700"></div>

            {{-- Background --}}
            <div class="flex flex-col items-center px-3">
                <div class="flex flex-1 items-center">
                    <button type="button" x-on:click="togglePanel('bg')" class="flex w-20 flex-col items-center gap-1 rounded-lg p-2 hover:bg-zinc-200/60 dark:hover:bg-zinc-800"
                        x-bind:class="(panel === 'bg' || tool === 'wand') && 'bg-sky-100 ring-1 ring-sky-400 dark:bg-sky-950'">
                        <flux:icon.sparkles class="size-7" /><span class="text-[11px] leading-tight">Remove bg</span>
                    </button>
                </div>
                <div class="mt-1 text-[11px] text-zinc-500">Background</div>
            </div>
            <div class="mx-1 w-px bg-zinc-200 dark:bg-zinc-700"></div>

            {{-- Tools --}}
            <div class="flex flex-col items-center px-3">
                <div class="grid flex-1 grid-cols-3 content-center gap-1">
                    <template x-for="t in tools" x-bind:key="t.key">
                        <button type="button" x-bind:title="t.label" x-on:click="setTool(t.key)" class="flex size-9 items-center justify-center rounded-lg hover:bg-zinc-200/60 dark:hover:bg-zinc-800"
                            x-bind:class="tool === t.key && 'bg-sky-100 ring-1 ring-sky-400 dark:bg-sky-950'">
                            <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" x-html="t.icon"></svg>
                        </button>
                    </template>
                </div>
                <div class="mt-1 text-[11px] text-zinc-500">Tools</div>
            </div>
            <div class="mx-1 w-px bg-zinc-200 dark:bg-zinc-700"></div>

            {{-- Brushes --}}
            <div class="relative flex flex-col items-center px-3">
                <div class="flex flex-1 items-center">
                    <button type="button" x-on:click="setTool('brush'); menu = menu === 'brushes' ? null : 'brushes'"
                        class="flex w-16 flex-col items-center gap-1 rounded-lg p-2 hover:bg-zinc-200/60 dark:hover:bg-zinc-800"
                        x-bind:class="tool === 'brush' && 'bg-sky-100 ring-1 ring-sky-400 dark:bg-sky-950'">
                        <flux:icon.paint-brush class="size-7" /><span class="text-[11px] capitalize" x-text="brush"></span>
                    </button>
                </div>
                <div class="mt-1 text-[11px] text-zinc-500">Brushes</div>
                <div x-show="menu === 'brushes'" x-cloak x-on:click.outside="menu === 'brushes' && (menu = null)"
                    class="absolute left-0 top-full z-40 mt-1 w-40 rounded-lg border border-zinc-200 bg-white p-1 shadow-lg dark:border-zinc-700 dark:bg-zinc-800">
                    <template x-for="b in ['round', 'square', 'spray']" x-bind:key="b">
                        <button type="button" x-on:click="brush = b; menu = null" class="w-full rounded-md px-3 py-1.5 text-left capitalize hover:bg-zinc-100 dark:hover:bg-zinc-700"
                            x-bind:class="brush === b && 'font-semibold text-sky-600'" x-text="b"></button>
                    </template>
                </div>
            </div>
            <div class="mx-1 w-px bg-zinc-200 dark:bg-zinc-700"></div>

            {{-- Shapes --}}
            <div class="flex flex-col items-center px-3">
                <div class="grid flex-1 grid-cols-6 content-center gap-0.5">
                    <template x-for="s in shapes" x-bind:key="s.k">
                        <button type="button" x-bind:title="s.k" x-on:click="shape = s.k; setTool('shape')" class="flex size-8 items-center justify-center rounded-md hover:bg-zinc-200/60 dark:hover:bg-zinc-800"
                            x-bind:class="tool === 'shape' && shape === s.k && 'bg-sky-100 ring-1 ring-sky-400 dark:bg-sky-950'">
                            <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" x-html="s.i"></svg>
                        </button>
                    </template>
                </div>
                <div class="mt-1 text-[11px] text-zinc-500">Shapes</div>
            </div>
            <div class="mx-1 w-px bg-zinc-200 dark:bg-zinc-700"></div>

            {{-- Colors --}}
            <div class="flex flex-col items-center px-3">
                <div class="flex flex-1 items-center gap-3">
                    <div class="relative size-12">
                        <button type="button" title="Secondary colour (click to swap)" x-on:click="swapColors()" class="absolute bottom-0 right-0 size-7 rounded-full border-2 border-zinc-300 dark:border-zinc-600" x-bind:style="'background:' + color2"></button>
                        <label title="Primary colour" class="absolute left-0 top-0 block size-9 cursor-pointer rounded-full border-2 border-sky-500 shadow" x-bind:style="'background:' + color">
                            <input type="color" class="invisible size-full" x-model="color">
                        </label>
                    </div>
                    <div class="grid grid-cols-10 gap-1">
                        <template x-for="c in palette" x-bind:key="c">
                            <button type="button" x-bind:title="c" x-on:click="color = c" x-on:contextmenu.prevent="color2 = c"
                                class="size-5 rounded-full border border-zinc-300 hover:scale-110 dark:border-zinc-600" x-bind:style="'background:' + c"></button>
                        </template>
                    </div>
                </div>
                <div class="mt-1 text-[11px] text-zinc-500">Colors <span class="text-zinc-400">(right-click = secondary)</span></div>
            </div>
        </div>

        {{-- ===== Floating tool panel (tool / panel specific) ===== --}}
        {{-- Floats over the canvas without moving it; drag the header to reposition. --}}
        <div x-show="optionsOpen()" x-cloak
            x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 scale-95"
            class="absolute right-6 top-46 z-40 w-80 max-w-[calc(100%-2rem)] overflow-hidden rounded-2xl border border-zinc-200/80 bg-white/95 shadow-[0_24px_60px_-12px_rgba(0,0,0,.35)] ring-1 ring-black/5 backdrop-blur dark:border-zinc-700 dark:bg-zinc-800/95"
            x-bind:style="'transform:translate(' + fx + 'px,' + fy + 'px)'">

            {{-- Header (drag handle) --}}
            <div class="flex cursor-grab touch-none select-none items-center gap-3 border-b border-zinc-100 px-4 py-3 active:cursor-grabbing dark:border-zinc-700"
                x-on:pointerdown.prevent="startFloatDrag($event)">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400">
                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" x-html="optionsIcon()"></svg>
                </span>
                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-semibold leading-tight text-zinc-900 dark:text-zinc-50" x-text="optionsTitle()"></div>
                    <div class="truncate text-[11px] leading-tight text-zinc-400" x-text="optionsHint()"></div>
                </div>
                <svg viewBox="0 0 24 24" class="size-4 shrink-0 text-zinc-300" fill="currentColor"><circle cx="9" cy="6" r="1.4"/><circle cx="15" cy="6" r="1.4"/><circle cx="9" cy="12" r="1.4"/><circle cx="15" cy="12" r="1.4"/><circle cx="9" cy="18" r="1.4"/><circle cx="15" cy="18" r="1.4"/></svg>
                <button type="button" x-on:pointerdown.stop x-on:click="closeOptions()" title="Close"
                    class="flex size-7 shrink-0 items-center justify-center rounded-full text-zinc-400 transition hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-700 dark:hover:text-zinc-100">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>

            <div class="max-h-[56vh] space-y-4 overflow-y-auto p-4">

                {{-- Crop --}}
                <template x-if="tool === 'crop' && !panel">
                    <div class="space-y-4">
                        <div>
                            <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-zinc-400">Aspect ratio</div>
                            <div class="grid grid-cols-3 gap-1 rounded-lg bg-zinc-100 p-1 dark:bg-zinc-900">
                                <template x-for="r in ['Free','1:1','4:3','3:2','16:9','9:16']" x-bind:key="r">
                                    <button type="button" x-on:click="setRatio(r)" class="rounded-md px-2 py-1.5 text-xs font-medium transition"
                                        x-bind:class="ratio === r ? 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:hover:text-zinc-200'" x-text="r"></button>
                                </template>
                            </div>
                        </div>
                        <div class="rounded-lg bg-zinc-50 px-3 py-2 text-xs text-zinc-500 dark:bg-zinc-900">
                            <template x-if="crop"><span>Selection: <b class="tabular-nums text-zinc-800 dark:text-zinc-100" x-text="Math.round(crop.w / scale) + ' × ' + Math.round(crop.h / scale) + ' px'"></b></span></template>
                            <template x-if="!crop"><span>Drag on the image to select an area. Drag inside to move; use the corners to resize.</span></template>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-zinc-100 pt-3 dark:border-zinc-700">
                            <flux:button type="button" size="sm" variant="ghost" x-on:click="closeOptions()">Cancel</flux:button>
                            <flux:button type="button" size="sm" variant="primary" x-bind:disabled="!crop" x-on:click="applyCrop()">Apply crop</flux:button>
                        </div>
                    </div>
                </template>

                {{-- Text --}}
                <template x-if="tool === 'text' && !panel">
                    <div class="space-y-3">
                        <div>
                            <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-zinc-400">Text</div>
                            <textarea x-model="textValue" rows="2" placeholder="Type here, then click on the image"
                                class="w-full resize-none rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 dark:border-zinc-600 dark:bg-zinc-900"></textarea>
                        </div>
                        <div class="flex items-end gap-2">
                            <label class="flex-1 text-xs font-medium text-zinc-600 dark:text-zinc-300">Font size
                                <input type="number" min="6" max="400" x-model.number="fontSize"
                                    class="mt-1 h-9 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 dark:border-zinc-600 dark:bg-zinc-900">
                            </label>
                            <button type="button" x-on:click="bold = !bold" title="Bold"
                                class="flex h-9 w-9 items-center justify-center rounded-lg border text-sm font-bold transition"
                                x-bind:class="bold ? 'border-sky-500 bg-sky-50 text-sky-700 dark:bg-sky-950' : 'border-zinc-300 text-zinc-500 dark:border-zinc-600'">B</button>
                        </div>
                    </div>
                </template>

                {{-- Shape style --}}
                <template x-if="tool === 'shape' && !panel">
                    <div>
                        <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-zinc-400">Style</div>
                        <div class="flex rounded-lg bg-zinc-100 p-1 dark:bg-zinc-900">
                            <template x-for="s in [['outline','Outline'],['fill','Solid'],['both','Both']]" x-bind:key="s[0]">
                                <button type="button" x-on:click="shapeStyle = s[0]" class="flex-1 rounded-md px-2 py-1.5 text-xs font-medium transition"
                                    x-bind:class="shapeStyle === s[0] ? 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:hover:text-zinc-200'" x-text="s[1]"></button>
                            </template>
                        </div>
                        <p class="mt-2 text-[11px] leading-snug text-zinc-400">Outline uses the primary colour; “Both” fills with the secondary. Hold Shift for equal sides.</p>
                    </div>
                </template>

                {{-- Fill --}}
                <template x-if="tool === 'fill' && !panel">
                    <div>
                        <div class="mb-1.5 flex items-center justify-between"><span class="text-xs font-medium text-zinc-600 dark:text-zinc-300">Tolerance</span><span class="rounded-md bg-zinc-100 px-1.5 py-0.5 text-[11px] font-medium tabular-nums text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200" x-text="tol + '%'"></span></div>
                        <input type="range" min="0" max="60" x-model.number="tol" class="w-full accent-sky-600">
                        <p class="mt-1.5 text-[11px] text-zinc-400">Click an area of the image to fill it with the primary colour.</p>
                    </div>
                </template>

                {{-- Size / opacity (and brush type) --}}
                <template x-if="['pencil', 'brush', 'eraser', 'shape', 'fill', 'text'].includes(tool) && !panel">
                    <div class="space-y-4">
                        <div x-show="tool === 'brush'">
                            <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-zinc-400">Brush</div>
                            <div class="flex rounded-lg bg-zinc-100 p-1 dark:bg-zinc-900">
                                <template x-for="b in ['round', 'square', 'spray']" x-bind:key="b">
                                    <button type="button" x-on:click="brush = b" class="flex-1 rounded-md px-2 py-1.5 text-xs font-medium capitalize transition"
                                        x-bind:class="brush === b ? 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:hover:text-zinc-200'" x-text="b"></button>
                                </template>
                            </div>
                        </div>
                        <div x-show="['pencil', 'brush', 'eraser', 'shape'].includes(tool)">
                            <div class="mb-1.5 flex items-center justify-between"><span class="text-xs font-medium text-zinc-600 dark:text-zinc-300" x-text="tool === 'shape' ? 'Line thickness' : 'Size'"></span><span class="rounded-md bg-zinc-100 px-1.5 py-0.5 text-[11px] font-medium tabular-nums text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200" x-text="size + ' px'"></span></div>
                            <input type="range" min="1" max="80" x-model.number="size" class="w-full accent-sky-600">
                        </div>
                        <div x-show="tool !== 'eraser'">
                            <div class="mb-1.5 flex items-center justify-between"><span class="text-xs font-medium text-zinc-600 dark:text-zinc-300">Opacity</span><span class="rounded-md bg-zinc-100 px-1.5 py-0.5 text-[11px] font-medium tabular-nums text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200" x-text="opacity + '%'"></span></div>
                            <input type="range" min="5" max="100" x-model.number="opacity" class="w-full accent-sky-600">
                        </div>
                        <p x-show="tool === 'eraser'" class="text-[11px] leading-snug text-zinc-400">The eraser paints with the secondary colour. To make areas transparent use Remove bg.</p>
                    </div>
                </template>

                {{-- Resize --}}
                <template x-if="panel === 'resize'">
                    <div class="space-y-4">
                        <div class="flex items-end gap-2">
                            <label class="flex-1 text-xs font-medium text-zinc-600 dark:text-zinc-300">Width (px)
                                <input type="number" min="1" max="8000" x-model.number="nw" x-on:input="onW()" class="mt-1 h-9 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 dark:border-zinc-600 dark:bg-zinc-900">
                            </label>
                            <button type="button" x-on:click="lock = !lock" x-bind:title="lock ? 'Proportions locked' : 'Proportions free'"
                                class="flex size-9 shrink-0 items-center justify-center rounded-lg border transition"
                                x-bind:class="lock ? 'border-sky-500 bg-sky-50 text-sky-600 dark:bg-sky-950' : 'border-zinc-300 text-zinc-400 dark:border-zinc-600'">
                                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13.2 10.8a4 4 0 010 5.6l-2.8 2.8a4 4 0 01-5.6-5.6l1.4-1.4m10.4-2.8l1.4-1.4a4 4 0 00-5.6-5.6L10.2 5.2a4 4 0 000 5.6"/></svg>
                            </button>
                            <label class="flex-1 text-xs font-medium text-zinc-600 dark:text-zinc-300">Height (px)
                                <input type="number" min="1" max="8000" x-model.number="nh" x-on:input="onH()" class="mt-1 h-9 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 dark:border-zinc-600 dark:bg-zinc-900">
                            </label>
                        </div>
                        <div>
                            <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-zinc-400">Presets</div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="p in [25, 50, 75, 150, 200]" x-bind:key="p"><button type="button" x-on:click="scalePct(p)" class="rounded-full border border-zinc-200 px-2.5 py-1 text-xs text-zinc-600 transition hover:border-sky-400 hover:text-sky-600 dark:border-zinc-600 dark:text-zinc-300" x-text="p + '%'"></button></template>
                                <template x-for="p in [1920, 1280, 800]" x-bind:key="'w' + p"><button type="button" x-on:click="setWidth(p)" class="rounded-full border border-zinc-200 px-2.5 py-1 text-xs text-zinc-600 transition hover:border-sky-400 hover:text-sky-600 dark:border-zinc-600 dark:text-zinc-300" x-text="p + ' px wide'"></button></template>
                            </div>
                        </div>
                        <div class="rounded-lg bg-zinc-50 px-3 py-2 text-xs text-zinc-500 dark:bg-zinc-900">
                            <span class="tabular-nums" x-text="w + ' × ' + h"></span> → <b class="tabular-nums text-zinc-800 dark:text-zinc-100" x-text="(nw || 0) + ' × ' + (nh || 0)"></b> px
                        </div>
                        <div class="flex justify-end gap-2 border-t border-zinc-100 pt-3 dark:border-zinc-700">
                            <flux:button type="button" size="sm" variant="ghost" x-on:click="closeOptions()">Close</flux:button>
                            <flux:button type="button" size="sm" variant="primary" x-bind:disabled="nw === w && nh === h" x-on:click="applyResize()">Apply size</flux:button>
                        </div>
                    </div>
                </template>

                {{-- Adjust --}}
                <template x-if="panel === 'adjust'">
                    <div class="space-y-4">
                        <template x-for="f in sliders" x-bind:key="f.key">
                            <div>
                                <div class="mb-1.5 flex items-center justify-between"><span class="text-xs font-medium text-zinc-600 dark:text-zinc-300" x-text="f.label"></span><span class="rounded-md bg-zinc-100 px-1.5 py-0.5 text-[11px] font-medium tabular-nums text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200" x-text="adj[f.key] + f.unit"></span></div>
                                <input type="range" class="w-full accent-sky-600" x-bind:min="f.min" x-bind:max="f.max" x-bind:step="f.step" x-model.number="adj[f.key]" x-on:input="queue()">
                            </div>
                        </template>
                        <p x-show="!filterSupported" class="text-[11px] text-amber-600">Colour adjustments aren't supported in this browser (Safari).</p>
                        <div class="flex justify-end gap-2 border-t border-zinc-100 pt-3 dark:border-zinc-700">
                            <flux:button type="button" size="sm" variant="ghost" x-on:click="resetAdj()">Reset</flux:button>
                            <flux:button type="button" size="sm" variant="primary" x-on:click="closeOptions()">Done</flux:button>
                        </div>
                    </div>
                </template>

                {{-- Remove background --}}
                <template x-if="panel === 'bg' || tool === 'wand'">
                    <div class="space-y-4">
                        <div class="rounded-xl border border-sky-200 bg-sky-50/60 p-3 dark:border-sky-900 dark:bg-sky-950/30">
                            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-sky-800 dark:text-sky-200">
                                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" x-html="icons.bg"></svg> Automatic (AI)
                            </div>
                            <flux:button type="button" size="sm" variant="primary" class="w-full" x-bind:disabled="aiBusy" x-on:click="removeAI()"><span x-text="aiBusy ? 'Working…' : 'Remove background'"></span></flux:button>
                            <p x-show="aiMsg" x-text="aiMsg" class="mt-2 text-xs text-sky-700 dark:text-sky-300"></p>
                            <p class="mt-2 text-[11px] leading-snug text-zinc-500">Runs in your browser. First use downloads a ~40&nbsp;MB model.</p>
                        </div>

                        <div class="flex items-center gap-3 text-[11px] uppercase tracking-wide text-zinc-400"><span class="h-px flex-1 bg-zinc-200 dark:bg-zinc-700"></span>or by colour<span class="h-px flex-1 bg-zinc-200 dark:bg-zinc-700"></span></div>

                        <div>
                            <div class="mb-1.5 flex items-center justify-between"><span class="text-xs font-medium text-zinc-600 dark:text-zinc-300">Tolerance</span><span class="rounded-md bg-zinc-100 px-1.5 py-0.5 text-[11px] font-medium tabular-nums text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200" x-text="tol + '%'"></span></div>
                            <input type="range" min="1" max="60" x-model.number="tol" class="w-full accent-sky-600">
                        </div>
                        <div>
                            <div class="mb-1.5 flex items-center justify-between"><span class="text-xs font-medium text-zinc-600 dark:text-zinc-300">Edge softness</span><span class="rounded-md bg-zinc-100 px-1.5 py-0.5 text-[11px] font-medium tabular-nums text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200" x-text="feather + ' px'"></span></div>
                            <input type="range" min="0" max="5" x-model.number="feather" class="w-full accent-sky-600">
                        </div>
                        <label class="flex cursor-pointer items-center justify-between rounded-lg bg-zinc-50 px-3 py-2 text-xs text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
                            Connected area only
                            <input type="checkbox" x-model="contiguous" class="size-4 rounded accent-sky-600">
                        </label>
                        <flux:button type="button" size="sm" icon="eye-dropper" class="w-full" x-bind:variant="tool === 'wand' ? 'primary' : 'filled'" x-on:click="tool === 'wand' ? closeOptions() : setTool('wand')">
                            <span x-text="tool === 'wand' ? 'Picking… click the image (tap to stop)' : 'Pick a colour to remove'"></span>
                        </flux:button>
                        <p x-show="transparent" class="rounded-lg bg-emerald-50 px-3 py-2 text-[11px] text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">Transparent areas need PNG or WebP — JPG fills them with white.</p>
                    </div>
                </template>

                {{-- New canvas --}}
                <template x-if="panel === 'new'">
                    <div class="space-y-4">
                        <div class="flex items-end gap-2">
                            <label class="flex-1 text-xs font-medium text-zinc-600 dark:text-zinc-300">Width (px)
                                <input type="number" min="1" max="8000" x-model.number="newW" class="mt-1 h-9 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 dark:border-zinc-600 dark:bg-zinc-900">
                            </label>
                            <span class="pb-2 text-zinc-400">×</span>
                            <label class="flex-1 text-xs font-medium text-zinc-600 dark:text-zinc-300">Height (px)
                                <input type="number" min="1" max="8000" x-model.number="newH" class="mt-1 h-9 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 dark:border-zinc-600 dark:bg-zinc-900">
                            </label>
                        </div>
                        <div>
                            <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-zinc-400">Presets</div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="p in [[1152, 648, 'Default'], [1920, 1080, 'Full HD'], [1080, 1080, 'Square'], [1200, 630, 'Social'], [800, 600, '4:3']]" x-bind:key="p[2]">
                                    <button type="button" x-on:click="newW = p[0]; newH = p[1]" class="rounded-full border border-zinc-200 px-2.5 py-1 text-xs text-zinc-600 transition hover:border-sky-400 hover:text-sky-600 dark:border-zinc-600 dark:text-zinc-300" x-text="p[2]"></button>
                                </template>
                            </div>
                        </div>
                        <label class="flex cursor-pointer items-center justify-between rounded-lg bg-zinc-50 px-3 py-2 text-xs text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
                            Transparent background
                            <input type="checkbox" x-model="newTransparent" class="size-4 rounded accent-sky-600">
                        </label>
                        <div class="flex justify-end gap-2 border-t border-zinc-100 pt-3 dark:border-zinc-700">
                            <flux:button type="button" size="sm" variant="ghost" x-on:click="closeOptions()">Cancel</flux:button>
                            <flux:button type="button" size="sm" variant="primary" x-on:click="newCanvas()">Create canvas</flux:button>
                        </div>
                    </div>
                </template>

                {{-- Export --}}
                <template x-if="panel === 'export'">
                    <div class="space-y-4">
                        <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-300">File name
                            <input type="text" x-model="name" class="mt-1 h-9 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 dark:border-zinc-600 dark:bg-zinc-900">
                        </label>
                        <div>
                            <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-zinc-400">Format</div>
                            <div class="flex rounded-lg bg-zinc-100 p-1 dark:bg-zinc-900">
                                <template x-for="f in [['image/png','PNG'],['image/jpeg','JPG'],['image/webp','WebP']]" x-bind:key="f[0]">
                                    <button type="button" x-on:click="fmt = f[0]" class="flex-1 rounded-md px-2 py-1.5 text-xs font-medium transition"
                                        x-bind:class="fmt === f[0] ? 'bg-white text-zinc-900 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:hover:text-zinc-200'" x-text="f[1]"></button>
                                </template>
                            </div>
                        </div>
                        <div x-show="fmt !== 'image/png'">
                            <div class="mb-1.5 flex items-center justify-between"><span class="text-xs font-medium text-zinc-600 dark:text-zinc-300">Quality</span><span class="rounded-md bg-zinc-100 px-1.5 py-0.5 text-[11px] font-medium tabular-nums text-zinc-600 dark:bg-zinc-700 dark:text-zinc-200" x-text="quality + '%'"></span></div>
                            <input type="range" min="10" max="100" x-model.number="quality" class="w-full accent-sky-600">
                        </div>
                        <div class="rounded-lg bg-zinc-50 px-3 py-2 text-xs text-zinc-500 dark:bg-zinc-900">
                            Output: <b class="tabular-nums text-zinc-800 dark:text-zinc-100" x-text="w + ' × ' + h + ' px'"></b> · <span x-text="ext().toUpperCase()"></span>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-zinc-100 pt-3 dark:border-zinc-700">
                            <flux:button type="button" size="sm" icon="arrow-down-tray" x-on:click="download()">Download</flux:button>
                            <flux:button type="button" size="sm" variant="primary" icon="photo" x-bind:disabled="saving" x-on:click="saveToGallery()"><span x-text="saving ? 'Saving…' : 'Save to gallery'"></span></flux:button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- ===== Stage ===== --}}
        <div class="flex min-h-0 flex-1">
            <div x-ref="stage" class="relative min-h-0 min-w-0 flex-1 overflow-auto bg-zinc-100 dark:bg-zinc-950"
                x-on:dragover.prevent x-on:drop.prevent="onDrop($event)" x-on:pointerleave="cx = null">
                <div class="flex min-h-full min-w-full p-6">
                    <div class="relative m-auto shrink-0 bg-[conic-gradient(#e4e4e7_25%,#fafafa_0_50%,#e4e4e7_0_75%,#fafafa_0)] bg-size-[16px_16px] shadow-md ring-1 ring-zinc-300 dark:ring-zinc-700"
                        x-bind:style="'width:' + vw + 'px;height:' + vh + 'px'">
                        <canvas x-ref="view" class="block"></canvas>

                        <div class="absolute inset-0 touch-none select-none" x-bind:style="'cursor:' + cursor()" x-on:pointerdown="down($event)" x-on:contextmenu.prevent>
                            <template x-if="tool === 'crop' && crop">
                                <div class="absolute border-2 border-white shadow-[0_0_0_9999px_rgba(0,0,0,.55)]"
                                    x-bind:style="'left:' + crop.x + 'px;top:' + crop.y + 'px;width:' + crop.w + 'px;height:' + crop.h + 'px'">
                                    <span class="absolute -left-1.5 -top-1.5 size-3 cursor-nwse-resize rounded-sm bg-white ring-1 ring-sky-500" data-handle="nw"></span>
                                    <span class="absolute -right-1.5 -top-1.5 size-3 cursor-nesw-resize rounded-sm bg-white ring-1 ring-sky-500" data-handle="ne"></span>
                                    <span class="absolute -bottom-1.5 -left-1.5 size-3 cursor-nesw-resize rounded-sm bg-white ring-1 ring-sky-500" data-handle="sw"></span>
                                    <span class="absolute -bottom-1.5 -right-1.5 size-3 cursor-nwse-resize rounded-sm bg-white ring-1 ring-sky-500" data-handle="se"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
                <p x-show="error" x-text="error" class="absolute bottom-2 left-3 right-3 rounded-md bg-red-50 px-3 py-1.5 text-xs text-red-700 shadow dark:bg-red-950 dark:text-red-300"></p>
            </div>
        </div>

        {{-- ===== Status bar ===== --}}
        <div class="flex flex-wrap items-center gap-x-6 gap-y-1 border-t border-zinc-200 bg-zinc-50 px-4 py-1.5 text-xs text-zinc-600 dark:border-zinc-700 dark:bg-zinc-950/40 dark:text-zinc-300">
            <span class="w-28 tabular-nums" x-text="cx === null ? '' : '↖ ' + cx + ', ' + cy + ' px'"></span>
            <span class="w-32 tabular-nums" x-text="crop && tool === 'crop' ? '▭ ' + Math.round(crop.w / scale) + ' × ' + Math.round(crop.h / scale) + ' px' : ''"></span>
            <span class="tabular-nums" x-text="'⛶ ' + w + ' × ' + h + ' px'"></span>
            <span class="flex-1"></span>
            <button type="button" class="rounded px-2 py-0.5 hover:bg-zinc-200 dark:hover:bg-zinc-800" x-on:click="fit()">Fit</button>
            <button type="button" class="rounded px-1.5 py-0.5 text-base leading-none hover:bg-zinc-200 dark:hover:bg-zinc-800" x-on:click="zoomBy(-1)">−</button>
            <input type="range" min="10" max="800" step="5" x-model.number="zoom" x-on:input="setZoom(zoom)" class="w-40 accent-sky-600">
            <button type="button" class="rounded px-1.5 py-0.5 text-base leading-none hover:bg-zinc-200 dark:hover:bg-zinc-800" x-on:click="zoomBy(1)">+</button>
            <span class="w-12 text-right tabular-nums" x-text="Math.round(zoom) + '%'"></span>
        </div>

        <script>
            window.imageEditor = function () {
                // Canvases live in this closure, not in Alpine state, so they are never proxied.
                let src = null;      // the picture
                let original = null; // as first loaded, for Reset
                let stroke = null;   // transparent layer for the stroke/shape being drawn
                let sctx = null;
                let raf = 0;
                const MAX = 8000;
                const ZOOMS = [10, 25, 50, 75, 100, 150, 200, 300, 400, 600, 800];
                const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
                const mk = (w, h) => { const c = document.createElement('canvas'); c.width = w; c.height = h; return c; };
                const copy = (c) => { const n = mk(c.width, c.height); n.getContext('2d').drawImage(c, 0, 0); return n; };
                const defaults = () => ({ brightness: 100, contrast: 100, saturate: 100, blur: 0, grayscale: 0, sepia: 0 });
                const rgb = (hex) => { const n = parseInt(hex.slice(1), 16); return [(n >> 16) & 255, (n >> 8) & 255, n & 255]; };
                const toHex = (r, g, b) => '#' + [r, g, b].map(v => v.toString(16).padStart(2, '0')).join('');
                const POLY = {
                    triangle: [[.5, 0], [1, 1], [0, 1]],
                    diamond: [[.5, 0], [1, .5], [.5, 1], [0, .5]],
                    pentagon: [[.5, 0], [1, .38], [.81, 1], [.19, 1], [0, .38]],
                    hexagon: [[.25, 0], [.75, 0], [1, .5], [.75, 1], [.25, 1], [0, .5]],
                    rarrow: [[0, .3], [.55, .3], [.55, 0], [1, .5], [.55, 1], [.55, .7], [0, .7]],
                    star: Array.from({ length: 10 }, (_, i) => { const a = (-90 + 36 * i) * Math.PI / 180, r = i % 2 ? .4 : 1; return [.5 + .5 * r * Math.cos(a), .5 + .5 * r * Math.sin(a)]; }),
                };
                const ico = {
                    pencil: '<path d="M16.9 3.5l3.6 3.6L8 19.6 3.5 20.5l.9-4.5z"/><path d="M14.5 6l3.5 3.5"/>',
                    fill: '<path d="M5 12l7-7 7 7-7 7z"/><path d="M19 15s2 2.2 2 3.5a2 2 0 01-4 0c0-1.3 2-3.5 2-3.5z"/><path d="M5 12h14"/>',
                    text: '<path d="M5 6V4h14v2M12 4v16M9 20h6"/>',
                    eraser: '<path d="M7 20h13M4.5 14.5l9-9a2 2 0 013 0l3 3a2 2 0 010 3L11 20H8l-3.5-3.5a2 2 0 010-2z"/><path d="M9 10l6 6"/>',
                    picker: '<path d="M15 5l4 4M14 6l-9 9v4h4l9-9M16 4a2.1 2.1 0 013 3l-1 1-3-3z"/>',
                    zoom: '<circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L21 21M10.5 7.5v6M7.5 10.5h6"/>',
                };

                return {
                    ready: false, error: '', name: 'edited-image', w: 0, h: 0, nw: 0, nh: 0, lock: true,
                    boxH: 0, vw: 0, vh: 0, scale: 1, zoom: 100, adj: defaults(), history: [], redoStack: [],
                    fmt: 'image/png', quality: 90, saving: false,
                    fx: 0, fy: 0, floatDrag: null, toolPanel: false,
                    menu: null, panel: null, tool: 'brush', brush: 'round', shape: 'rect', shapeStyle: 'outline',
                    size: 6, opacity: 100, color: '#000000', color2: '#ffffff',
                    textValue: 'Text', fontSize: 36, bold: false, cx: null, cy: null,
                    cropping: false, crop: null, ratio: 'Free', drag: null, drawing: null,
                    tol: 18, feather: 1, contiguous: true, transparent: false, aiBusy: false, aiMsg: '',
                    newW: 1152, newH: 648, newTransparent: false,
                    filterSupported: 'filter' in CanvasRenderingContext2D.prototype,
                    palette: ['#000000', '#7f7f7f', '#880015', '#ed1c24', '#ff7f27', '#fff200', '#22b14c', '#00a2e8', '#3f48cc', '#a349a4',
                              '#ffffff', '#c3c3c3', '#b97a57', '#ffaec9', '#ffc90e', '#efe4b0', '#b5e61d', '#99d9ea', '#7092be', '#c8bfe7'],
                    tools: [
                        { key: 'pencil', label: 'Pencil', icon: ico.pencil }, { key: 'fill', label: 'Fill with colour', icon: ico.fill }, { key: 'text', label: 'Text', icon: ico.text },
                        { key: 'eraser', label: 'Eraser (paints the secondary colour)', icon: ico.eraser }, { key: 'picker', label: 'Colour picker (Shift = secondary)', icon: ico.picker }, { key: 'zoom', label: 'Magnifier (Shift = zoom out)', icon: ico.zoom },
                    ],
                    shapes: [
                        { k: 'line', i: '<path d="M4 20L20 4"/>' }, { k: 'arrow', i: '<path d="M4 20L20 4M9 4h11v11"/>' },
                        { k: 'rect', i: '<rect x="4" y="6" width="16" height="12"/>' }, { k: 'round', i: '<rect x="4" y="6" width="16" height="12" rx="4"/>' },
                        { k: 'ellipse', i: '<ellipse cx="12" cy="12" rx="8" ry="6"/>' }, { k: 'triangle', i: '<path d="M12 4L21 20H3z"/>' },
                        { k: 'diamond', i: '<path d="M12 3l8 9-8 9-8-9z"/>' }, { k: 'pentagon', i: '<path d="M12 3l9 7-3.5 10h-11L3 10z"/>' },
                        { k: 'hexagon', i: '<path d="M7 4h10l5 8-5 8H7l-5-8z"/>' }, { k: 'star', i: '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>' },
                        { k: 'rarrow', i: '<path d="M3 9h10V5l8 7-8 7v-4H3z"/>' },
                    ],
                    sliders: [
                        { key: 'brightness', label: 'Brightness', min: 0, max: 200, step: 1, unit: '%' },
                        { key: 'contrast', label: 'Contrast', min: 0, max: 200, step: 1, unit: '%' },
                        { key: 'saturate', label: 'Saturation', min: 0, max: 200, step: 1, unit: '%' },
                        { key: 'blur', label: 'Blur', min: 0, max: 20, step: 0.5, unit: 'px' },
                        { key: 'grayscale', label: 'Grayscale', min: 0, max: 100, step: 1, unit: '%' },
                        { key: 'sepia', label: 'Sepia', min: 0, max: 100, step: 1, unit: '%' },
                    ],
                    get menus() {
                        return [
                            { key: 'file', label: 'File', items: [
                                { label: 'New canvas…', run: () => this.togglePanel('new', true) },
                                { label: 'Open from gallery…', run: () => this.openGallery() },
                                { label: 'Upload image…', run: () => this.$refs.file.click() },
                                { label: 'Export options…', run: () => this.togglePanel('export', true) },
                                { label: 'Save to gallery', run: () => this.saveToGallery() },
                                { label: 'Download', run: () => this.download() },
                            ] },
                            { key: 'edit', label: 'Edit', items: [
                                { label: 'Undo', key: 'Ctrl+Z', run: () => this.undo() },
                                { label: 'Redo', key: 'Ctrl+Y', run: () => this.redo() },
                                { label: 'Reset image', run: () => this.revert() },
                                { label: 'Resize…', run: () => this.togglePanel('resize', true) },
                                { label: 'Adjust colours…', run: () => this.togglePanel('adjust', true) },
                            ] },
                            { key: 'view', label: 'View', items: [
                                { label: 'Zoom in', run: () => this.zoomBy(1) },
                                { label: 'Zoom out', run: () => this.zoomBy(-1) },
                                { label: 'Fit to window', run: () => this.fit() },
                                { label: 'Actual size (100%)', run: () => this.setZoom(100) },
                            ] },
                        ];
                    },

                    boot(initial = null) {
                        // One listener per page, even if the screen is mounted again.
                        if (window.__imageEditorOff) window.__imageEditorOff();
                        const onResize = () => { this.fitBox(); this.queue(); };
                        const onPick = (ev) => this.onPicked(ev);
                        window.addEventListener('resize', onResize);
                        window.addEventListener('mediaPickerSelected', onPick);
                        window.__imageEditorOff = () => {
                            window.removeEventListener('resize', onResize);
                            window.removeEventListener('mediaPickerSelected', onPick);
                        };
                        this.fitBox();
                        this.newCanvas(true);
                        // The new height lands a tick later; fit the canvas to it then.
                        this.$nextTick(() => this.fit());
                        // Arrived from the Media Library's "Edit Image" button.
                        if (initial && initial.url) this.onPicked({ detail: { pickerId: 'image-editor', url: initial.url, title: initial.title } });
                    },
                    // Editor + the admin footer fill exactly one screen, so the page
                    // never scrolls: height = viewport - distance from the top of the
                    // page - footer - a small gap (never shorter than 30rem).
                    fitBox() {
                        const top = this.$el.getBoundingClientRect().top + window.scrollY;
                        const footer = document.querySelector('body footer')?.offsetHeight ?? 0;
                        this.boxH = Math.max(480, Math.floor(window.innerHeight - top - footer - 16));
                    },
                    togglePanel(p, force = false) {
                        this.cancelCrop();
                        if (this.tool === 'crop' || this.tool === 'wand') this.tool = 'brush';
                        this.toolPanel = false;
                        this.panel = (!force && this.panel === p) ? null : p;
                        if (p === 'resize') this.sync();
                        if (p === 'bg' && this.panel === 'bg') this.tool = 'brush';
                    },
                    icons: {
                        crop: '<path d="M6 2v14a2 2 0 002 2h14M2 6h14a2 2 0 012 2v14"/>',
                        resize: '<path d="M4 14v6h6M20 10V4h-6M4 20l7-7M20 4l-7 7"/>',
                        adjust: '<path d="M4 6h8M16 6h4M4 12h2M10 12h10M4 18h10M18 18h2"/><circle cx="14" cy="6" r="2"/><circle cx="8" cy="12" r="2"/><circle cx="16" cy="18" r="2"/>',
                        bg: '<path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8zM19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>',
                        new: '<path d="M12 5v14M5 12h14"/>',
                        export: '<path d="M12 4v11m0 0l-4-4m4 4l4-4M5 20h14"/>',
                        shape: '<rect x="3.5" y="3.5" width="10" height="10" rx="1.5"/><circle cx="15.5" cy="15.5" r="5"/>',
                        brush: '<path d="M9.5 14.5l-1 3.5c-.5 1.5-2 2.5-4 2.5 1-1 1-2.5 1-3.5a3 3 0 013-2.5zM11 13l7.5-8.5a2 2 0 013 3L14 15z"/>',
                        pencil: ico.pencil, fill: ico.fill, text: ico.text, eraser: ico.eraser,
                    },
                    optionsKey() { return this.panel || (this.tool === 'wand' ? 'bg' : this.tool); },
                    optionsIcon() { return this.icons[this.optionsKey()] || this.icons.brush; },
                    optionsHint() {
                        return {
                            resize: 'Change the image resolution', adjust: 'Brightness, contrast, colour', bg: 'Make the background transparent',
                            new: 'Start from a blank canvas', export: 'Name, format and quality',
                            crop: 'Select the area to keep', text: 'Click the image to place it', shape: 'Drag on the image to draw',
                            fill: 'Click an area to fill it', pencil: 'Freehand thin line', brush: 'Freehand painting', eraser: 'Paints the secondary colour',
                        }[this.optionsKey()] || '';
                    },
                    optionsTitle() {
                        const t = { resize: 'Resize image', adjust: 'Adjust colours', bg: 'Remove background', new: 'New canvas', export: 'Save & export' }[this.panel];
                        return t || { crop: 'Crop', text: 'Text', shape: 'Shape', fill: 'Fill', wand: 'Remove background', pencil: 'Pencil', brush: 'Brush', eraser: 'Eraser' }[this.tool] || '';
                    },
                    closeOptions() {
                        if (this.panel) this.panel = null;
                        this.toolPanel = false;
                        if (['crop', 'wand'].includes(this.tool)) { this.cancelCrop(); this.tool = 'brush'; }
                    },
                    startFloatDrag(ev) {
                        this.floatDrag = { sx: ev.clientX - this.fx, sy: ev.clientY - this.fy };
                    },
                    optionsOpen() { return !!this.panel || (this.toolPanel && ['crop', 'text', 'shape', 'fill', 'wand', 'pencil', 'brush', 'eraser'].includes(this.tool)); },
                    setTool(t) {
                        this.cancelCrop();
                        this.toolPanel = ['crop', 'text', 'shape', 'fill', 'wand', 'pencil', 'brush', 'eraser'].includes(t);
                        if (t !== 'wand' && this.panel === 'bg') this.panel = null;
                        if (t === 'crop') { this.panel = null; this.tool = t; this.startCrop(); return; }
                        if (t === 'wand') this.panel = 'bg';
                        else if (['resize', 'adjust', 'new', 'export'].includes(this.panel)) this.panel = null;
                        this.tool = t;
                    },
                    cursor() {
                        return { zoom: 'zoom-in', text: 'text', picker: 'copy', crop: 'crosshair' }[this.tool] || 'crosshair';
                    },
                    swapColors() { [this.color, this.color2] = [this.color2, this.color]; },

                    // ---------- loading ----------
                    newCanvas(initial = false) {
                        const w = initial ? 1152 : clamp(Math.round(this.newW) || 1, 1, MAX);
                        const h = initial ? 648 : clamp(Math.round(this.newH) || 1, 1, MAX);
                        const transparent = !initial && this.newTransparent;
                        const c = mk(w, h);
                        if (!transparent) { const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, w, h); }
                        this.setSource(c, 'new-image');
                        this.panel = null;
                    },
                    setSource(c, name) {
                        src = c;
                        original = copy(c);
                        this.name = name || 'edited-image';
                        this.history = []; this.redoStack = []; this.adj = defaults(); this.transparent = false;
                        this.cancelCrop();
                        this.ready = true;
                        this.sync();
                        this.$nextTick(() => this.fit());
                    },
                    openGallery() {
                        window.dispatchEvent(new CustomEvent('open-media-picker', { detail: {
                            pickerId: 'image-editor', onlyImages: true,
                            mimes: 'jpg,jpeg,png,gif,webp,avif', maxSizeKb: 10240,
                        } }));
                    },
                    onPicked(ev) {
                        const raw = ev.detail;
                        const d = Array.isArray(raw) ? raw[0] : raw;
                        if (!d || d.pickerId !== 'image-editor' || !d.url) return;
                        const base = (d.title || d.url.split('/').pop() || 'image').replace(/\.[a-z0-9]+$/i, '');
                        // Prefer a same-origin path: a canvas fed a cross-origin image can't be exported.
                        let first = d.url;
                        try { const u = new URL(d.url, location.href); if (u.origin !== location.origin) first = u.pathname + u.search; } catch (e) {}
                        this.loadUrl(first, base, d.url);
                    },
                    onFile(ev) {
                        const f = ev.target.files && ev.target.files[0];
                        ev.target.value = '';
                        if (f) this.loadFile(f);
                    },
                    onDrop(ev) {
                        const f = ev.dataTransfer && ev.dataTransfer.files && ev.dataTransfer.files[0];
                        if (f) this.loadFile(f);
                    },
                    loadFile(f) {
                        if (!f.type.startsWith('image/') || f.type === 'image/svg+xml') { this.error = 'Please choose a PNG, JPG, WebP, GIF or AVIF image.'; return; }
                        this.loadUrl(URL.createObjectURL(f), f.name.replace(/\.[a-z0-9]+$/i, ''), null, true);
                    },
                    loadUrl(url, name, fallback = null, revoke = false) {
                        this.error = '';
                        const img = new Image();
                        img.crossOrigin = 'anonymous';
                        img.onload = () => {
                            let w = img.naturalWidth, h = img.naturalHeight;
                            const k = Math.min(1, MAX / Math.max(w, h));
                            w = Math.round(w * k); h = Math.round(h * k);
                            const c = mk(w, h);
                            c.getContext('2d').drawImage(img, 0, 0, w, h);
                            if (revoke) URL.revokeObjectURL(url);
                            this.panel = null;
                            this.setSource(c, name);
                        };
                        img.onerror = () => {
                            if (fallback) return this.loadUrl(fallback, name);
                            this.error = 'Could not load that image.';
                        };
                        img.src = url;
                    },

                    // ---------- drawing the view ----------
                    filterString() {
                        const a = this.adj;
                        return 'brightness(' + a.brightness + '%) contrast(' + a.contrast + '%) saturate(' + a.saturate + '%) blur(' + a.blur + 'px) grayscale(' + a.grayscale + '%) sepia(' + a.sepia + '%)';
                    },
                    isDefaultAdj() { return JSON.stringify(this.adj) === JSON.stringify(defaults()); },
                    // The picture with the colour adjustments burned in.
                    bake(opaque = false) {
                        const c = mk(src.width, src.height), x = c.getContext('2d');
                        if (opaque) { x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); }
                        if (this.filterSupported && !this.isDefaultAdj()) x.filter = this.filterString();
                        x.drawImage(src, 0, 0);
                        return c;
                    },
                    sync() { this.w = src.width; this.h = src.height; this.nw = this.w; this.nh = this.h; },
                    queue() { if (!raf) raf = requestAnimationFrame(() => { raf = 0; this.render(); }); },
                    render() {
                        if (!src || !this.$refs.view) return;
                        let s = clamp(this.zoom / 100, 0.05, 8);
                        s = Math.min(s, 16000 / src.width, 16000 / src.height);
                        this.scale = s;
                        this.vw = Math.max(1, Math.round(src.width * s));
                        this.vh = Math.max(1, Math.round(src.height * s));
                        const v = this.$refs.view;
                        if (v.width !== this.vw) v.width = this.vw;
                        if (v.height !== this.vh) v.height = this.vh;
                        const x = v.getContext('2d');
                        x.clearRect(0, 0, v.width, v.height);
                        x.imageSmoothingEnabled = s < 1;
                        x.imageSmoothingQuality = 'high';
                        x.filter = (this.filterSupported && !this.isDefaultAdj()) ? this.filterString() : 'none';
                        x.drawImage(src, 0, 0, this.vw, this.vh);
                        x.filter = 'none';
                        if (stroke && this.drawing) {
                            x.globalAlpha = this.drawing.alpha;
                            x.drawImage(stroke, 0, 0, this.vw, this.vh);
                            x.globalAlpha = 1;
                        }
                    },

                    // ---------- zoom ----------
                    fit() {
                        const st = this.$refs.stage;
                        const z = Math.floor(100 * Math.min((st.clientWidth - 56) / src.width, (st.clientHeight - 56) / src.height));
                        this.setZoom(clamp(Math.min(100, z), 10, 800));
                    },
                    setZoom(z) {
                        const old = this.scale || 1;
                        this.zoom = clamp(z, 10, 800);
                        const k = (this.zoom / 100) / old;
                        if (this.crop && isFinite(k)) this.crop = { x: this.crop.x * k, y: this.crop.y * k, w: this.crop.w * k, h: this.crop.h * k };
                        this.render();
                    },
                    zoomBy(dir) {
                        const z = this.zoom;
                        const next = dir > 0 ? ZOOMS.find(v => v > z + 0.5) : [...ZOOMS].reverse().find(v => v < z - 0.5);
                        this.setZoom(next || z);
                    },

                    // ---------- history ----------
                    snapshot() { this.history.push({ c: copy(src), adj: { ...this.adj } }); if (this.history.length > 15) this.history.shift(); this.redoStack = []; },
                    commit(next) {
                        this.history.push({ c: src, adj: { ...this.adj } });
                        if (this.history.length > 15) this.history.shift();
                        this.redoStack = [];
                        src = next; this.adj = defaults();
                        this.sync(); this.render();
                    },
                    // Burn pending colour adjustments in before painting on the picture.
                    flatten() { if (!this.isDefaultAdj()) this.commit(this.bake()); },
                    restore(s) { src = s.c; this.adj = s.adj; this.cancelCrop(); this.sync(); this.render(); },
                    undo() {
                        const s = this.history.pop();
                        if (!s) return;
                        this.redoStack.push({ c: src, adj: { ...this.adj } });
                        this.restore(s);
                    },
                    redo() {
                        const s = this.redoStack.pop();
                        if (!s) return;
                        this.history.push({ c: src, adj: { ...this.adj } });
                        this.restore(s);
                    },
                    revert() {
                        if (!original) return;
                        this.commit(copy(original));
                    },
                    resetAdj() { this.adj = defaults(); this.render(); },

                    // ---------- pointer routing ----------
                    srcPoint(ev) {
                        const r = this.$refs.view.getBoundingClientRect();
                        return { x: (ev.clientX - r.left) / this.scale, y: (ev.clientY - r.top) / this.scale };
                    },
                    down(ev) {
                        if (ev.button !== 0 || !src) return;
                        const p = this.srcPoint(ev);
                        this.menu = null;
                        switch (this.tool) {
                            case 'crop': return this.cropDown(ev);
                            case 'wand': return this.pickAt(ev);
                            case 'picker': return this.pickColor(p, ev.shiftKey);
                            case 'zoom': return this.zoomBy(ev.shiftKey ? -1 : 1);
                            case 'fill': return this.fillAt(p);
                            case 'text': return this.stampText(p);
                            case 'shape': return this.startShape(p);
                            default: return this.startStroke(p);
                        }
                    },
                    move(ev) {
                        if (this.floatDrag) { this.fx = ev.clientX - this.floatDrag.sx; this.fy = ev.clientY - this.floatDrag.sy; return; }
                        if (!src || !this.$refs.view) return;
                        const p = this.srcPoint(ev);
                        const inside = p.x >= 0 && p.y >= 0 && p.x < src.width && p.y < src.height;
                        this.cx = inside ? Math.floor(p.x) : null; this.cy = inside ? Math.floor(p.y) : null;
                        if (this.drawing) {
                            if (this.drawing.kind === 'free') this.strokeTo(p);
                            else this.shapeTo(p, ev.shiftKey);
                            this.queue();
                        } else if (this.drag) this.cropMove(ev);
                    },
                    up() {
                        if (this.floatDrag) { this.floatDrag = null; return; }
                        if (this.drawing) this.finishDrawing();
                        else this.cropUp();
                    },

                    // ---------- freehand: pencil / brush / eraser ----------
                    strokeColor() { return this.tool === 'eraser' ? this.color2 : this.color; },
                    strokeWidth() { return this.tool === 'pencil' ? Math.max(1, Math.round(this.size / 3)) : this.size; },
                    startStroke(p) {
                        this.flatten(); this.snapshot();
                        stroke = mk(src.width, src.height); sctx = stroke.getContext('2d');
                        this.drawing = { kind: 'free', last: p, alpha: this.tool === 'eraser' ? 1 : this.opacity / 100 };
                        this.dab(p);
                        this.queue();
                    },
                    dab(p) {
                        const w = this.strokeWidth(), col = this.strokeColor(), x = sctx;
                        x.fillStyle = col;
                        if (this.tool === 'brush' && this.brush === 'spray') { this.spray(p); return; }
                        if (this.tool === 'brush' && this.brush === 'square') x.fillRect(p.x - w / 2, p.y - w / 2, w, w);
                        else { x.beginPath(); x.arc(p.x, p.y, w / 2, 0, Math.PI * 2); x.fill(); }
                    },
                    spray(p) {
                        const x = sctx, n = Math.max(8, this.size * 2), r = this.size * 1.5;
                        x.fillStyle = this.strokeColor();
                        for (let i = 0; i < n; i++) {
                            const a = Math.random() * Math.PI * 2, d = r * Math.sqrt(Math.random());
                            x.fillRect(p.x + Math.cos(a) * d, p.y + Math.sin(a) * d, 1.2, 1.2);
                        }
                    },
                    strokeTo(p) {
                        const a = this.drawing.last, x = sctx;
                        if (this.tool === 'brush' && this.brush === 'spray') {
                            const steps = Math.max(1, Math.round(Math.hypot(p.x - a.x, p.y - a.y) / Math.max(2, this.size / 2)));
                            for (let i = 1; i <= steps; i++) this.spray({ x: a.x + (p.x - a.x) * i / steps, y: a.y + (p.y - a.y) * i / steps });
                        } else if (this.tool === 'brush' && this.brush === 'square') {
                            const w = this.strokeWidth(), steps = Math.max(1, Math.ceil(Math.hypot(p.x - a.x, p.y - a.y)));
                            x.fillStyle = this.strokeColor();
                            for (let i = 1; i <= steps; i++) x.fillRect(a.x + (p.x - a.x) * i / steps - w / 2, a.y + (p.y - a.y) * i / steps - w / 2, w, w);
                        } else {
                            x.strokeStyle = this.strokeColor(); x.lineWidth = this.strokeWidth(); x.lineCap = 'round'; x.lineJoin = 'round';
                            x.beginPath(); x.moveTo(a.x, a.y); x.lineTo(p.x, p.y); x.stroke();
                        }
                        this.drawing.last = p;
                    },
                    finishDrawing() {
                        const d = this.drawing; this.drawing = null;
                        const x = src.getContext('2d');
                        x.globalAlpha = d.alpha; x.drawImage(stroke, 0, 0); x.globalAlpha = 1;
                        stroke = null; sctx = null;
                        this.render();
                    },

                    // ---------- shapes ----------
                    startShape(p) {
                        this.flatten(); this.snapshot();
                        stroke = mk(src.width, src.height); sctx = stroke.getContext('2d');
                        this.drawing = { kind: 'shape', a: p, alpha: this.opacity / 100 };
                    },
                    shapeTo(p, constrain) {
                        const a = this.drawing.a;
                        let bx = p.x, by = p.y;
                        if (constrain) {
                            const dx = p.x - a.x, dy = p.y - a.y, m = Math.max(Math.abs(dx), Math.abs(dy));
                            bx = a.x + Math.sign(dx || 1) * m; by = a.y + Math.sign(dy || 1) * m;
                        }
                        sctx.clearRect(0, 0, stroke.width, stroke.height);
                        this.drawShape(sctx, this.shape, a.x, a.y, bx, by);
                    },
                    drawShape(x, kind, x0, y0, x1, y1) {
                        const style = (kind === 'line' || kind === 'arrow') ? 'outline' : this.shapeStyle;
                        const lx = Math.min(x0, x1), ly = Math.min(y0, y1), w = Math.abs(x1 - x0), h = Math.abs(y1 - y0);
                        x.lineWidth = this.size; x.lineJoin = 'round'; x.lineCap = 'round';
                        x.strokeStyle = this.color;
                        x.fillStyle = style === 'fill' ? this.color : this.color2;
                        x.beginPath();
                        if (kind === 'line' || kind === 'arrow') {
                            x.moveTo(x0, y0); x.lineTo(x1, y1);
                            if (kind === 'arrow') {
                                const ang = Math.atan2(y1 - y0, x1 - x0), head = Math.max(12, this.size * 4);
                                for (const s of [-1, 1]) { x.moveTo(x1, y1); x.lineTo(x1 - head * Math.cos(ang + s * 0.45), y1 - head * Math.sin(ang + s * 0.45)); }
                            }
                        } else if (kind === 'rect') x.rect(lx, ly, w, h);
                        else if (kind === 'round') (x.roundRect ? x.roundRect(lx, ly, w, h, Math.min(w, h) * 0.25) : x.rect(lx, ly, w, h));
                        else if (kind === 'ellipse') x.ellipse(lx + w / 2, ly + h / 2, w / 2, h / 2, 0, 0, Math.PI * 2);
                        else if (POLY[kind]) {
                            POLY[kind].forEach(([px, py], i) => (i ? x.lineTo(lx + px * w, ly + py * h) : x.moveTo(lx + px * w, ly + py * h)));
                            x.closePath();
                        }
                        if (style !== 'outline') x.fill();
                        if (style !== 'fill') x.stroke();
                    },

                    // ---------- fill / picker / text ----------
                    fillAt(p) {
                        this.flatten();
                        const W = src.width, H = src.height, x0 = clamp(Math.floor(p.x), 0, W - 1), y0 = clamp(Math.floor(p.y), 0, H - 1);
                        const ctx = src.getContext('2d', { willReadFrequently: true });
                        this.snapshot();
                        const img = ctx.getImageData(0, 0, W, H), d = img.data;
                        const i0 = (y0 * W + x0) * 4, tr = d[i0], tg = d[i0 + 1], tb = d[i0 + 2], ta = d[i0 + 3];
                        const [cr, cg, cb] = rgb(this.color), ao = this.opacity / 100, max = this.tol / 100 * 510;
                        const seen = new Uint8Array(W * H), stack = [y0 * W + x0];
                        seen[y0 * W + x0] = 1;
                        while (stack.length) {
                            const q = stack.pop(), i = q * 4;
                            const dr = d[i] - tr, dg = d[i + 1] - tg, db = d[i + 2] - tb, da = d[i + 3] - ta;
                            if (Math.sqrt(dr * dr + dg * dg + db * db + da * da) > max) continue;
                            const a0 = d[i + 3] / 255, na = ao + a0 * (1 - ao);
                            d[i] = (cr * ao + d[i] * a0 * (1 - ao)) / na;
                            d[i + 1] = (cg * ao + d[i + 1] * a0 * (1 - ao)) / na;
                            d[i + 2] = (cb * ao + d[i + 2] * a0 * (1 - ao)) / na;
                            d[i + 3] = na * 255;
                            const x = q % W, y = (q - x) / W;
                            if (x > 0 && !seen[q - 1]) { seen[q - 1] = 1; stack.push(q - 1); }
                            if (x < W - 1 && !seen[q + 1]) { seen[q + 1] = 1; stack.push(q + 1); }
                            if (y > 0 && !seen[q - W]) { seen[q - W] = 1; stack.push(q - W); }
                            if (y < H - 1 && !seen[q + W]) { seen[q + W] = 1; stack.push(q + W); }
                        }
                        ctx.putImageData(img, 0, 0);
                        this.render();
                    },
                    pickColor(p, secondary) {
                        const x = clamp(Math.floor(p.x), 0, src.width - 1), y = clamp(Math.floor(p.y), 0, src.height - 1);
                        const d = src.getContext('2d', { willReadFrequently: true }).getImageData(x, y, 1, 1).data;
                        if (d[3] === 0) return;
                        const hex = toHex(d[0], d[1], d[2]);
                        if (secondary) this.color2 = hex; else this.color = hex;
                    },
                    stampText(p) {
                        const text = (this.textValue || '').trim();
                        if (!text) return;
                        this.flatten(); this.snapshot();
                        const x = src.getContext('2d');
                        x.save();
                        x.globalAlpha = this.opacity / 100;
                        x.fillStyle = this.color; x.textBaseline = 'top';
                        x.font = (this.bold ? 'bold ' : '') + this.fontSize + 'px system-ui, sans-serif';
                        this.textValue.split('\n').forEach((line, i) => x.fillText(line, p.x, p.y + i * this.fontSize * 1.2));
                        x.restore();
                        this.render();
                    },

                    // ---------- transforms ----------
                    rotate(deg) {
                        this.cancelCrop();
                        const b = this.bake(), swap = deg % 180 !== 0;
                        const c = mk(swap ? b.height : b.width, swap ? b.width : b.height), x = c.getContext('2d');
                        x.translate(c.width / 2, c.height / 2);
                        x.rotate(deg * Math.PI / 180);
                        x.drawImage(b, -b.width / 2, -b.height / 2);
                        this.commit(c);
                        this.$nextTick(() => this.fit());
                    },
                    flip(horizontal) {
                        this.cancelCrop();
                        const b = this.bake(), c = mk(b.width, b.height), x = c.getContext('2d');
                        if (horizontal) { x.translate(c.width, 0); x.scale(-1, 1); } else { x.translate(0, c.height); x.scale(1, -1); }
                        x.drawImage(b, 0, 0);
                        this.commit(c);
                    },
                    onW() { if (this.lock && this.nw > 0) this.nh = Math.max(1, Math.round(this.nw * this.h / this.w)); },
                    onH() { if (this.lock && this.nh > 0) this.nw = Math.max(1, Math.round(this.nh * this.w / this.h)); },
                    scalePct(p) { this.nw = Math.max(1, Math.round(this.w * p / 100)); this.nh = Math.max(1, Math.round(this.h * p / 100)); },
                    setWidth(px) { this.nw = px; this.nh = Math.max(1, Math.round(px * this.h / this.w)); },
                    applyResize() {
                        const w = clamp(Math.round(this.nw) || 0, 1, MAX), h = clamp(Math.round(this.nh) || 0, 1, MAX);
                        if (!w || !h || (w === this.w && h === this.h)) return;
                        this.cancelCrop();
                        const b = this.bake(), c = mk(w, h), x = c.getContext('2d');
                        x.imageSmoothingQuality = 'high';
                        x.drawImage(b, 0, 0, w, h);
                        this.commit(c);
                        this.$nextTick(() => this.fit());
                    },

                    // ---------- crop ----------
                    startCrop() {
                        const m = 0.1;
                        this.crop = { x: this.vw * m, y: this.vh * m, w: this.vw * (1 - 2 * m), h: this.vh * (1 - 2 * m) };
                        this.fitRatio();
                    },
                    cancelCrop() { this.crop = null; this.drag = null; if (this.tool === 'crop') { this.tool = 'brush'; this.toolPanel = false; } },
                    ratioValue() {
                        if (this.ratio === 'Free') return null;
                        const [a, b] = this.ratio.split(':').map(Number);
                        return a / b;
                    },
                    setRatio(r) { this.ratio = r; this.fitRatio(); },
                    fitRatio() {
                        const r = this.ratioValue();
                        if (!r || !this.crop) return;
                        const c = this.crop;
                        let w = c.w, h = w / r;
                        if (h > this.vh) { h = this.vh; w = h * r; }
                        c.w = w; c.h = h;
                        c.x = clamp(c.x, 0, this.vw - w); c.y = clamp(c.y, 0, this.vh - h);
                    },
                    point(ev) {
                        const r = this.$refs.view.getBoundingClientRect();
                        return { x: clamp(ev.clientX - r.left, 0, this.vw), y: clamp(ev.clientY - r.top, 0, this.vh) };
                    },
                    cropDown(ev) {
                        const p = this.point(ev), c = this.crop, handle = ev.target.dataset ? ev.target.dataset.handle : null;
                        if (handle && c) {
                            // Anchor = the corner opposite the one being dragged.
                            this.drag = { type: 'new', ax: handle.includes('w') ? c.x + c.w : c.x, ay: handle.includes('n') ? c.y + c.h : c.y };
                        } else if (c && p.x >= c.x && p.x <= c.x + c.w && p.y >= c.y && p.y <= c.y + c.h) {
                            this.drag = { type: 'move', dx: p.x - c.x, dy: p.y - c.y };
                        } else {
                            this.drag = { type: 'new', ax: p.x, ay: p.y };
                            this.crop = { x: p.x, y: p.y, w: 0, h: 0 };
                        }
                        ev.preventDefault();
                    },
                    cropMove(ev) {
                        if (!this.drag || this.tool !== 'crop') return;
                        const p = this.point(ev), d = this.drag;
                        if (d.type === 'move') {
                            const c = this.crop;
                            c.x = clamp(p.x - d.dx, 0, this.vw - c.w);
                            c.y = clamp(p.y - d.dy, 0, this.vh - c.h);
                            return;
                        }
                        let w = Math.abs(p.x - d.ax), h = Math.abs(p.y - d.ay);
                        const r = this.ratioValue(), sx = p.x < d.ax ? -1 : 1, sy = p.y < d.ay ? -1 : 1;
                        if (r) {
                            if (w / r > h) h = w / r; else w = h * r;
                            // Keep the box inside the image.
                            const maxW = sx < 0 ? d.ax : this.vw - d.ax, maxH = sy < 0 ? d.ay : this.vh - d.ay;
                            const k = Math.min(1, maxW / w || 1, maxH / h || 1);
                            w *= k; h *= k;
                        }
                        this.crop = { x: sx < 0 ? d.ax - w : d.ax, y: sy < 0 ? d.ay - h : d.ay, w, h };
                    },
                    cropUp() {
                        if (!this.drag) return;
                        this.drag = null;
                        if (this.crop && (this.crop.w < 8 || this.crop.h < 8)) this.crop = null;
                    },
                    applyCrop() {
                        if (!this.crop) return;
                        const k = 1 / this.scale, c = this.crop;
                        const sx = Math.round(c.x * k), sy = Math.round(c.y * k);
                        const sw = Math.max(1, Math.min(src.width - sx, Math.round(c.w * k)));
                        const sh = Math.max(1, Math.min(src.height - sy, Math.round(c.h * k)));
                        const b = this.bake(), out = mk(sw, sh);
                        out.getContext('2d').drawImage(b, sx, sy, sw, sh, 0, 0, sw, sh);
                        this.crop = null; this.drag = null; this.tool = 'brush'; this.toolPanel = false;
                        this.commit(out);
                        this.$nextTick(() => this.fit());
                    },

                    // ---------- background removal ----------
                    markTransparent() {
                        // Switch to a format that can keep it.
                        this.transparent = true;
                        if (this.fmt === 'image/jpeg') this.fmt = 'image/png';
                    },
                    pickAt(ev) {
                        const r = this.$refs.view.getBoundingClientRect();
                        const px = clamp(Math.floor((ev.clientX - r.left) / this.scale), 0, src.width - 1);
                        const py = clamp(Math.floor((ev.clientY - r.top) / this.scale), 0, src.height - 1);
                        const b = this.bake(), W = b.width, H = b.height;
                        const ctx = b.getContext('2d', { willReadFrequently: true });
                        const img = ctx.getImageData(0, 0, W, H), d = img.data;
                        const i0 = (py * W + px) * 4;
                        const tr = d[i0], tg = d[i0 + 1], tb = d[i0 + 2];
                        if (d[i0 + 3] === 0) return; // already transparent
                        const max = this.tol / 100 * 441.67, soft = max * 0.75;
                        // Colour distance → new alpha: fully removed up to 75% of tolerance, ramping back to opaque at the limit.
                        const alphaFor = (i) => {
                            const dr = d[i] - tr, dg = d[i + 1] - tg, db = d[i + 2] - tb;
                            const dist = Math.sqrt(dr * dr + dg * dg + db * db);
                            if (dist <= soft) return 0;
                            if (dist >= max) return -1; // outside tolerance
                            return Math.round(((dist - soft) / (max - soft)) * 255);
                        };
                        if (this.contiguous) {
                            const seen = new Uint8Array(W * H), stack = [py * W + px];
                            seen[py * W + px] = 1;
                            while (stack.length) {
                                const p = stack.pop(), i = p * 4, a = alphaFor(i);
                                if (a < 0) continue;
                                d[i + 3] = Math.min(d[i + 3], a);
                                const x = p % W, y = (p - x) / W;
                                if (x > 0 && !seen[p - 1]) { seen[p - 1] = 1; stack.push(p - 1); }
                                if (x < W - 1 && !seen[p + 1]) { seen[p + 1] = 1; stack.push(p + 1); }
                                if (y > 0 && !seen[p - W]) { seen[p - W] = 1; stack.push(p - W); }
                                if (y < H - 1 && !seen[p + W]) { seen[p + W] = 1; stack.push(p + W); }
                            }
                        } else {
                            for (let i = 0; i < d.length; i += 4) {
                                const a = alphaFor(i);
                                if (a >= 0) d[i + 3] = Math.min(d[i + 3], a);
                            }
                        }
                        for (let n = 0; n < this.feather; n++) this.softenEdges(d, W, H);
                        ctx.putImageData(img, 0, 0);
                        this.markTransparent();
                        this.commit(b);
                    },
                    // Halve the alpha of opaque pixels that touch a transparent one — a cheap anti-aliased edge.
                    softenEdges(d, W, H) {
                        const next = new Uint8ClampedArray(W * H);
                        for (let y = 0; y < H; y++) {
                            for (let x = 0; x < W; x++) {
                                const p = y * W + x, a = d[p * 4 + 3];
                                next[p] = a;
                                if (a === 0) continue;
                                if ((x > 0 && d[(p - 1) * 4 + 3] === 0) || (x < W - 1 && d[(p + 1) * 4 + 3] === 0)
                                    || (y > 0 && d[(p - W) * 4 + 3] === 0) || (y < H - 1 && d[(p + W) * 4 + 3] === 0)) {
                                    next[p] = a >> 1;
                                }
                            }
                        }
                        for (let p = 0; p < W * H; p++) d[p * 4 + 3] = next[p];
                    },
                    async removeAI() {
                        this.error = ''; this.aiBusy = true;
                        this.aiMsg = 'Loading the AI model…';
                        try {
                            const mod = await import('https://cdn.jsdelivr.net/npm/@imgly/background-removal@1.5.5/+esm');
                            const b = this.bake();
                            const input = await new Promise(r => b.toBlob(r, 'image/png'));
                            const out = await mod.removeBackground(input, {
                                output: { format: 'image/png' },
                                progress: (key, cur, total) => {
                                    this.aiMsg = key.startsWith('fetch') ? 'Downloading model… ' + Math.round(cur / total * 100) + '%' : 'Removing background…';
                                },
                            });
                            const bmp = await createImageBitmap(out);
                            const c = mk(bmp.width, bmp.height);
                            c.getContext('2d').drawImage(bmp, 0, 0);
                            this.markTransparent();
                            this.commit(c);
                            this.aiMsg = 'Done.';
                        } catch (e) {
                            console.error(e);
                            this.aiMsg = '';
                            this.error = 'AI removal could not run (the model failed to load, or this browser is unsupported). Use “Click colour to remove” instead.';
                        }
                        this.aiBusy = false;
                    },

                    // ---------- export ----------
                    ext() { return { 'image/png': 'png', 'image/jpeg': 'jpg', 'image/webp': 'webp' }[this.fmt]; },
                    fileName() {
                        const base = (this.name || 'edited-image').replace(/[^\p{L}\p{N} _.\-]+/gu, '').trim() || 'edited-image';
                        return base + '.' + this.ext();
                    },
                    blob() {
                        return new Promise((resolve, reject) => {
                            try {
                                const c = this.bake(this.fmt === 'image/jpeg');
                                c.toBlob(b => b ? resolve(b) : reject(new Error('Could not export this image.')), this.fmt, this.quality / 100);
                            } catch (e) {
                                reject(new Error('This image comes from another domain and cannot be exported. Download it and upload it here instead.'));
                            }
                        });
                    },
                    async download() {
                        this.error = '';
                        try {
                            const b = await this.blob(), a = document.createElement('a');
                            a.href = URL.createObjectURL(b); a.download = this.fileName();
                            document.body.appendChild(a); a.click(); a.remove();
                            setTimeout(() => URL.revokeObjectURL(a.href), 2000);
                        } catch (e) { this.error = e.message; }
                    },
                    async saveToGallery() {
                        this.error = ''; this.saving = true;
                        try {
                            const b = await this.blob();
                            const file = new File([b], this.fileName(), { type: this.fmt });
                            await new Promise((resolve, reject) => this.$wire.upload('upload', file, resolve, () => reject(new Error('Upload failed. The image may be too large (max 12 MB).'))));
                            await this.$wire.saveToLibrary(this.name);
                        } catch (e) { this.error = e.message || 'Could not save the image.'; }
                        this.saving = false;
                    },
                };
            };
        </script>
    </div>

    <livewire:admin.media-library.picker-modal key="image-editor-picker-modal" />
</div>
