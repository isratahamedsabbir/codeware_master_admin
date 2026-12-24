@if ($process->isNotEmpty())
    <section id="process" class="bg-zinc-50 px-4 py-16 sm:px-6 sm:py-24">
        <div class="mx-auto max-w-6xl">
            @include('theme-company::partials._heading', ['eyebrow' => __('How we work'), 'title' => __('Our process')])

            <ol class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-{{ min($process->count(), 4) }}">
                @foreach ($process as $step)
                    <li class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-zinc-200">
                        <span class="text-4xl font-extrabold" style="color: color-mix(in srgb, var(--co-accent) 35%, white)">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="mt-3 font-semibold text-zinc-900">{{ $step['title'] }}</h3>
                        @if (filled($step['description'] ?? ''))<p class="mt-2 text-sm leading-relaxed text-zinc-600">{{ $step['description'] }}</p>@endif
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endif
