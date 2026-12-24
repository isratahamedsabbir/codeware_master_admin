{{--
    Home page — services.
    Included by views/index.blade.php, which reads the settings and prepares the
    variables ($services, $projects, …) used here.
--}}
        {{-- Services � the section that tells a visitor what they can hire you
             for before they read a single project. Rendered unconditionally
             because the nav links to #services: a nav item whose target is
             absent is a dead link. Projects, Experience and Technology take the
             same approach. --}}
        @php $bookingsOn = \App\Support\Features::enabled('bookings'); @endphp
        <section id="services" class="{{ $services->isNotEmpty() ? 'border-t border-(--pf-border) px-6 py-16 sm:py-20' : '' }}">
            {{-- `active` is the id of the service whose request popup is open, or
                 null. One piece of state for the whole section rather than one
                 per card, so opening a second popup closes the first, and the
                 page scroll lock has a single owner. --}}
            <div class="mx-auto max-w-6xl"
                x-data="{ active: null }"
                x-effect="document.documentElement.style.overflow = active !== null ? 'hidden' : ''"
                x-on:keydown.escape.window="active = null">
                {{-- The <section> above stays even when the list is empty, because
                     the nav links to #services and a nav item with no target is a
                     dead link. The heading and the cards do not: a public page
                     that says "Services I can help with" over nothing advertises
                     a gap, and a visitor cannot tell the difference between that
                     and a portfolio that is merely unfinished. --}}
                @if ($services->isNotEmpty())
                    <div data-pf-reveal class="max-w-2xl">
                        <span class="pf-eyebrow pf-mono"{!! $edit('theme_portfolio_section_services_eyebrow') !!}>{{ $copy['services']['eyebrow'] }}</span>
                        <h2 class="pf-heading mt-5 text-3xl font-bold sm:text-4xl"{!! $edit('theme_portfolio_section_services_title') !!}>{{ $copy['services']['title'] }}</h2>
                        <p class="mt-4 text-(--pf-text-muted)"{!! $edit('theme_portfolio_section_services_subtitle') !!}>{{ $copy['services']['subtitle'] }}</p>
                    </div>

                    {{-- One card per active Service row. "Request This" opens a popup
                         holding that service's booking form. The form is a
                         Livewire child per service rather than one shared form,
                         because it has to know which service it is booking � an
                         id set from the card, re-checked against the active
                         services on submit. Alpine only owns which popup is open;
                         the submission and every validation message are
                         Livewire's, so nothing about a booking depends on client
                         state. --}}
                    <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($services as $index => $service)
                            <div data-pf-reveal class="pf-card pf-service pf-card-hover relative flex flex-col rounded-2xl p-6"
                                style="--pf-reveal-delay: {{ $index * 70 }}ms">
                                @include('partials._admin-record-edit-link', ['url' => route('admin.services.edit', $service->id), 'label' => 'Edit service'])
                                <span class="pf-mono pf-service-index" aria-hidden="true">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>

                                {{-- A featured image is optional on the Service record,
                                     so the icon is the fallback rather than an image
                                     placeholder frame � a card showing a broken or
                                     empty picture reads as an unfinished card. --}}
                                @if (filled($service->featured_image))
                                    <img src="{{ $service->featured_image }}" alt="{{ $service->name }}" width="48" height="48"
                                        class="pf-service-icon mb-4 h-12 w-12 rounded-xl object-cover" loading="lazy" decoding="async">
                                @else
                                    <span class="pf-service-icon" aria-hidden="true">&#9670;</span>
                                @endif

                                <h3 class="pf-heading mt-5 text-base font-semibold">{{ $service->name }}</h3>
                                @if (filled($service->description))
                                    <p class="mt-2.5 text-sm leading-relaxed text-(--pf-text-muted)">{{ $service->description }}</p>
                                @endif

                                {{-- Only worth a price line when one is actually set:
                                     services.price defaults to 0.00, and printing
                                     "0.00" on a page reads as "free" or as a bug
                                     rather than as "ask me". --}}
                                @if ((float) $service->price > 0)
                                    <p class="pf-mono mt-4 text-sm font-semibold text-(--pf-primary)">
                                        {{ number_format((float) $service->price, 2) }}
                                    </p>
                                @endif

                                {{-- mt-auto pins the button to the card's foot, so a
                                     row of cards with descriptions of different
                                     lengths still lines its buttons up. --}}
                                @if ($bookingsOn)
                                <div class="mt-auto pt-6">
                                    <button type="button" class="pf-btn pf-btn-primary w-full"
                                        x-on:click="active = {{ $service->id }}"
                                        aria-haspopup="dialog">
                                        {{ __('Request This') }}
                                        <svg class="pf-btn-arrow h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <line x1="5" y1="12" x2="19" y2="12" />
                                            <polyline points="12 5 19 12 12 19" />
                                        </svg>
                                    </button>
                                </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    {{-- The popups sit outside the grid rather than inside each
                         card: the cards carry reveal/hover transforms, and a
                         transformed ancestor turns position: fixed into
                         "fixed to the card", which would trap the overlay inside
                         it. x-cloak so none of them flash open before Alpine
                         boots. --}}
                    @foreach ($bookingsOn ? $services : [] as $service)
                        <div class="pf-modal" x-show="active === {{ $service->id }}" x-cloak
                            x-transition.opacity.duration.200ms
                            role="dialog" aria-modal="true" aria-labelledby="pf-modal-title-{{ $service->id }}">
                            <div class="pf-modal-backdrop" x-on:click="active = null" aria-hidden="true"></div>

                            <div class="pf-modal-panel pf-contact-form"
                                x-show="active === {{ $service->id }}"
                                x-transition:enter="pf-modal-enter" x-transition:enter-start="pf-modal-from" x-transition:enter-end="pf-modal-to"
                                x-trap="active === {{ $service->id }}">
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <span class="pf-eyebrow pf-mono">{{ __('Service request') }}</span>
                                        <h3 id="pf-modal-title-{{ $service->id }}" class="pf-heading mt-3 text-xl font-semibold">{{ $service->name }}</h3>
                                    </div>
                                    <button type="button" class="pf-modal-close" x-on:click="active = null" aria-label="{{ __('Close') }}">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <line x1="18" y1="6" x2="6" y2="18" />
                                            <line x1="6" y1="6" x2="18" y2="18" />
                                        </svg>
                                    </button>
                                </div>

                                <div class="mt-5">
                                    <livewire:frontend.book-service :service-id="$service->id" :key="'book-service-'.$service->id" />
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </section>
