@php
    $downloads = \App\Support\DigitalDownloads::for(auth()->user());
@endphp

@if ($downloads->isNotEmpty())
    <section class="rounded-card border border-zinc-200 bg-white">
        <div class="border-b border-zinc-100 px-5 py-4">
            <h2 class="text-sm font-bold uppercase tracking-wide text-zinc-500">{{ __('My downloads') }}</h2>
        </div>
        <ul class="divide-y divide-zinc-100">
            @foreach ($downloads as $product)
                <li class="px-5 py-4">
                    @if ($product->slug)
                        <a href="{{ \App\Support\UrlStructure::url('product', $product->slug) }}" class="font-semibold text-sf-text hover:text-brand">{{ $product->name }}</a>
                    @else
                        <span class="font-semibold text-sf-text">{{ $product->name }}</span>
                    @endif
                    <p class="text-xs text-gray-500">{{ __('Purchased :date', ['date' => $product->purchased_at?->toDisplay()]) }}</p>
                    @include('theme-classic_ecommerce::account.partials._product-files', ['product' => $product])
                </li>
            @endforeach
        </ul>
    </section>
@endif
