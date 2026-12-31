@if ($team->isNotEmpty())
    <section id="team" class="co-section">
        <div class="co-wrap">
            @include('theme-company::partials._heading', ['key' => 'team', 'eyebrow' => __('Our people'), 'title' => __('Meet the team')])

            <div class="mt-12 grid grid-cols-2 gap-5 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($team as $member)
                    <div class="co-card overflow-hidden">
                        @if (filled($member['photo'] ?? ''))
                            <img src="{{ $member['photo'] }}" alt="{{ $member['name'] }}" loading="lazy" decoding="async" width="300" height="300" class="aspect-square w-full object-cover">
                        @else
                            <span class="flex aspect-square w-full items-center justify-center text-6xl font-bold" style="color: var(--co-accent-ink); background: color-mix(in srgb, var(--co-accent) 14%, white)" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($member['name'], 0, 1)) }}</span>
                        @endif
                        <div class="p-5">
                            <p class="font-semibold">{{ $member['name'] }}</p>
                            @if (filled($member['role'] ?? ''))<p class="text-sm text-(--co-muted)">{{ $member['role'] }}</p>@endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
