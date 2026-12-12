{{--
    Floating WhatsApp / Messenger / Telegram / Viber / phone / email shortcuts
    (Theme Settings → Chat Buttons). Pure links, no JavaScript. Included from
    _chat-widget so every storefront page that carries the chat bubble carries
    these too, and it sits above the bubble when both are on the same side.
--}}
@php
    $contactLinks = \App\Support\ContactButtons::links();
    $contactSide = \App\Support\ContactButtons::position();
    // Same 0.75rem (gap-3) above the chat bubble as between the buttons themselves:
    // bubble bottom (1.25rem) + bubble height (3.5rem) + gap. Inline, so it needs no CSS rebuild.
    $contactBottom = ((bool) \App\Models\Setting::get('chat_widget_enabled', true) && $contactSide === 'right') ? '5.5rem' : '1.25rem';
@endphp
@if ($contactLinks !== [])
    <div class="fixed {{ $contactSide === 'left' ? 'left-5' : 'right-5' }} z-40 flex flex-col gap-3" style="bottom: {{ $contactBottom }}" data-contact-buttons>
        @foreach ($contactLinks as $link)
            <a href="{{ $link['href'] }}" @if ($link['external']) target="_blank" rel="noopener noreferrer" @endif
                title="{{ $link['label'] }}" aria-label="{{ $link['label'] }}"
                class="flex size-14 items-center justify-center rounded-full text-white shadow-lg transition hover:scale-110 focus:outline-none focus:ring-2 focus:ring-offset-2"
                style="background-color: {{ $link['color'] }}">
                <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $link['icon'] }}" /></svg>
            </a>
        @endforeach
    </div>
@endif
