<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    @include('partials._seo-meta')
    @include('partials._custom-code-head')
    @include('theme-company::partials._theme-tokens')
</head>
<body class="bg-white text-zinc-800 antialiased">
@include('partials._custom-code-body-open')

@include('theme-company::partials._header')

<main>
    <article class="mx-auto max-w-4xl px-4 py-12 sm:px-6">
        <a href="{{ route('portfolio.case-studies') }}" class="text-sm text-zinc-500 hover:underline">← {{ __('All case studies') }}</a>
        @if (filled($item->category))<p class="mt-4 text-xs font-bold uppercase tracking-widest" style="color: var(--co-accent)">{{ $item->category }}</p>@endif
        <h1 class="mt-2 text-3xl font-extrabold leading-tight tracking-tight text-zinc-900 sm:text-5xl">{{ $item->title }}</h1>
        @if (filled($item->summary))<p class="mt-4 text-lg text-zinc-600">{{ $item->summary }}</p>@endif

        @include('theme-company::partials._portfolio-meta')

        @if (filled($item->featured_image))
            <img src="{{ $item->featured_image }}" alt="{{ $item->title }}" fetchpriority="high" width="1200" height="750" class="mt-8 w-full rounded-2xl object-cover">
        @endif

        @if (filled($item->description))
            <div class="co-prose mt-8 whitespace-pre-line">{{ $item->description }}</div>
        @endif

        <div class="mt-10 space-y-6">
            @foreach ([[__('The challenge'), $item->challenge], [__('Our solution'), $item->solution], [__('The result'), $item->result]] as [$label, $text])
                @if (filled($text))
                    <section class="rounded-2xl bg-zinc-50 p-6 ring-1 ring-zinc-200">
                        <h2 class="text-xs font-bold uppercase tracking-widest" style="color: var(--co-accent)">{{ $label }}</h2>
                        <p class="co-prose mt-2 whitespace-pre-line">{{ $text }}</p>
                    </section>
                @endif
            @endforeach
        </div>
    </article>

    @include('theme-company::partials._portfolio-more')
</main>

@include('theme-company::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
