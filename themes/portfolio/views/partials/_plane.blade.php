{{--
    A small fighter jet that streaks around the home page, trailing a contrail,
    and says something when it passes over a section. Drawn as inline SVG
    (nothing to download) and flown by bindPlane() in public/js/script.js. Only
    the jet's own body takes clicks, so it never blocks the page. With "reduce
    motion" on it stays parked in the corner.
--}}
<div class="pf-plane" data-pf-plane aria-hidden="true">
    <div class="pf-plane-bubble" data-pf-plane-bubble></div>
    <div class="pf-plane-turn" data-pf-plane-turn>
        <svg viewBox="0 0 120 48" width="104" height="42" role="img" focusable="false">
            <defs>
                <linearGradient id="pf-jet-body" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#8fa0b8" />
                    <stop offset="1" stop-color="#52627c" />
                </linearGradient>
                <linearGradient id="pf-jet-flame" x1="1" y1="0" x2="0" y2="0">
                    <stop offset="0" stop-color="#fff3c4" />
                    <stop offset=".45" stop-color="#fb923c" />
                    <stop offset="1" stop-color="#ef4444" stop-opacity="0" />
                </linearGradient>
            </defs>
            {{-- afterburner --}}
            <path class="pf-jet-flame" d="M12 24 L-14 19.5 Q-4 24 -14 28.5 Z" fill="url(#pf-jet-flame)" />
            {{-- far wing and far tailplane, darker, behind the body --}}
            <path d="M74 22 L46 6 L38 6 L54 22 Z" fill="#3e4c63" />
            <path d="M24 22 L10 12 L6 12 L14 22 Z" fill="#3e4c63" />
            {{-- fin --}}
            <path d="M40 21 L24 2 L12 2 L20 21 Z" fill="#5d6d87" stroke="#2f3b50" stroke-width="1" />
            <path d="M23 8 L19 8" stroke="#00794a" stroke-width="2.4" stroke-linecap="round" />
            {{-- fuselage --}}
            <path d="M8 24 C8 19.5 18 18.5 34 18.5 L82 18.5 C98 18.5 112 22 118 24 C112 26 98 29.5 82 29.5 L34 29.5 C18 29.5 8 28.5 8 24 Z" fill="url(#pf-jet-body)" stroke="#2f3b50" stroke-width="1.2" />
            {{-- canopy --}}
            <path d="M78 18.5 C84 12.5 94 14 100 20.5 L100 21 L78 21 Z" fill="#0b1b33" stroke="#2f3b50" stroke-width="1" />
            <path d="M82 18 C86 15.5 91 16 94 19" stroke="#7dd3fc" stroke-width="1.4" fill="none" stroke-linecap="round" opacity=".8" />
            {{-- intake and panel lines --}}
            <path d="M64 24 L74 24" stroke="#2f3b50" stroke-width="1.4" stroke-linecap="round" />
            <path d="M30 22 L30 27" stroke="#2f3b50" stroke-width="1" />
            {{-- roundel: green disc with a red centre --}}
            <circle cx="50" cy="24" r="3.8" fill="#00794a" />
            <circle cx="50" cy="24" r="1.9" fill="#d6192f" />
            {{-- near delta wing and tailplane --}}
            <path d="M76 26 L36 46 L28 46 L48 26 Z" fill="#7c8ca6" stroke="#2f3b50" stroke-width="1.2" />
            <path d="M26 27 L10 37 L6 37 L16 27 Z" fill="#7c8ca6" stroke="#2f3b50" stroke-width="1" />
            {{-- missile on the wingtip --}}
            <rect x="30" y="44.4" width="14" height="2.4" rx="1.2" fill="#e2e8f0" stroke="#2f3b50" stroke-width=".6" />
        </svg>
    </div>
</div>
