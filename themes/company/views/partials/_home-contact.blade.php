{{-- Contact: the shared contact form block (Pages → Contact) beside the company's details. The #contact anchor always exists, the nav and hero buttons point at it. --}}
<section id="contact" class="px-4 py-16 sm:px-6 sm:py-24">
    <div class="mx-auto max-w-6xl">
        @include('theme-company::partials._heading', ['eyebrow' => __('Contact'), 'title' => __('Let’s work together'), 'subtitle' => __('Tell us about your project and we will get back to you.')])

        @if ($contactBlock || $contactDetails->isNotEmpty())
            <div class="mt-12 grid gap-8 {{ $contactBlock && $contactDetails->isNotEmpty() ? 'lg:grid-cols-[minmax(0,1fr)_22rem]' : 'mx-auto max-w-2xl' }}">
                @if ($contactBlock)
                    <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8">
                        @livewire($contactBlock)
                    </div>
                @endif

                @if ($contactDetails->isNotEmpty())
                    <div class="space-y-5 rounded-2xl bg-zinc-50 p-6 ring-1 ring-zinc-200">
                        @foreach ($contactDetails as $row)
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-zinc-400">{{ $row['label'] }}</p>
                                @if ($row['href'])
                                    <a href="{{ $row['href'] }}" class="mt-1 block break-words font-semibold text-zinc-900 hover:underline">{{ $row['value'] }}</a>
                                @else
                                    <p class="mt-1 font-semibold text-zinc-900">{{ $row['value'] }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</section>
