{{-- Contact: the company's details beside the shared contact form block (Pages → Contact). The #contact anchor always exists, the nav and hero buttons point at it. --}}
<section id="contact" class="co-section bg-[#f3f5f7]">
    <div class="co-wrap grid gap-12 {{ $contactBlock ? 'lg:grid-cols-[minmax(0,1fr)_minmax(0,45rem)]' : '' }}">
        <div>
            @include('theme-company::partials._heading', ['key' => 'contact', 'eyebrow' => __('Let’s talk'), 'title' => __('Let’s work together'), 'text' => __('Tell us about your project and we will get back to you.')])

            @if ($contactDetails->isNotEmpty())
                <ul class="mt-8 space-y-4">
                    @foreach ($contactDetails as $row)
                        <li class="flex items-center gap-4">
                            <span class="co-icon">@include('theme-company::partials._icon', ['name' => $row['type']])</span>
                            <span class="min-w-0">
                                <span class="sr-only">{{ $row['label'] }}:</span>
                                @if ($row['href'])
                                    <a href="{{ $row['href'] }}" class="break-words font-semibold hover:underline">{{ $row['value'] }}</a>
                                @else
                                    <span class="co-text">{{ $row['value'] }}</span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if ($contactBlock)
            <div class="co-form overflow-hidden rounded-3xl bg-white shadow-[0_30px_60px_-30px_rgb(19_36_47/0.25)]">
                <div class="h-1.5" style="background: var(--co-grad)"></div>
                <div class="p-6 sm:p-10">
                    <h3 class="text-3xl font-bold">{{ __('Send us a message') }}</h3>
                    <p class="co-text mb-7 mt-1 text-[15px]">{{ __('Fill in a few details and the right person will get back to you.') }}</p>
                    @livewire($contactBlock)
                </div>
            </div>
        @endif
    </div>
</section>
