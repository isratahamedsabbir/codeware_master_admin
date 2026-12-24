@if ($team->isNotEmpty())
    <section id="team" class="px-4 py-16 sm:px-6 sm:py-24">
        <div class="mx-auto max-w-6xl">
            @include('theme-company::partials._heading', ['eyebrow' => __('Our people'), 'title' => __('Meet the team')])

            <div class="mt-12 grid grid-cols-2 gap-8 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($team as $member)
                    <div class="text-center">
                        @if (filled($member['photo'] ?? ''))
                            <img src="{{ $member['photo'] }}" alt="{{ $member['name'] }}" loading="lazy" decoding="async" width="240" height="240" class="mx-auto h-32 w-32 rounded-full object-cover shadow-md sm:h-40 sm:w-40">
                        @else
                            <span class="mx-auto flex h-32 w-32 items-center justify-center rounded-full text-4xl font-bold text-white sm:h-40 sm:w-40" style="background: var(--co-accent)">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($member['name'], 0, 1)) }}</span>
                        @endif
                        <p class="mt-4 font-semibold text-zinc-900">{{ $member['name'] }}</p>
                        @if (filled($member['role'] ?? ''))<p class="text-sm text-zinc-500">{{ $member['role'] }}</p>@endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
