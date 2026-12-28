<div class="max-w-[1600px] w-full mx-auto flex-1">

    @push('page-header-actions')
        <flux:button variant="ghost" size="sm" class="admin-back-btn" icon="arrow-left" href="{{ route('admin.roles') }}" wire:navigate>Back</flux:button>
    @endpush

    <div class="space-y-5">

        {{-- ── ROLE NAME ── --}}
        {{-- Each block reads the same way: what it is on the left, its controls on the right. --}}
        <x-admin-section-card variant="postbox" persist-key="role-details" title="Role Details" :collapsed="false" body-class="px-5 divide-y divide-zinc-100 dark:divide-zinc-700">
            @if ($roleId && $role->name === 'admin')
                <div class="py-4">
                    <div class="flex items-center gap-2.5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        <flux:icon.lock-closed class="size-4 shrink-0" />
                        <span>The <strong>admin</strong> role always has every permission and cannot be renamed.</span>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-[240px_1fr] gap-x-8 gap-y-3 py-5">
                <div>
                    <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">Role name <span class="text-red-500">*</span></p>
                    <p class="mt-1 text-xs text-zinc-500">Saved in lowercase: <span class="font-mono">Content Manager</span> becomes <span class="font-mono">content-manager</span>.</p>
                </div>
                <flux:field>
                    <flux:input wire:model="name" placeholder="e.g. manager, editor, author" aria-label="Role name" />
                    <flux:error name="name" />
                </flux:field>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-[240px_1fr] gap-x-8 gap-y-3 py-5">
                <div>
                    <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">Panel access</p>
                    <p class="mt-1 text-xs text-zinc-500">Choose where this role can sign in.</p>
                </div>
                <div class="overflow-hidden rounded-lg border border-zinc-200 divide-y divide-zinc-200 dark:border-zinc-700 dark:divide-zinc-700">
                    @foreach ($portals as $permission => $portal)
                        <label wire:key="portal-{{ $loop->index }}" @class([
                            'flex items-center gap-4 px-4 py-3 select-none transition-colors has-checked:bg-primary/5',
                            'cursor-pointer hover:bg-zinc-50 dark:hover:bg-zinc-800/60' => ! $portal['locked'],
                            'opacity-60' => $portal['locked'] && ! $portal['on'],
                        ])>
                            @if ($portal['locked'])
                                <input type="checkbox" disabled @checked($portal['on']) class="size-4 shrink-0 rounded border-zinc-300 text-primary">
                            @else
                                <input type="checkbox" wire:model="selectedPermissions" value="{{ $permission }}"
                                    class="size-4 shrink-0 rounded border-zinc-300 text-primary focus:ring-primary focus:ring-2 cursor-pointer">
                            @endif

                            <span class="size-9 shrink-0 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
                                <flux:icon :icon="$portal['icon']" class="size-5" />
                            </span>

                            <span class="flex min-w-0 flex-1 flex-col gap-x-4 gap-y-1 md:flex-row md:items-center md:justify-between">
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ $portal['label'] }}</span>
                                    <span class="block text-xs text-zinc-500">{{ $portal['note'] ?? [
                                        'access admin panel' => 'Manage content and the back office.',
                                        'access delivery portal' => 'For riders who deliver orders.',
                                    ][$permission] ?? '' }}</span>
                                </span>
                                <a href="{{ $portal['url'] }}" target="_blank" rel="noopener" title="Open {{ $portal['url'] }}"
                                    class="inline-flex min-w-0 items-center gap-1.5 text-xs text-zinc-500 hover:text-primary">
                                    <span class="break-all font-mono">{{ preg_replace('#^https?://#', '', $portal['url']) }}</span>
                                    <flux:icon.arrow-top-right-on-square class="size-3.5 shrink-0" />
                                </a>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
        </x-admin-section-card>

        {{-- ── LOGIN SECURITY ── --}}
        <x-admin-section-card variant="postbox" persist-key="role-login-security" title="Login Security" :collapsed="false" body-class="px-5">
            <div class="grid grid-cols-1 lg:grid-cols-[240px_1fr] gap-x-8 gap-y-3 py-5">
                <div>
                    <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">Extra protection</p>
                    <p class="mt-1 text-xs text-zinc-500">Both are off by default and can also be switched from the roles table.</p>
                </div>
                <div class="rounded-lg border border-zinc-200 divide-y divide-zinc-200 dark:border-zinc-700 dark:divide-zinc-700">
                    <div class="flex items-center gap-4 px-4 py-3">
                        <span class="size-9 shrink-0 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center dark:bg-emerald-500/15">
                            <flux:icon.shield-check class="size-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">Two-factor authentication (2FA)</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">Requires an authenticator app or passkey to sign in. Anyone without one is asked to set it up first.</p>
                            <flux:error name="mfaEnabled" />
                        </div>
                        <flux:switch wire:model="mfaEnabled" aria-label="Require 2FA" title="Require a second factor for this role" class="shrink-0" />
                    </div>

                    <div class="flex items-center gap-4 px-4 py-3">
                        <span class="size-9 shrink-0 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center dark:bg-sky-500/15">
                            <flux:icon.finger-print class="size-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ \App\Support\Recaptcha::label() }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">Adds a check to the login form. Skipped until both keys are set in
                                <a href="{{ route('admin.env') }}" wire:navigate class="text-primary hover:underline">Settings → Env</a>.</p>
                            <flux:error name="recaptchaEnabled" />
                        </div>
                        <flux:switch wire:model="recaptchaEnabled" aria-label="Require {{ \App\Support\Recaptcha::label() }}" title="Ask for a {{ \App\Support\Recaptcha::label() }} on this role's login" class="shrink-0" />
                    </div>
                </div>
            </div>
        </x-admin-section-card>

        {{-- ── PERMISSIONS ── --}}
        <x-admin-section-card variant="postbox" persist-key="role-permissions" title="Permissions" :collapsed="false" body-class="p-0">
            <x-slot:actions>
                <span class="text-xs text-zinc-500"><span x-data x-text="$wire.selectedPermissions.length">{{ count($selectedPermissions) }}</span> selected</span>
            </x-slot:actions>

            <div x-data="{
                    search: '',
                    has(names) { return names.length > 0 && names.every(n => $wire.selectedPermissions.includes(n)) },
                    flip(names) {
                        $wire.selectedPermissions = this.has(names)
                            ? $wire.selectedPermissions.filter(n => ! names.includes(n))
                            : [...new Set([...$wire.selectedPermissions, ...names])];
                    },
                }">
                <div class="flex flex-wrap items-center justify-between gap-3 p-3 border-b border-zinc-200">
                    <input type="search" x-model="search" placeholder="Search module…"
                        class="w-full sm:w-64 rounded-lg border border-zinc-300 px-3 py-1.5 text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <button type="button" x-on:click="flip(@js($matrix['all']))"
                        class="text-xs font-medium text-indigo-600 hover:text-indigo-800 cursor-pointer"
                        x-text="has(@js($matrix['all'])) ? 'Clear all' : 'Select all'">Select all</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-zinc-50 text-xs font-semibold uppercase tracking-wide text-zinc-500">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Module</th>
                                @foreach ($matrix['columns'] as $column => $names)
                                    <th class="px-3 py-2.5 text-center w-24">
                                        <button type="button" x-on:click="flip(@js($names))" title="Select the whole column"
                                            class="uppercase font-semibold hover:text-indigo-600 cursor-pointer">{{ $column }}</button>
                                    </th>
                                @endforeach
                                <th class="px-4 py-2.5 text-left">Other</th>
                                <th class="px-3 py-2.5 text-center w-20">All</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100">
                            @foreach ($matrix['rows'] as $module => $row)
                                <tr wire:key="module-{{ \Illuminate\Support\Str::slug($module) }}" class="hover:bg-indigo-50/30"
                                    x-show="@js(mb_strtolower($module)).includes(search.toLowerCase().trim())">
                                    <td class="px-4 py-2 font-medium text-zinc-700 whitespace-nowrap">
                                        {{ $row['label'] }}
                                        @unless ($row['used'])
                                            <span class="ml-1.5 rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-600"
                                                title="These screens are open to the admin role only, so ticking this changes nothing yet.">Admin only</span>
                                        @endunless
                                    </td>
                                    @foreach (array_keys($matrix['columns']) as $column)
                                        <td class="px-3 py-2 text-center">
                                            @if (isset($row['verbs'][$column]))
                                                <input type="checkbox" wire:model="selectedPermissions" value="{{ $row['verbs'][$column] }}"
                                                    aria-label="{{ $row['verbs'][$column] }}"
                                                    class="size-4 rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500 focus:ring-2 cursor-pointer">
                                            @else
                                                <span class="text-zinc-300">–</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="px-4 py-2">
                                        @foreach ($row['other'] as $verb => $name)
                                            <label class="inline-flex items-center gap-1.5 mr-3 cursor-pointer select-none">
                                                <input type="checkbox" wire:model="selectedPermissions" value="{{ $name }}"
                                                    class="size-4 rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500 focus:ring-2 cursor-pointer">
                                                <span class="text-xs text-zinc-600 capitalize">{{ $verb }}</span>
                                            </label>
                                        @endforeach
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <input type="checkbox" aria-label="All {{ $module }}" x-bind:checked="has(@js($row['names']))"
                                            x-on:change="flip(@js($row['names']))"
                                            class="size-4 rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500 focus:ring-2 cursor-pointer">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </x-admin-section-card>

        {{-- ── FOOTER ── --}}
        <div class="sticky bottom-0 z-10 flex items-center gap-3 flex-wrap flex-row-reverse justify-start rounded-t-xl border border-zinc-200 bg-white px-4 py-2.5 shadow-[0_-4px_12px_rgba(0,0,0,0.05)] dark:bg-zinc-900 dark:border-zinc-700">
            <button wire:click="save" wire:loading.attr="disabled" wire:target="save"
                class="admin-btn-save inline-flex items-center gap-2 px-5 h-8 text-sm font-medium rounded-lg text-white disabled:opacity-60 transition-colors">
                <svg wire:loading.remove wire:target="save" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z" />
                    <polyline points="17 21 17 13 7 13 7 21" />
                    <polyline points="7 3 7 8 15 8" />
                </svg>
                <svg wire:loading wire:target="save" class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="9" stroke-opacity="0.25" />
                    <path d="M21 12a9 9 0 0 0-9-9" stroke-opacity="1" />
                </svg>
                <span wire:loading.remove wire:target="save">{{ $roleId ? 'Update Role' : 'Create Role' }}</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
            <flux:button variant="ghost" size="sm" href="{{ route('admin.roles') }}" wire:navigate>Cancel</flux:button>
        </div>

    </div>
</div>
