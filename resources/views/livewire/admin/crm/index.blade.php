@php
    $labels = ['customer' => 'Customers', 'product' => 'Products', 'order' => 'Orders'];
    $select = 'rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-700 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200';
    $th = 'px-4 py-2.5 text-left text-xs font-semibold text-zinc-600 dark:text-zinc-300';
@endphp

<div class="max-w-[1600px] space-y-6">
    <form wire:submit="save" class="grid gap-6 lg:grid-cols-2">
        <x-admin-section-card icon="arrows-right-left" title="Connection"
            description="Messages are sent to your CRM's webhook address, or to Zapier, Make or n8n if your CRM needs a middleman.">
            <x-slot:actions>
                <flux:switch wire:model="enabled" aria-label="Connection on" />
            </x-slot:actions>

            <flux:field>
                <flux:label>Webhook URL</flux:label>
                <flux:input wire:model="url" placeholder="https://your-crm.com/webhooks/shop" />
                <flux:error name="url" />
            </flux:field>

            <flux:field>
                <flux:label>Access token (optional)</flux:label>
                <flux:input type="password" wire:model="accessToken" autocomplete="off"
                    :placeholder="$hasAccessToken ? 'Saved. Type a new one to replace it.' : 'Sent as a Bearer token, if your CRM asks for one'" />
                <flux:error name="accessToken" />
            </flux:field>

            <div class="flex flex-wrap gap-2 pt-2">
                <flux:button type="submit" variant="primary" icon="check">Save</flux:button>
                <flux:button type="button" wire:click="testConnection" icon="signal">Test saved connection</flux:button>
                @if ($hasAccessToken)
                    <flux:button type="button" variant="ghost" wire:click="removeAccessToken" wire:confirm="Remove the access token?">Remove token</flux:button>
                @endif
            </div>
        </x-admin-section-card>

        <x-admin-section-card icon="arrow-path" title="What is shared"
            description="Site → CRM sends every change. CRM → Site lets the CRM create and change records here.">
            @foreach ($labels as $resource => $label)
                <div wire:key="crm-{{ $resource }}" class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 py-2 last:border-0 dark:border-zinc-700">
                    <div>
                        <p class="text-sm font-medium text-zinc-800 dark:text-zinc-100">{{ $label }}</p>
                        <p class="text-xs text-zinc-500">{{ number_format($linked[$resource] ?? 0) }} synced</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <select wire:model="directions.{{ $resource }}" aria-label="{{ $label }} direction" class="{{ $select }}">
                            @foreach (\App\Support\Crm::DIRECTIONS as $value => $name)
                                <option value="{{ $value }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        <flux:button type="button" size="sm" wire:click="syncAll('{{ $resource }}')"
                            wire:confirm="Send every one of the existing {{ strtolower($label) }} to the CRM?">Sync all</flux:button>
                    </div>
                </div>
            @endforeach
            <p class="text-xs text-zinc-500">Changes apply after Save. Staff, dealer and delivery accounts are never shared.</p>
        </x-admin-section-card>
    </form>

    <x-admin-section-card icon="key" title="Keys for the CRM" description="Each is shown once, when you generate it. Generating again stops the old one at once.">
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ([
                ['Signing secret', 'The CRM uses it to check that a message came from this site.', $hasSecret, $newSecret, 'generateSecret'],
                ['API key', 'The CRM sends it as a Bearer token when it calls this site.', $hasApiKey, $newApiKey, 'generateApiKey'],
            ] as [$name, $help, $exists, $fresh, $action])
                <div wire:key="key-{{ $action }}" class="space-y-2">
                    <p class="text-sm font-medium text-zinc-800 dark:text-zinc-100">{{ $name }}</p>
                    <p class="text-xs text-zinc-500">{{ $help }}</p>
                    @if ($fresh)
                        <input type="text" readonly value="{{ $fresh }}" aria-label="{{ $name }}" x-on:focus="$el.select()"
                            class="w-full rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 font-mono text-xs text-zinc-800" />
                        <p class="text-xs text-emerald-700">Copy it now. It will not be shown again.</p>
                    @else
                        <p class="text-xs text-zinc-500">{{ $exists ? 'Set' : 'Not set' }}</p>
                    @endif
                    @if ($exists)
                        <flux:button type="button" size="sm" wire:click="{{ $action }}"
                            wire:confirm="Generate a new one? The CRM stops working until you enter it there.">Generate new</flux:button>
                    @else
                        <flux:button type="button" size="sm" wire:click="{{ $action }}">Generate</flux:button>
                    @endif
                </div>
            @endforeach
        </div>
    </x-admin-section-card>

    <x-admin-section-card icon="code-bracket" title="For the CRM's developer" collapsible collapsed>
        <div class="space-y-4 text-sm text-zinc-700 dark:text-zinc-300">
            <div class="space-y-1">
                <p class="font-semibold">Site → CRM</p>
                <p>A JSON POST to the webhook URL: <code>{ delivery_id, event, occurred_at, data }</code>. Events:
                    <code>customer.*</code>, <code>product.*</code>, <code>order.*</code> with <code>created</code>, <code>updated</code> or <code>deleted</code>, and <code>ping</code>.</p>
                <p>Check <code>X-Crm-Signature</code>: it is <code>sha256=</code> followed by HMAC-SHA256 of <code>{X-Crm-Timestamp}.{raw body}</code> with the signing secret.</p>
                <p>Answer 2xx within 15 seconds, with <code>{"external_id": "your id"}</code> so the two records are linked. A retry has the same <code>delivery_id</code>. Server errors are retried for about 9 hours; other 4xx answers are not.</p>
            </div>
            <div class="space-y-1">
                <p class="font-semibold">CRM → Site</p>
                <p>Send <code>Authorization: Bearer {API key}</code>.</p>
                <pre class="overflow-x-auto rounded-lg bg-zinc-900 p-3 text-xs text-zinc-100">GET  {{ $apiBase }}/customers?updated_since=2027-01-01T00:00:00Z&amp;per_page=50
GET  {{ $apiBase }}/orders/{site_id}
POST {{ $apiBase }}/customers   {"external_id": "C-1", "name": "...", "email": "..."}
POST {{ $apiBase }}/products    {"external_id": "P-1", "sku": "...", "name": "...", "price": 500, "quantity": 20}
POST {{ $apiBase }}/orders      {"external_id": "O-1", "status": "shipped", "payment_status": "paid"}
POST {{ $apiBase }}/orders      {"external_id": "O-2", "payment_method": "cod", "shipping_address": "...",
                               "customer": {"name": "...", "email": "...", "phone": "..."},
                               "items": [{"sku": "...", "quantity": 1}]}</pre>
                <p>POST creates or updates, found by <code>external_id</code>, then <code>site_id</code>, then code, email, sku or order number. It is safe to repeat. On an existing order only <code>status</code>, <code>payment_status</code> and <code>notes</code> change.</p>
            </div>
        </div>
    </x-admin-section-card>

    <x-admin-section-card icon="queue-list" title="Log" description="Kept for 30 days." body-class="p-0">
        <x-slot:actions>
            @if ($failed)
                <flux:button size="sm" icon="arrow-path" wire:click="retryFailed">Retry failed ({{ $failed }})</flux:button>
            @endif
        </x-slot:actions>

        <div class="flex flex-wrap items-center gap-3 p-4" @if ($waiting) wire:poll.10s @endif>
            <x-per-page-select :options="$this->perPageOptions()" />
            <select wire:model.live="statusFilter" aria-label="Status" class="{{ $select }}">
                <option value="">All statuses</option>
                @foreach (['pending' => 'Waiting', 'sending' => 'Sending', 'done' => 'Done', 'failed' => 'Failed'] as $value => $name)
                    <option value="{{ $value }}">{{ $name }}</option>
                @endforeach
            </select>
            <select wire:model.live="resourceFilter" aria-label="Type" class="{{ $select }}">
                <option value="">All types</option>
                @foreach ($labels as $value => $name)
                    <option value="{{ $value }}">{{ $name }}</option>
                @endforeach
            </select>
            @if ($waiting)
                <span class="text-xs text-zinc-500">{{ number_format($waiting) }} waiting</span>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead>
                    <tr class="bg-zinc-50 dark:bg-zinc-800">
                        <th class="{{ $th }}">Time</th>
                        <th class="{{ $th }}">Direction</th>
                        <th class="{{ $th }}">Event</th>
                        <th class="{{ $th }}">Record</th>
                        <th class="{{ $th }}">Status</th>
                        <th class="{{ $th }}">Details</th>
                        <th class="{{ $th }}"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 text-sm text-zinc-700 dark:divide-zinc-700 dark:text-zinc-300">
                    @forelse ($syncs as $sync)
                        <tr wire:key="sync-{{ $sync->id }}">
                            <td class="whitespace-nowrap px-4 py-2 text-zinc-500">{{ $sync->created_at->toDisplay() }}</td>
                            <td class="whitespace-nowrap px-4 py-2">{{ $sync->direction === 'out' ? 'Site → CRM' : 'CRM → Site' }}</td>
                            <td class="px-4 py-2">{{ $sync->event ?? $sync->resource }}</td>
                            <td class="px-4 py-2">{{ $sync->record_id ? '#'.$sync->record_id : '—' }}</td>
                            <td class="px-4 py-2">
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ ['done' => 'bg-emerald-50 text-emerald-700', 'failed' => 'bg-rose-50 text-rose-700'][$sync->status] ?? 'bg-amber-50 text-amber-700' }}">
                                    {{ ['pending' => 'Waiting', 'sending' => 'Sending', 'done' => 'Done', 'failed' => 'Failed'][$sync->status] ?? $sync->status }}
                                </span>
                            </td>
                            <td class="max-w-md px-4 py-2 text-xs text-zinc-500">
                                {{ $sync->error }}
                                @if ($sync->status === 'pending' && $sync->attempts)
                                    (attempt {{ $sync->attempts }}, next {{ $sync->next_attempt_at?->diffForHumans() }})
                                @endif
                            </td>
                            <td class="px-4 py-2 text-right">
                                @if ($sync->status === 'failed' && $sync->direction === 'out')
                                    <flux:button size="xs" wire:click="retry({{ $sync->id }})">Retry</flux:button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-6 py-12 text-center text-zinc-500">Nothing has been sent or received yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-3">{{ $syncs->links() }}</div>
    </x-admin-section-card>
</div>
