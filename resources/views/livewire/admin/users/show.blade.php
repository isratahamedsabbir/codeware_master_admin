<div>

    {{-- Profile --}}
    <div class="admin-card shadow-sm! p-5 mb-4 flex flex-wrap items-center gap-4">
        @if ($user->photo_url)
            <img src="{{ $user->photo_url }}" alt="{{ $user->name }}" class="size-14 rounded-xl object-cover shrink-0">
        @else
            <div class="size-14 rounded-xl bg-gradient-to-br from-secondary to-primary flex items-center justify-center text-white text-lg font-bold shrink-0">
                {{ $user->initials() }}
            </div>
        @endif

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-lg font-extrabold text-zinc-900">{{ $user->name }}</h1>
                @foreach ($user->roles as $role)
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-indigo-50 text-indigo-700 border border-indigo-100">{{ $role->name }}</span>
                @endforeach
                @if ($user->is_blocked)
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-red-50 text-red-600 border border-red-200">Blocked</span>
                @endif
            </div>
            <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-zinc-500">
                <span>{{ $user->email }}</span>
                <span class="font-mono text-indigo-600">{{ $user->code }}</span>
                <span>Joined {{ $user->created_at?->toDisplay('d M Y') }}</span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <flux:button size="sm" variant="ghost" icon="arrow-left" href="{{ route('admin.users') }}" wire:navigate>Back</flux:button>
            @can('access-admin-system')
                <flux:button size="sm" variant="outline" icon="pencil-square" wire:navigate
                    href="{{ $user->id === 1 ? route('admin.profile') : route('admin.users.edit', $user->id) }}">Edit</flux:button>
            @endcan
        </div>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        @foreach ([
            'Orders' => number_format($orderCount),
            'Total purchase' => number_format($purchaseTotal, 2),
            'Last order' => $lastOrder?->created_at->toDisplay('d M Y') ?? '—',
            'Balance / Points' => number_format((float) $user->balance, 2).' / '.number_format((int) $user->points),
        ] as $label => $value)
            <div class="admin-card shadow-sm! p-4">
                <p class="text-xs font-semibold text-zinc-500">{{ $label }}</p>
                <p class="mt-1 text-lg font-extrabold text-zinc-900 tabular-nums">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="bg-white rounded-[5px] shadow-sm overflow-hidden">

        {{-- Tabs --}}
        <div role="tablist" class="flex flex-wrap gap-1 border-b border-zinc-100 px-3 pt-2">
            @foreach ($tabs as $key => $item)
                <button type="button" role="tab" wire:key="tab-{{ $key }}" wire:click="selectTab('{{ $key }}')"
                    aria-selected="{{ $active === $key ? 'true' : 'false' }}"
                    @class([
                        '-mb-px inline-flex items-center gap-1.5 border-b-2 px-3 py-2 text-sm font-medium cursor-pointer',
                        'border-primary text-primary' => $active === $key,
                        'border-transparent text-zinc-500 hover:text-zinc-800' => $active !== $key,
                    ])>
                    {{ $item['label'] }}
                    <span class="rounded-full bg-zinc-100 px-1.5 text-[10px] font-semibold text-zinc-600 tabular-nums">{{ $item['count'] }}</span>
                </button>
            @endforeach
        </div>

        <div class="p-4 space-y-3">
            @if ($byEmail)
                <p class="text-xs text-zinc-400">Matched by the email address {{ $user->email }}.</p>
            @endif

            @if ($active === 'orders')
                @forelse ($records as $order)
                    <div wire:key="order-{{ $order->id }}" class="border border-zinc-200 rounded-lg overflow-hidden">
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-zinc-50 px-3 py-2">
                            <div>
                                @if ($ordersEnabled)
                                    <a href="{{ route('admin.orders.show', $order->id) }}" wire:navigate
                                        class="font-mono text-xs font-semibold text-indigo-600 hover:underline">{{ $order->order_number }}</a>
                                @else
                                    <span class="font-mono text-xs font-semibold text-zinc-700">{{ $order->order_number }}</span>
                                @endif
                                <div class="text-[11px] text-zinc-500">{{ $order->created_at->toDisplay('d M Y, h:i A') }}</div>
                            </div>
                            <div class="flex items-center gap-2 text-[11px] font-medium">
                                <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-100">{{ ucfirst($order->status) }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-600 border border-zinc-200">Payment: {{ ucfirst($order->payment_status) }}</span>
                            </div>
                        </div>

                        <div class="divide-y divide-zinc-100">
                            @foreach ($order->items as $line)
                                <div class="flex items-start justify-between gap-3 px-3 py-2 text-xs">
                                    <div class="min-w-0">
                                        <div class="text-zinc-900">{{ $line->item_name }}</div>
                                        @if ($line->sku)
                                            <div class="text-[11px] text-zinc-400">{{ $line->sku }}</div>
                                        @endif
                                    </div>
                                    <div class="whitespace-nowrap text-zinc-600 tabular-nums">
                                        {{ $line->quantity }} × {{ number_format((float) $line->unit_price, 2) }} = {{ number_format((float) $line->line_total, 2) }}
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex justify-end border-t border-zinc-100 px-3 py-2 text-sm font-semibold text-zinc-900 tabular-nums">
                            Total: {{ number_format((float) $order->total, 2) }} {{ $order->currency }}
                        </div>
                    </div>
                @empty
                    <p class="py-10 text-center text-sm text-zinc-500">This user has not placed any order yet.</p>
                @endforelse
            @else
                <div class="divide-y divide-zinc-100 border border-zinc-100 rounded-lg">
                    @foreach ($rows as $row)
                        <div wire:key="{{ $active }}-{{ $records[$loop->index]->id }}" class="flex flex-wrap items-center justify-between gap-3 px-3 py-2.5">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-zinc-900 break-words">{{ $row['title'] }}</p>
                                <p class="text-xs text-zinc-500 break-words">{{ $row['detail'] }}</p>
                            </div>
                            <div class="flex items-center gap-3 text-xs">
                                @if ($row['amount'])
                                    <span class="font-semibold text-zinc-800 tabular-nums">{{ $row['amount'] }}</span>
                                @endif
                                @if ($row['status'])
                                    <span class="px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-600 border border-zinc-200 font-medium">{{ ucfirst($row['status']) }}</span>
                                @endif
                                <span class="text-zinc-400 whitespace-nowrap">{{ $records[$loop->index]->created_at?->toDisplay('d M Y') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{ $records->links() }}
        </div>
    </div>
</div>
