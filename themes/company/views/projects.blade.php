<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    @include('partials._seo-meta')
    @include('partials._custom-code-head')
    @include('theme-company::partials._theme-tokens')
</head>
<body class="co-body antialiased">
@include('partials._custom-code-body-open')

@include('theme-company::partials._header')

<main class="mx-auto max-w-[82rem] px-5 pb-20 pt-32 sm:px-8">
    <h1 class="co-title">{{ $heading }}</h1>

    @if ($items->isNotEmpty())
        <div class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($items as $item)
                @include('theme-company::partials._portfolio-card', ['item' => $item])
            @endforeach
        </div>
        <div class="mt-12">{{ $items->onEachSide(1)->links() }}</div>
    @else
        <p class="py-20 text-center text-zinc-500">{{ __('Nothing here yet.') }}</p>
    @endif
</main>

@include('theme-company::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
