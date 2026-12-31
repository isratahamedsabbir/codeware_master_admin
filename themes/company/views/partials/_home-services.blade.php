@php $groups = \Themes\Company\Support\CompanyProfile::serviceGroups(); @endphp
@if ($groups->isNotEmpty() || $services->isNotEmpty())
    <section id="services" class="co-section">
        <div class="co-wrap">
            @include('theme-company::partials._heading', ['key' => 'services', 'eyebrow' => __('Our services'), 'title' => __('End-to-end solutions, tailored to your business.'), 'split' => true])

            {{-- Groups, each with its two staggered pictures. --}}
            @foreach ($groups as $group)
                @php $pictures = collect([$group['image'] ?? '', $group['image2'] ?? ''])->filter()->values(); @endphp
                <div class="mt-14 grid gap-8 lg:mt-16 {{ $pictures->isNotEmpty() ? 'lg:grid-cols-[minmax(0,26rem)_minmax(0,1fr)]' : '' }}">
                    <div class="lg:pt-5">
                        <h3 class="border-b border-(--co-line) pb-4 text-3xl font-bold">{{ $group['title'] }}</h3>
                        @if (filled($group['description'] ?? ''))<p class="co-text mt-4 max-w-md text-[15px]">{{ $group['description'] }}</p>@endif
                        @if ($group['items']->isNotEmpty())
                            <ul class="mt-5 flex flex-wrap gap-x-7 gap-y-3.5">
                                @foreach ($group['items'] as $item)
                                    <li class="border-b border-(--co-ink) pb-1 text-sm font-medium">@if ($item['url'])<a href="{{ $item['url'] }}" class="hover:text-(--co-accent-ink)">{{ $item['label'] }}</a>@else{{ $item['label'] }}@endif</li>
                                @endforeach
                            </ul>
                        @endif
                        <a href="{{ filled($group['url'] ?? '') ? $group['url'] : '#contact' }}" class="co-btn mt-6 px-0!" style="color: var(--co-accent-ink)">{{ filled($group['url'] ?? '') ? __('See more') : __('Discuss your project') }} @include('theme-company::partials._arrow')</a>
                    </div>
                    @if ($pictures->isNotEmpty())
                        <div class="grid grid-cols-2 gap-3 sm:gap-7">
                            @foreach ($pictures as $picture)
                                <img src="{{ $picture }}" alt="" loading="lazy" decoding="async" width="560" height="700" class="aspect-[4/5] w-full rounded-2xl object-cover {{ $loop->index ? 'mt-10 lg:mt-24' : '' }}">
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach

            {{-- The services kept in Admin → Services. --}}
            @if ($services->isNotEmpty())
                <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($services as $service)
                        <article class="co-card relative p-7">
                            @include('partials._admin-record-edit-link', ['url' => route('admin.services.edit', $service->id), 'label' => 'Edit service'])
                            @if (filled($service->featured_image))
                                <img src="{{ $service->featured_image }}" alt="" width="48" height="48" loading="lazy" decoding="async" class="size-12 rounded-xl object-cover">
                            @else
                                <span class="co-icon">@include('theme-company::partials._icon', ['name' => ['layers', 'screen', 'nodes', 'sliders', 'briefcase', 'award'][$loop->index % 6]])</span>
                            @endif
                            <h3 class="mt-5 text-xl font-bold">{{ $service->name }}</h3>
                            @php $desc = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $service->description)))), 140); @endphp
                            @if ($desc !== '')<p class="co-text mt-2 text-[15px]">{{ $desc }}</p>@endif
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="mt-14 flex flex-wrap items-center justify-between gap-4">
                <p class="co-text">{{ __('Have a project or business challenge in mind?') }}</p>
                <a href="#contact" class="co-btn co-btn-main">{{ __('Discuss your project') }} @include('theme-company::partials._arrow')</a>
            </div>
        </div>
    </section>
@endif
