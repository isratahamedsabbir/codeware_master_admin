<div>
    <div class="mb-3 flex items-center justify-between gap-4 flex-wrap">
        <div>
            @include('partials._admin-breadcrumbs', ['routeName' => $routes['list']])
        </div>
        <div class="page-header-actions flex items-center gap-2 shrink-0">
            <flux:button variant="ghost" size="sm" icon="plus" href="{{ route($routes['create']) }}" wire:navigate square title="New {{ strtolower($labels['one']) }}" aria-label="New {{ strtolower($labels['one']) }}"></flux:button>
        </div>
    </div>

    <div class="bg-white rounded-[5px] shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 p-4 flex-wrap">
            <x-per-page-select :options="$this->perPageOptions()" />
            <select wire:model.live="statusFilter"
                class="px-3 py-2 text-sm border border-zinc-200 rounded-lg outline-none focus:border-indigo-400 bg-white min-w-[140px]">
                <option value="">All statuses</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
            <div class="relative max-w-xs ml-auto">
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search {{ strtolower($labels['many']) }}…"
                    class="w-full px-3 py-2 text-sm border border-zinc-200 rounded-lg outline-none focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 transition-all" />
            </div>
        </div>

        <div class="overflow-x-auto">
            <div class="border border-zinc-100 rounded-lg">
                <table class="w-full divide-y divide-gray-200">
                    <thead>
                        <tr class="bg-zinc-50">
                            <th class="px-2 py-2.5 text-center text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider admin-id-column">#</th>
                            <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Image</th>
                            <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Title</th>
                            <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Client / Category</th>
                            <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Featured</th>
                            <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Status</th>
                            <th class="px-4 py-2.5 text-center text-[10.5px] font-semibold text-zinc-600 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($items as $item)
                            <tr wire:key="portfolio-{{ $item->id }}" class="hover:bg-indigo-50/30 transition-colors">
                                <td class="px-2 py-2 text-center text-xs text-zinc-500">{{ $item->id }}</td>
                                <td class="px-4 py-2">
                                    @if ($item->featured_image)
                                        <img src="{{ $item->featured_image }}" alt="" class="h-8 w-12 rounded-md object-cover border border-zinc-200" />
                                    @else
                                        <div class="h-8 w-12 rounded-md bg-zinc-100 flex items-center justify-center text-zinc-300"><flux:icon.briefcase class="size-4" /></div>
                                    @endif
                                </td>
                                <td class="px-4 py-2">
                                    <div class="font-medium text-zinc-900 text-sm leading-snug">{{ $item->getTranslation('title', 'en', false) ?: $item->title }}</div>
                                    <div class="mt-0.5 font-mono text-[11px] text-zinc-500">{{ $item->slug }}</div>
                                </td>
                                <td class="px-4 py-2 text-sm text-zinc-600">
                                    {{ $item->client ?: '—' }}
                                    @if ($item->category)<div class="text-xs text-zinc-400">{{ $item->category }}</div>@endif
                                </td>
                                <td class="px-4 py-2">
                                    <button type="button" wire:click="toggleFeatured({{ $item->id }})" aria-label="Toggle featured"
                                        class="cursor-pointer {{ $item->is_featured ? 'text-amber-500' : 'text-zinc-300 hover:text-amber-400' }}">
                                        <flux:icon.star variant="{{ $item->is_featured ? 'solid' : 'outline' }}" class="size-5" />
                                    </button>
                                </td>
                                <td class="px-4 py-2">
                                    <button type="button" wire:click="toggleStatus({{ $item->id }})"
                                        aria-label="{{ $item->status === 'active' ? 'Deactivate' : 'Activate' }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium border cursor-pointer {{ $item->status === 'active' ? 'bg-green-50 text-green-600 border-green-200 hover:bg-green-100' : 'bg-red-50 text-red-600 border-red-200 hover:bg-red-100' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $item->status === 'active' ? 'bg-green-500' : 'bg-red-500' }}"></span>
                                        {{ $item->status === 'active' ? 'Active' : 'Inactive' }}
                                    </button>
                                </td>
                                <td class="px-4 py-2">
                                    <x-admin-row-actions :actions="[
                                        ['href' => route($routes['edit'], $item->id), 'icon' => 'pencil', 'label' => 'Edit', 'color' => 'primary'],
                                        ['wireClick' => 'confirmDelete(' . $item->id . ')', 'icon' => 'trash', 'label' => 'Delete', 'color' => 'rose-500'],
                                    ]" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-16 text-center">
                                    <flux:icon.briefcase class="w-10 h-10 text-zinc-200 mx-auto mb-3" />
                                    <p class="text-sm text-zinc-600">No {{ strtolower($labels['many']) }} found.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="px-6 py-3">{{ $items->links() }}</div>
    </div>

    <flux:modal name="portfolio-delete" class="md:w-80"
        x-on:open-modal.window="if ($event.detail.name === 'portfolio-delete') $flux.modal('portfolio-delete').show()"
        x-on:close-modal.window="if ($event.detail.name === 'portfolio-delete') $flux.modal('portfolio-delete').close()">
        <div class="space-y-4">
            <flux:heading>Delete this {{ strtolower($labels['one']) }}?</flux:heading>
            <flux:text class="text-sm text-zinc-500">It disappears from the website. This cannot be undone from the panel.</flux:text>
            <div class="flex gap-2 pt-1">
                <button wire:click="delete" class="inline-flex items-center gap-2 px-4 h-8 text-sm font-medium rounded-lg text-white bg-red-600 hover:bg-red-700 border-none cursor-pointer">Delete</button>
                <flux:modal.close><flux:button size="sm" variant="ghost">Cancel</flux:button></flux:modal.close>
            </div>
        </div>
    </flux:modal>
</div>
