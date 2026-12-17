@php
    $downloads = \App\Support\DigitalDownloads::for(auth()->user());
@endphp

@if ($downloads->isNotEmpty())
    <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-6 py-4">
            <h2 class="text-[0.7rem] font-bold uppercase tracking-widest text-gray-400">{{ __('My downloads') }}</h2>
        </div>
        <ul class="divide-y divide-gray-100">
            @foreach ($downloads as $product)
                <li class="px-6 py-4">
                    @if ($product->slug)
                        <a href="{{ \App\Support\UrlStructure::url('product', $product->slug) }}" class="text-sm font-bold text-[#1a1a1a] hover:text-[var(--me-accent)]">{{ $product->name }}</a>
                    @else
                        <span class="text-sm font-bold text-[#1a1a1a]">{{ $product->name }}</span>
                    @endif
                    <p class="text-xs text-gray-400">{{ __('Purchased :date', ['date' => $product->purchased_at?->toDisplay()]) }}</p>
                    @include('theme-modern_ecommerce::account.partials._product-files', ['product' => $product])
                </li>
            @endforeach
        </ul>
    </section>
@endif
