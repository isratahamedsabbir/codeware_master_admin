<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction() }}">
<head>
    @include('partials._head')
    {{-- A private page: no SEO meta, never indexed. --}}
    @include('partials._seo-meta-error')
    @include('partials._custom-code-head')
    @include('theme-video::partials._theme-tokens')
</head>
<body class="bg-white text-zinc-900 antialiased">
@include('partials._custom-code-body-open')

@include('theme-video::partials._header')

@php
    $editing = $video !== null;
    $field = 'w-full rounded-lg border border-zinc-300 px-3 py-2.5 text-sm outline-none focus:border-blue-500';
    $currentDescription = $editing ? trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", (string) $video->description)))) : '';
@endphp

<main class="mx-auto max-w-2xl px-4 py-8 sm:px-6">
    <a href="{{ route('studio') }}" class="text-sm text-zinc-500 hover:underline">← {{ __('My videos') }}</a>
    <h1 class="mt-2 text-2xl font-bold">{{ $editing ? __('Edit video') : __('Upload video') }}</h1>

    @unless ($editing)
        <p class="mt-1 text-sm text-zinc-500">{{ $instant ? __('Your video is published as soon as it is uploaded.') : __('New videos are reviewed before they appear on the site.') }}</p>
    @endunless

    <form method="POST" enctype="multipart/form-data" class="mt-6 space-y-5"
        action="{{ $editing ? route('studio.update', $video->id) : route('studio.store') }}"
        x-data="{ busy: false }" x-on:submit="busy = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div>
            <label for="title" class="mb-1.5 block text-sm font-semibold">{{ __('Title') }}</label>
            <input id="title" name="title" type="text" maxlength="150" required value="{{ old('title', $video?->title) }}" class="{{ $field }}">
            @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="description" class="mb-1.5 block text-sm font-semibold">{{ __('Description') }}</label>
            <textarea id="description" name="description" rows="5" maxlength="5000" class="{{ $field }}">{{ old('description', $currentDescription) }}</textarea>
            @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        @if ($categories->isNotEmpty())
            <div>
                <label for="category_id" class="mb-1.5 block text-sm font-semibold">{{ __('Category') }}</label>
                <select id="category_id" name="category_id" class="{{ $field }}">
                    <option value="">—</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('category_id', $video?->category_id) === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        @endif

        <div>
            <label for="video" class="mb-1.5 block text-sm font-semibold">{{ __('Video file') }}</label>
            @if ($editing && filled($video->video_path))
                <video src="{{ $video->video_url }}" controls preload="metadata" class="mb-3 aspect-video w-full rounded-lg bg-black"></video>
                <p class="mb-1.5 text-xs text-zinc-500">{{ __('Choose a file only if you want to replace the current video.') }}</p>
            @endif
            <input id="video" name="video" type="file" accept="{{ \App\Support\MediaRules::accept(['video']) }}" @required(! $editing)
                class="block w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-zinc-200">
            <p class="mt-1 text-xs text-zinc-500">{{ \App\Support\MediaRules::describe('video') }}</p>
            @error('video') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="thumbnail" class="mb-1.5 block text-sm font-semibold">{{ __('Thumbnail') }} <span class="font-normal text-zinc-500">({{ __('optional') }})</span></label>
            @if ($editing && filled($video->featured_image))
                <img src="{{ $video->featured_image }}" alt="" class="mb-2 aspect-video w-48 rounded-lg object-cover">
            @endif
            <input id="thumbnail" name="thumbnail" type="file" accept="{{ \App\Support\MediaRules::accept(['image']) }}"
                class="block w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-zinc-200">
            @error('thumbnail') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" x-bind:disabled="busy" class="rounded-full px-6 py-2.5 text-sm font-semibold text-white disabled:opacity-60" style="background: var(--vd-accent)">
            <span x-show="! busy">{{ $editing ? __('Save changes') : __('Upload') }}</span>
            <span x-show="busy" x-cloak>{{ __('Uploading… please wait') }}</span>
        </button>
    </form>
</main>

@include('theme-video::partials._footer')

@include('frontend.partials._chat-widget')
@include('partials._custom-code-body')
</body>
</html>
