<div class="space-y-4">

    @php
        $fmtSize = fn (int $b) => $b >= 1048576 ? number_format($b / 1048576, 1).' MB' : number_format(max($b, 1) / 1024, 1).' KB';
        $latest = collect($files)->max('modified');
        $stats = [
            ['Log files', count($files), 'document-text', 'bg-indigo-50 text-indigo-600'],
            ['Total size', $fmtSize((int) collect($files)->sum('size')), 'circle-stack', 'bg-emerald-50 text-emerald-600'],
            ['Last activity', $latest ? \Carbon\Carbon::createFromTimestamp($latest, display_timezone())->diffForHumans() : '—', 'clock', 'bg-amber-50 text-amber-600'],
        ];
    @endphp

    {{-- Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @foreach ($stats as [$label, $value, $icon, $tone])
            <div class="flex items-center gap-4 bg-white rounded-[5px] shadow-sm px-5 py-4">
                <div class="size-11 shrink-0 rounded-xl flex items-center justify-center {{ $tone }}">
                    <flux:icon :name="$icon" class="size-5" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs uppercase tracking-wide text-zinc-500">{{ $label }}</p>
                    <p class="text-lg font-semibold text-zinc-800 truncate">{{ $value }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Files --}}
    <div class="bg-white rounded-[5px] shadow-sm overflow-hidden">
        <div class="flex items-center justify-between gap-3 flex-wrap px-5 py-4 border-b border-zinc-200">
            <div class="flex items-center gap-3">
                <div class="size-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <flux:icon.bug-ant class="size-5" />
                </div>
                <h2 class="font-semibold text-zinc-800">Log files</h2>
            </div>

            {{-- Date filter — narrows the file list, and the entries inside a file once opened. --}}
            <div class="flex items-center gap-2 flex-wrap">
                <label class="flex items-center gap-2 text-sm text-zinc-600">
                    From
                    <input type="date" wire:model.live="dateFrom"
                        class="px-3 py-1.5 text-sm border border-zinc-200 rounded-lg outline-none focus:border-indigo-400 bg-white" />
                </label>
                <label class="flex items-center gap-2 text-sm text-zinc-600">
                    To
                    <input type="date" wire:model.live="dateTo"
                        class="px-3 py-1.5 text-sm border border-zinc-200 rounded-lg outline-none focus:border-indigo-400 bg-white" />
                </label>
                @if ($filtered)
                    <button type="button" wire:click="clearDates"
                        class="px-3 h-8 text-sm font-medium rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer">Clear</button>
                @endif
            </div>
        </div>

        <div class="divide-y divide-zinc-100">
            @forelse ($files as $f)
                @php
                    $kind = match (true) {
                        str_starts_with($f['name'], 'orders') => ['Orders', 'bg-emerald-50 text-emerald-700', 'bg-emerald-50 text-emerald-600'],
                        str_starts_with($f['name'], 'laravel') => ['Application', 'bg-indigo-50 text-indigo-700', 'bg-indigo-50 text-indigo-600'],
                        str_contains($f['name'], 'queue') || str_starts_with($f['name'], 'pm2') => ['Queue', 'bg-amber-50 text-amber-700', 'bg-amber-50 text-amber-600'],
                        default => ['Other', 'bg-zinc-100 text-zinc-600', 'bg-zinc-100 text-zinc-500'],
                    };
                    $when = \Carbon\Carbon::createFromTimestamp($f['modified'], display_timezone());
                @endphp
                <div wire:key="logfile-{{ $f['name'] }}" class="flex items-center gap-4 px-5 py-4 hover:bg-zinc-50/70 transition-colors">
                    <div class="size-10 shrink-0 rounded-lg flex items-center justify-center {{ $kind[2] }}">
                        <flux:icon.document-text class="size-5" />
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <p class="font-medium text-zinc-800 truncate">{{ $f['name'] }}</p>
                            <span class="shrink-0 inline-flex px-2 py-0.5 rounded-full text-xs font-medium {{ $kind[1] }}">{{ $kind[0] }}</span>
                        </div>
                        <p class="text-xs text-zinc-500 mt-0.5">Updated {{ $when->diffForHumans() }} · {{ $when->format('d M Y, H:i') }}</p>
                    </div>

                    <span class="hidden sm:inline-flex shrink-0 px-2.5 py-1 rounded-full bg-zinc-100 text-xs font-medium text-zinc-600">{{ $fmtSize($f['size']) }}</span>

                    <div class="shrink-0">
                        <x-admin-row-actions :actions="[
                            ['wireClick' => 'view('.\Illuminate\Support\Js::from($f['name']).')', 'icon' => 'eye', 'label' => 'View', 'color' => 'primary'],
                            ['wireClick' => 'download('.\Illuminate\Support\Js::from($f['name']).')', 'icon' => 'arrow-down-tray', 'label' => 'Download', 'color' => 'cyan-500'],
                            ['wireClick' => 'confirmDelete('.\Illuminate\Support\Js::from($f['name']).')', 'icon' => 'trash', 'label' => 'Delete', 'color' => 'rose-500'],
                        ]" />
                    </div>
                </div>
            @empty
                <div class="px-6 py-16 text-center">
                    <div class="mx-auto size-12 rounded-full bg-zinc-100 text-zinc-400 flex items-center justify-center mb-3">
                        <flux:icon.document-text class="size-6" />
                    </div>
                    <p class="text-sm text-zinc-600">{{ $filtered ? 'No log files for these dates.' : 'No log files yet.' }}</p>
                </div>
            @endforelse
        </div>
    </div>


    {{-- View — the entries of one file, newest first. Blocks, not a table. --}}
    <flux:modal name="log-view" class="md:w-[56rem] max-w-full"
        x-on:open-modal.window="if ($event.detail.name === 'log-view') $flux.modal('log-view').show()"
        x-on:close-modal.window="if ($event.detail.name === 'log-view') $flux.modal('log-view').close()">
        @if ($viewing)
            <div class="space-y-4">
                <div>
                    <flux:heading>{{ $file }}</flux:heading>
                    <flux:text class="text-sm text-zinc-500">
                        {{ $total }} {{ \Illuminate\Support\Str::plural('entry', $total) }}, newest first
                    </flux:text>
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <select wire:model.live="level"
                        class="px-3 py-2 text-sm border border-zinc-200 rounded-lg outline-none focus:border-indigo-400 bg-white">
                        <option value="">All levels</option>
                        @foreach ($levels as $l)
                            <option value="{{ $l }}">{{ ucfirst($l) }}</option>
                        @endforeach
                    </select>
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search order no., email, TrxID, error…"
                        class="px-3 py-2 text-sm border border-zinc-200 rounded-lg outline-none focus:border-indigo-400 flex-1 min-w-[12rem]" />
                    <button wire:click="$refresh" type="button"
                        class="px-3 h-9 text-sm font-medium rounded-lg text-zinc-600 hover:bg-zinc-100 cursor-pointer">Refresh</button>
                </div>

                @if ($truncated)
                    <p class="text-xs text-amber-700 bg-amber-50 rounded-lg px-3 py-2">
                        This file is large — showing only the newest 5 MB. Download it to read everything.
                    </p>
                @endif

                <div class="space-y-2 max-h-[60vh] overflow-y-auto pe-1">
                    @forelse ($entries as $i => $e)
                        @php
                            // "order.placed {"order_number":…}" — a structured line (the orders log): bold event + key: value pairs.
                            $ctx = preg_match('/^([\w.\-]+) (\{.*\})$/s', $e['message'], $mm) ? json_decode($mm[2], true) : null;
                            $tone = match (true) {
                                in_array($e['level'], ['emergency', 'alert', 'critical', 'error']) => 'bg-rose-50 text-rose-700',
                                $e['level'] === 'warning' => 'bg-amber-50 text-amber-700',
                                in_array($e['level'], ['notice', 'info']) => 'bg-blue-50 text-blue-700',
                                default => 'bg-zinc-100 text-zinc-600',
                            };
                        @endphp
                        <details wire:key="entry-{{ $file }}-{{ $i }}" class="group rounded-lg border border-zinc-200 bg-white">
                            <summary class="flex items-start gap-3 px-3 py-2.5 cursor-pointer list-none">
                                <span class="inline-flex shrink-0 px-2.5 py-1 rounded-full text-xs font-medium {{ $tone }}">{{ ucfirst($e['level']) }}</span>
                                <span class="min-w-0 flex-1 text-sm text-zinc-800 [overflow-wrap:anywhere]">
                                    @if (is_array($ctx))
                                        <span class="font-semibold">{{ $mm[1] }}</span>
                                        <span class="block mt-0.5 text-xs text-zinc-600">
                                            @foreach ($ctx as $k => $v)
                                                @continue(in_array($k, ['path', 'ip', 'auth_user'], true))
                                                <span class="mr-3 inline-block"><span class="text-zinc-400">{{ $k }}:</span> {{ is_scalar($v) ? \Illuminate\Support\Str::limit((string) $v, 160) : json_encode($v) }}</span>
                                            @endforeach
                                        </span>
                                    @else
                                        {{ \Illuminate\Support\Str::limit($e['message'], 220) }}
                                    @endif
                                </span>
                                <span class="shrink-0 text-xs text-zinc-400 whitespace-nowrap">{{ $e['time'] }}</span>
                            </summary>
                            <pre class="mx-3 mb-3 p-3 bg-zinc-900 text-zinc-100 text-xs rounded-lg overflow-x-auto max-h-80 whitespace-pre-wrap [overflow-wrap:anywhere]">{{ $e['message'] }}{{ $e['detail'] !== '' ? "\n".$e['detail'] : '' }}</pre>
                        </details>
                    @empty
                        <p class="py-10 text-center text-sm text-zinc-600">No log entries found.</p>
                    @endforelse

                    @if ($total > count($entries))
                        <div class="pt-1 text-center">
                            <button wire:click="showMore" type="button"
                                class="px-4 h-9 text-sm font-medium rounded-lg text-indigo-600 hover:bg-indigo-50 cursor-pointer">
                                Show more ({{ $total - count($entries) }} left)
                            </button>
                        </div>
                    @endif
                </div>

                <div class="flex justify-end gap-2">
                    <flux:button size="sm" variant="ghost" wire:click="download">Download</flux:button>
                    <flux:modal.close>
                        <flux:button size="sm" variant="ghost">Close</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- Delete confirmation --}}
    <flux:modal name="log-delete" class="md:w-96"
        x-on:open-modal.window="if ($event.detail.name === 'log-delete') $flux.modal('log-delete').show()"
        x-on:close-modal.window="if ($event.detail.name === 'log-delete') $flux.modal('log-delete').close()">
        <div class="space-y-4">
            <flux:heading>Delete log file?</flux:heading>
            <flux:text class="text-sm text-zinc-500">
                <span class="font-mono">{{ $file }}</span> will be deleted permanently. This cannot be undone.
            </flux:text>
            <div class="flex gap-2 pt-1">
                <flux:button size="sm" variant="danger" wire:click="delete" wire:loading.attr="disabled">Delete</flux:button>
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">Cancel</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>
</div>
