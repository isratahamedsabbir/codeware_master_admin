@if ($more->isNotEmpty())
    <section class="bg-zinc-50 px-4 py-14 sm:px-6">
        <div class="mx-auto max-w-[78rem]">
            <h2 class="text-2xl font-bold text-zinc-900">{{ __('More work') }}</h2>
            <div class="mt-6 grid gap-6 md:grid-cols-3">
                @foreach ($more as $other)
                    @include('theme-company::partials._portfolio-card', ['item' => $other])
                @endforeach
            </div>
        </div>
    </section>
@endif
