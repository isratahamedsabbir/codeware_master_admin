@if ($services->isNotEmpty())
    <section id="services" class="bg-zinc-50 px-4 py-16 sm:px-6 sm:py-24">
        <div class="mx-auto max-w-6xl">
            @include('theme-company::partials._heading', ['eyebrow' => __('What we do'), 'title' => __('Our services'), 'subtitle' => __('End-to-end solutions, tailored to your business.')])

            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($services as $service)
                    <article class="relative rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                        @include('partials._admin-record-edit-link', ['url' => route('admin.services.edit', $service->id), 'label' => 'Edit service'])
                        @if (filled($service->featured_image))
                            <img src="{{ $service->featured_image }}" alt="" width="48" height="48" loading="lazy" decoding="async" class="h-12 w-12 rounded-xl object-cover">
                        @else
                            <span class="flex h-12 w-12 items-center justify-center rounded-xl text-xl text-white" style="background: var(--co-accent)" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        @endif
                        <h3 class="mt-5 text-lg font-semibold text-zinc-900">{{ $service->name }}</h3>
                        @php $desc = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $service->description)))), 140); @endphp
                        @if ($desc !== '')<p class="mt-2 text-sm leading-relaxed text-zinc-600">{{ $desc }}</p>@endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
