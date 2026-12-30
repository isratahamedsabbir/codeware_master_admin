@php
    $inStock = $product->inStock();
    \App\Livewire\Frontend\AddToCartButton::share($product);

    $isUpcoming = $product->is_upcoming;
    $hasVariations = $product->hasVisibleVariations();
    $discount = $product->effectiveDiscount();
    $discountPercent = $product->discountPercent();
    $url = \App\Support\UrlStructure::url('product', $product->slug);
@endphp

<div class="group relative flex h-full w-full flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white transition-all duration-300 hover:shadow-xl">
    @include('partials._admin-record-edit-link', ['url' => route('admin.products.edit', $product->id), 'label' => 'Edit product', 'top' => '56px'])
    @if ($hasVariations)
        {{-- Follows the combination picked in the card (variant-selected). --}}
        <div x-data="{ pct: @js($discountPercent) }" x-show="pct" @unless ($discountPercent) x-cloak @endunless
            @variant-selected.window="if ($event.detail.productId === {{ $product->id }}) pct = $event.detail.discountPercent"
            class="absolute left-3 top-3 z-10 flex h-14 w-14 flex-col items-center justify-center rounded-full bg-[#222] text-[0.75rem] font-bold leading-none text-white shadow-md">
            <span>-<span x-text="pct">{{ $discountPercent }}</span>%</span>
            <span class="mt-0.5 text-[0.6rem] font-normal">{{ __('off') }}</span>
        </div>
    @elseif ($discountPercent)
        <div class="absolute left-3 top-3 z-10 flex h-14 w-14 flex-col items-center justify-center rounded-full bg-[#222] text-[0.75rem] font-bold leading-none text-white shadow-md">
            <span>-{{ $discountPercent }}%</span>
            <span class="mt-0.5 text-[0.6rem] font-normal">{{ __('off') }}</span>
        </div>
    @endif

    <a href="{{ $url }}" class="relative block h-[300px] overflow-hidden bg-[#f8f9fa]" aria-label="{{ $product->name }}">
        @if ($product->featured_image)
            <img src="{{ $product->featured_image }}" alt="{{ $product->name }}" loading="lazy" decoding="async" width="380" height="300"
                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105 {{ ! $inStock && ! $isUpcoming ? 'opacity-60 grayscale' : '' }}">
        @else
            <div class="flex h-full w-full items-center justify-center text-gray-300">
                <x-storefront.no-image class="h-20 w-20" />
            </div>
        @endif

        {{-- One strip at the foot of the picture: the product's own label wins, else its stock state. --}}
        @if (filled($product->label))
            <span class="absolute inset-x-0 bottom-0 bg-[var(--me-accent)]/90 py-1.5 text-center text-[0.65rem] font-bold uppercase tracking-widest text-white backdrop-blur-sm">{{ $product->label }}</span>
        @elseif ($isUpcoming)
            <span class="absolute inset-x-0 bottom-0 bg-amber-500/90 py-1.5 text-center text-[0.65rem] font-bold uppercase tracking-widest text-white backdrop-blur-sm">{{ __('Upcoming') }}</span>
        @elseif (! $inStock)
            <span class="absolute inset-x-0 bottom-0 bg-gray-900/80 py-1.5 text-center text-[0.65rem] font-bold uppercase tracking-widest text-white backdrop-blur-sm">{{ __('Out of stock') }}</span>
        @endif
    </a>

    <livewire:frontend.wishlist-button
        :product-id="$product->id"
        :key="'wishlist-'.$product->id"
    />

    <div class="flex flex-1 flex-col items-center p-4 text-center">
        <h3 class="mb-2 px-2 text-lg font-medium leading-tight text-gray-800">
            <a href="{{ $url }}" class="block truncate transition-colors hover:text-[var(--me-accent)]">{{ $product->name }}</a>
        </h3>
        {{-- With options the price follows the combination picked in the card (`variant-selected`). --}}
        <div class="mt-1 flex items-center justify-center gap-3"
            x-data="{ p: null, d: null }"
            @if ($hasVariations)
                @variant-selected.window="if ($event.detail.productId === {{ $product->id }}) { p = $event.detail.priceLabel; d = $event.detail.discountLabel; }"
            @endif
        >
            <template x-if="p !== null">
                <span class="contents">
                    <span x-show="d" class="text-base text-gray-400 line-through" x-text="p"></span>
                    <span class="text-xl font-bold" style="color: var(--me-accent)" x-text="d || p"></span>
                </span>
            </template>
            <template x-if="p === null">
                <span class="contents">
                    @if ($discount)
                        <span class="text-base text-gray-400 line-through">{{ format_money($product->price) }}</span>
                        <span class="text-xl font-bold" style="color: var(--me-accent)">{{ format_money($discount) }}</span>
                    @else
                        <span class="text-xl font-bold" style="color: var(--me-accent)">{{ format_money($product->price) }}</span>
                    @endif
                </span>
            </template>
        </div>
        @if (($sold = $product->soldQuantity()) > 0)
            <p class="mt-1 text-xs font-medium text-gray-400" title="{{ __('Units sold') }}">{{ $sold }} {{ __('sold') }}</p>
        @endif

        {{-- Footer: an options zone of one fixed height (the picker's chips, or the "Standard item"
             note), then the button — so the divider, the options and the button line up across
             every card in a row whatever the product has. --}}
        <div class="mt-auto w-full border-t border-gray-100 pt-3">
            @unless ($hasVariations)
                <div class="mb-2 flex min-h-[3.5rem] items-center justify-center gap-2.5 text-xs">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-gray-50 text-gray-500">
                        <flux:icon.check class="size-4" />
                    </span>
                    <div class="min-w-0 text-left">
                        <p class="font-bold text-gray-700">{{ __('Standard item') }}</p>
                        <p class="mt-0.5 text-gray-400">{{ __('No options to select') }}</p>
                    </div>
                </div>
            @endunless

            <div class="[&_.card-options]:mt-0 [&_.card-options]:flex [&_.card-options]:min-h-[3.5rem] [&_.card-options]:flex-col [&_.card-options]:justify-center [&_.card-options]:p-1.5">
            <livewire:frontend.add-to-cart-button
                :product-id="$product->id"
                :slug="$product->slug"
                :in-stock="$inStock"
                :is-upcoming="$isUpcoming"
                :requires-options="$hasVariations"
                :has-variations="$hasVariations"
                :key="'add-to-cart-'.$product->id"
            />
            </div>
        </div>
    </div>
</div>
