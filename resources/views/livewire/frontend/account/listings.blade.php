<div class="space-y-4">
    @if (session('status'))
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif

    @forelse ($products as $product)
        @php
            $badge = match ($product->status) {
                'active' => ['bg-green-50 text-green-700 border-green-200', __('Live')],
                'pending' => ['bg-amber-50 text-amber-700 border-amber-200', __('Pending approval')],
                default => ['bg-zinc-100 text-zinc-600 border-zinc-200', __('Not published')],
            };
        @endphp
        <div class="flex items-center gap-4 rounded-xl border border-zinc-200 p-3" wire:key="l-{{ $product->id }}">
            @if ($product->featured_image)
                <img src="{{ $product->featured_image }}" alt="" class="size-16 rounded-lg object-cover">
            @endif
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-sf-heading">{{ $product->name }}</p>
                <p class="truncate text-xs text-zinc-500">
                    {{ $product->product_condition === 'used' ? __('Used') : __('New') }}
                    @if ($product->district) · {{ $product->district->name }} @endif
                </p>
                <span class="mt-1 inline-block rounded-full border px-2 py-0.5 text-xs font-medium {{ $badge[0] }}">{{ $badge[1] }}</span>
            </div>
            <div class="flex shrink-0 gap-2">
                <a href="{{ route('account.listings.edit', $product->id) }}" class="rounded-md border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-700 hover:border-brand hover:text-brand">{{ __('Edit') }}</a>
                <button type="button" wire:click="delete({{ $product->id }})" wire:confirm="{{ __('Delete this product?') }}"
                    class="rounded-md px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">{{ __('Delete') }}</button>
            </div>
        </div>
    @empty
        <p class="rounded-xl border border-dashed border-zinc-300 p-6 text-center text-sm text-zinc-500">{{ __('You have not added any products yet.') }}</p>
    @endforelse

    {{ $products->links() }}
</div>
