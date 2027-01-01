{{--
    The popup itself, from Popup::card(). The storefront (_popup) and the preview in
    Theme Settings → Popup both draw this one file, so they cannot drift apart.
    Own class names and styles: it has to look the same in every theme and in the
    admin, whichever stylesheet is loaded.
--}}
@php
    $cover = $card['image'] !== '' && $card['imageStyle'] === 'background';
    $picture = $card['image'] !== '' && ! $cover;
@endphp
@once
<style>
.cwp{--cwp-c:var(--color-brand,#1e7bc4);--cwp-on:#fff;position:fixed;z-index:100;display:flex;box-sizing:border-box;line-height:1.5;text-align:start}
.cwp[hidden]{display:none}
.cwp *{box-sizing:border-box}
.cwp--modal{inset:0;align-items:center;justify-content:center;padding:1rem;overflow-y:auto;background:rgba(15,23,42,.6)}
.cwp--corner{bottom:1.25rem;left:1.25rem;width:min(22rem,calc(100vw - 2.5rem));max-height:calc(100vh - 2.5rem)}
.cwp--bar{left:0;right:0;bottom:0}
.cwp-card{position:relative;display:flex;flex-direction:column;width:100%;max-width:28rem;margin:auto;overflow:hidden;border-radius:1rem;background:#fff;color:#111827;box-shadow:0 24px 60px -12px rgba(15,23,42,.45)}
.cwp--corner .cwp-card{overflow-y:auto;box-shadow:0 12px 40px -8px rgba(15,23,42,.4)}
.cwp--side .cwp-card{max-width:44rem}
.cwp-pic{display:block;width:100%;height:11rem;object-fit:cover;flex:none}
.cwp--corner .cwp-pic{height:8rem}
.cwp-bg{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.cwp-shade{position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.82),rgba(0,0,0,.5))}
.cwp--cover .cwp-card{background:#111827;color:#fff}
.cwp-body{position:relative;display:flex;flex-direction:column;align-items:center;gap:.75rem;padding:2.25rem 1.75rem 1.75rem;text-align:center;flex:1;min-width:0;justify-content:center}
.cwp--corner .cwp-body{align-items:flex-start;text-align:start;padding:1.5rem 1.25rem 1.25rem;gap:.625rem}
.cwp-offer{display:inline-block;padding:.25rem .75rem;border-radius:99px;background:var(--cwp-c);color:var(--cwp-on);font-size:.8125rem;font-weight:700}
.cwp .cwp-title{margin:0;font-size:1.5rem;line-height:1.25;font-weight:800;color:inherit;letter-spacing:-.01em;overflow-wrap:anywhere}
.cwp--corner .cwp-title{font-size:1.125rem;padding-inline-end:2rem}
.cwp .cwp-text{margin:0;font-size:.9375rem;color:inherit;opacity:.8;white-space:pre-line;overflow-wrap:anywhere}
.cwp--corner .cwp-text{font-size:.875rem}
.cwp .cwp-note{margin:0;font-size:.8125rem;color:inherit;opacity:.75}
.cwp button,.cwp input,.cwp .cwp-go{font:inherit}
.cwp .cwp-go{display:inline-flex;align-items:center;justify-content:center;min-height:2.75rem;padding:.5rem 1.5rem;border:0;border-radius:.625rem;background:var(--cwp-c);color:var(--cwp-on);font-size:.9375rem;font-weight:700;text-decoration:none;cursor:pointer}
.cwp .cwp-go:hover{filter:brightness(.93)}
.cwp .cwp-go:disabled{opacity:.6}
.cwp .cwp-code{display:flex;align-items:center;justify-content:space-between;gap:.75rem;width:100%;min-height:2.75rem;padding:.375rem .5rem .375rem 1rem;border:2px dashed currentColor;border-radius:.625rem;background:transparent;color:inherit;cursor:pointer}
.cwp-code b{font-size:1.0625rem;letter-spacing:.08em;overflow-wrap:anywhere;text-align:start}
.cwp-code span{flex:none;padding:.25rem .625rem;border-radius:.375rem;background:var(--cwp-c);color:var(--cwp-on);font-size:.8125rem;font-weight:700}
.cwp-form{display:flex;flex-wrap:wrap;gap:.5rem;width:100%;margin:0}
.cwp .cwp-input{flex:1 1 11rem;min-width:0;min-height:2.75rem;padding:.5rem .875rem;border:1px solid #9ca3af;border-radius:.625rem;background:#fff;color:#111827;font-size:1rem}
.cwp-form .cwp-go{flex:1 0 auto}
.cwp-form[hidden],.cwp .cwp-code[hidden],.cwp .cwp-msg[hidden]{display:none}
.cwp .cwp-msg{margin:0;width:100%;font-size:.875rem;font-weight:600;color:inherit}
.cwp-time{display:flex;gap:.5rem}
.cwp-time div{min-width:3rem;padding:.375rem .25rem;border-radius:.5rem;background:rgba(107,114,128,.14);text-align:center}
.cwp--cover .cwp-time div{background:rgba(255,255,255,.16)}
.cwp-time b{display:block;font-size:1.125rem;line-height:1.2;font-variant-numeric:tabular-nums}
.cwp-time small{font-size:.6875rem;opacity:.8}
.cwp .cwp-x{position:absolute;top:.5rem;inset-inline-end:.5rem;z-index:2;display:flex;align-items:center;justify-content:center;width:2.5rem;height:2.5rem;padding:0;border:0;border-radius:99px;background:rgba(255,255,255,.85);color:#111827;cursor:pointer}
.cwp .cwp-x:hover{background:#fff}
.cwp .cwp-x:focus-visible,.cwp .cwp-go:focus-visible,.cwp .cwp-code:focus-visible,.cwp .cwp-input:focus-visible{outline:3px solid var(--cwp-c);outline-offset:2px}
.cwp--cover .cwp-go:focus-visible,.cwp--cover .cwp-code:focus-visible{outline-color:#fff}
.cwp--bar .cwp-card{max-width:none;border-radius:0;border-top:3px solid var(--cwp-c);box-shadow:0 -8px 30px -10px rgba(15,23,42,.35)}
.cwp--bar .cwp-body{flex-direction:row;flex-wrap:wrap;gap:.625rem 1.25rem;padding:.75rem 3.5rem .75rem 1rem}
.cwp--bar .cwp-words{text-align:start;flex:0 1 auto;max-width:36rem}
.cwp--bar .cwp-title{font-size:1rem}
.cwp--bar .cwp-text{font-size:.875rem}
.cwp--bar .cwp-code{width:auto}
.cwp--bar .cwp-form{width:auto}
.cwp--bar .cwp-msg{width:auto}
.cwp--bar .cwp-time small{display:none}
.cwp--bar .cwp-time div{min-width:2.25rem}
.cwp-words{display:flex;flex-direction:column;gap:.5rem;min-width:0;max-width:100%}
.cwp--bar .cwp-words{gap:.125rem}
@media (min-width:640px){.cwp--side .cwp-card{flex-direction:row}.cwp--side .cwp-pic{width:44%;height:auto;min-height:20rem}}
@media (max-width:639px){.cwp--bar .cwp-body{justify-content:flex-start}}
.cwp--in .cwp-card{animation:cwp-in .25s ease-out}
.cwp--in.cwp--modal{animation:cwp-fade .2s ease-out}
@keyframes cwp-in{from{opacity:0;transform:translateY(14px)}}
@keyframes cwp-fade{from{opacity:0}}
@media (prefers-reduced-motion:reduce){.cwp--in,.cwp--in .cwp-card{animation:none}}
html.cwp-lift [data-chat-widget-host] .fixed,html.cwp-lift [data-contact-buttons]{margin-bottom:var(--cwp-h,0)}
</style>
@endonce
<div @class([
        'cwp', 'cwp--'.$card['layout'],
        'cwp--cover' => $cover,
        'cwp--side' => $picture && $card['imageStyle'] === 'side',
    ])
    @if ($card['color'] !== '') style="--cwp-c: {{ $card['color'] }}; --cwp-on: {{ $card['onColor'] }}" @endif
    role="dialog" aria-label="{{ $card['title'] ?: $card['description'] }}"
    {{ $card['layout'] === 'modal' && ! ($preview ?? false) ? 'aria-modal=true' : '' }}
    @if ($preview ?? false) inert @else hidden data-popup="{{ json_encode($card['behaviour'] + ['id' => $card['id'], 'preview' => \App\Support\Popup::previewing(request()), 'layout' => $card['layout']]) }}" @endif>
    <div class="cwp-card">
        @if ($cover)
            <img class="cwp-bg" src="{{ $card['image'] }}" alt="" loading="lazy" decoding="async">
            <div class="cwp-shade"></div>
        @elseif ($picture)
            <img class="cwp-pic" src="{{ $card['image'] }}" alt="" loading="lazy" decoding="async">
        @endif

        <button type="button" class="cwp-x" data-popup-close aria-label="{{ __('Close') }}">
            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" aria-hidden="true"><path d="M6 18 18 6M6 6l12 12" /></svg>
        </button>

        <div class="cwp-body">
            @if ($card['offer'] !== '')
                <span class="cwp-offer">{{ $card['offer'] }}</span>
            @endif

            <div class="cwp-words">
                @if ($card['title'] !== '') <h2 class="cwp-title">{{ $card['title'] }}</h2> @endif
                @if ($card['description'] !== '') <p class="cwp-text">{{ $card['description'] }}</p> @endif
            </div>

            @if ($card['countdownTo'])
                <div class="cwp-time" data-popup-countdown="{{ $card['countdownTo'] }}" role="timer">
                    @foreach (['d' => __('Days'), 'h' => __('Hours'), 'm' => __('Min'), 's' => __('Sec')] as $unit => $name)
                        <div><b data-unit="{{ $unit }}">00</b><small>{{ $name }}</small></div>
                    @endforeach
                </div>
            @endif

            @if ($card['type'] === 'newsletter')
                <form class="cwp-form" data-popup-form action="{{ route('popup.subscribe') }}" method="post" novalidate>
                    @csrf
                    <input class="cwp-input" type="email" name="email" required maxlength="255" autocomplete="email"
                        placeholder="{{ __('Your email address') }}" aria-label="{{ __('Your email address') }}">
                    <button class="cwp-go" type="submit">{{ __('Subscribe') }}</button>
                </form>
                <p class="cwp-msg" data-popup-message role="status" hidden></p>
            @endif

            @if ($card['code'] !== '' || $card['type'] === 'newsletter')
                <button type="button" class="cwp-code" data-popup-code="{{ $card['code'] }}" @if ($card['code'] === '') hidden @endif>
                    <b>{{ $card['code'] }}</b><span data-copied="{{ __('Copied') }}">{{ __('Copy') }}</span>
                </button>
            @endif

            @if ($card['minimum'] !== '') <p class="cwp-note">{{ $card['minimum'] }}</p> @endif

            @if ($card['buttonLabel'] !== '')
                <a class="cwp-go" data-popup-go href="{{ $card['buttonUrl'] }}">{{ $card['buttonLabel'] }}</a>
            @endif
        </div>
    </div>
</div>
