<div @if ($busy) wire:poll.2s="poll" @endif>
    @if ($transfers->isNotEmpty())
        <div x-data="{ open: true }"
            class="fixed bottom-24 right-4 z-40 w-80 rounded-xl border border-zinc-200 bg-white shadow-lg text-sm">
            <button type="button" x-on:click="open = ! open" class="flex w-full items-center justify-between px-3 py-2">
                <span class="flex items-center gap-2 font-semibold text-zinc-700">
                    @if ($busy)
                        <flux:icon.loading class="size-4" />
                    @else
                        <flux:icon.arrows-up-down class="size-4" />
                    @endif
                    Imports &amp; exports
                </span>
                <span class="text-zinc-400" x-text="open ? '−' : '+'"></span>
            </button>

            <ul x-show="open" class="max-h-72 overflow-y-auto divide-y divide-zinc-100 border-t border-zinc-100">
                @foreach ($transfers as $transfer)
                    <li wire:key="transfer-{{ $transfer->id }}" class="px-3 py-2 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium text-zinc-700 truncate">{{ $transfer->label }} {{ $transfer->direction }}</span>

                            @if ($transfer->isActive())
                                <button type="button" wire:click="cancel({{ $transfer->id }})" class="text-xs text-rose-600 hover:underline">Cancel</button>
                            @else
                                <button type="button" wire:click="dismiss({{ $transfer->id }})" aria-label="Dismiss" class="text-zinc-400 hover:text-zinc-700">&times;</button>
                            @endif
                        </div>

                        @if ($transfer->isActive())
                            <div class="h-1.5 rounded-full bg-zinc-100 overflow-hidden">
                                <div class="h-full bg-indigo-500 transition-all" style="width: {{ $transfer->percent() ?? 0 }}%"></div>
                            </div>
                            <p class="text-xs text-zinc-500">
                                @if ($transfer->status === 'queued')
                                    Waiting in the queue&hellip;
                                    @if ($transfer->created_at->lt(now()->subMinute()))
                                        <span class="text-amber-700">Is the queue worker running?</span>
                                    @endif
                                @else
                                    {{ $transfer->processed_rows }} / {{ $transfer->total_rows }} rows
                                @endif
                            </p>
                        @else
                            <p class="text-xs {{ $transfer->status === 'failed' ? 'text-rose-600' : 'text-zinc-500' }}">
                                {{ match ($transfer->status) {
                                    'failed' => 'Failed: '.$transfer->message,
                                    'cancelled' => 'Cancelled',
                                    default => $transfer->processed_rows.' row(s) done',
                                } }}
                            </p>

                            @if ($transfer->file_path && $transfer->status === 'done')
                                <a href="{{ $transfer->downloadUrl() }}" class="text-xs font-medium text-indigo-600 hover:underline">
                                    {{ $transfer->direction === 'export' ? 'Download' : 'Download failed rows' }}
                                </a>
                            @endif
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
