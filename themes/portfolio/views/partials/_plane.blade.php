{{--
    A fighter jet that cruises around the home page, trailing a contrail, and says
    something when it passes over a section. Drawn as inline SVG (nothing to
    download), shaded in layers so it reads as metal: gradients on the airframe,
    two-tone camouflage, panel lines, a glass canopy, an intake, a nozzle and a
    layered afterburner. The landing gear only shows once it is coming in to land.
    Flown by bindPlane() in public/js/script.js. Only the jet's own body takes clicks,
    so it never blocks the page. With "reduce motion" on it stays parked in the corner.
--}}
<div class="pf-plane" data-pf-plane data-pf-jet="{{ \App\Support\SiteEditor::toggleOn('portfolio', 'jet') ? 1 : 0 }}" data-pf-rockets="{{ \App\Support\SiteEditor::toggleOn('portfolio', 'rockets') ? 1 : 0 }}" aria-hidden="true">
    <div class="pf-plane-bubble" data-pf-plane-bubble></div>
    <div class="pf-plane-turn" data-pf-plane-turn>
        <svg viewBox="0 0 170 60" width="128" height="45" role="img" focusable="false">
            <defs>
                <linearGradient id="pf-jet-body" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#c4cfdf" />
                    <stop offset=".45" stop-color="#8b9ab1" />
                    <stop offset="1" stop-color="#46536b" />
                </linearGradient>
                <linearGradient id="pf-jet-wing" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#b3c0d3" />
                    <stop offset="1" stop-color="#58667f" />
                </linearGradient>
                <linearGradient id="pf-jet-fin" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#8e9db6" />
                    <stop offset="1" stop-color="#55647d" />
                </linearGradient>
                <linearGradient id="pf-jet-canopy" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#7cc0ee" />
                    <stop offset=".55" stop-color="#1c3a63" />
                    <stop offset="1" stop-color="#07101f" />
                </linearGradient>
                <linearGradient id="pf-jet-nozzle" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#6b7488" />
                    <stop offset=".5" stop-color="#2a3142" />
                    <stop offset="1" stop-color="#171c28" />
                </linearGradient>
                <linearGradient id="pf-jet-flame-out" x1="1" y1="0" x2="0" y2="0">
                    <stop offset="0" stop-color="#ffd27a" />
                    <stop offset=".4" stop-color="#ff7a1a" />
                    <stop offset="1" stop-color="#ff3b1a" stop-opacity="0" />
                </linearGradient>
                <linearGradient id="pf-jet-flame-in" x1="1" y1="0" x2="0" y2="0">
                    <stop offset="0" stop-color="#ffffff" />
                    <stop offset=".5" stop-color="#bfe3ff" />
                    <stop offset="1" stop-color="#7cc0ff" stop-opacity="0" />
                </linearGradient>
                <radialGradient id="pf-jet-glow" cx=".5" cy=".5" r=".5">
                    <stop offset="0" stop-color="#ffb347" stop-opacity=".75" />
                    <stop offset="1" stop-color="#ff7a1a" stop-opacity="0" />
                </radialGradient>
                <clipPath id="pf-jet-clip">
                    <path d="M12 26.5 C20 24.4 40 22.8 62 22.5 C80 22.2 100 22.6 120 24 C140 25.6 154 27.8 162 30 C154 32.2 140 34.4 120 36.2 C100 37.8 80 38 60 37.2 C40 36.4 20 34.8 12 33.5 Z" />
                </clipPath>
            </defs>

            {{-- landing gear (only drawn once coming in to land) --}}
            <g class="pf-gear">
                <path d="M104 37 L104 56.5 M44 36.5 L44 56.5 M132 33.5 L132 55" stroke="#2a3142" stroke-width="2" stroke-linecap="round" />
                <circle cx="104" cy="57.4" r="2.5" fill="#171c28" /><circle cx="44" cy="57.4" r="2.5" fill="#171c28" /><circle cx="132" cy="56" r="2" fill="#171c28" />
            </g>

            {{-- afterburner: glow, outer plume, white-hot core --}}
            <g class="pf-jet-flame">
                <ellipse cx="4" cy="30" rx="20" ry="12" fill="url(#pf-jet-glow)" />
                <path d="M9 30 L-30 23.5 Q-16 30 -30 36.5 Z" fill="url(#pf-jet-flame-out)" />
                <path d="M9 30 L-12 27 Q-4 30 -12 33 Z" fill="url(#pf-jet-flame-in)" />
            </g>

            {{-- far wing and far tailplane (in shade, behind the body) --}}
            <path d="M98 26 L72 8.5 L61 8.5 L78 26 Z" fill="#444f66" />
            <path d="M31 25.5 L17 14.5 L12 14.5 L21 25.5 Z" fill="#444f66" />

            {{-- fin --}}
            <path d="M60 23.2 L37 1.5 L19 1.5 L29 23.2 Z" fill="url(#pf-jet-fin)" stroke="#2a3446" stroke-width="1" />
            <path d="M31 9 L38 9 L40.4 13 L33 13 Z" fill="#00794a" />
            <path d="M33 3 L39.5 22" stroke="#2a3446" stroke-width=".7" opacity=".6" />
            <circle class="pf-nav-light pf-nav-red" cx="19.8" cy="2" r="1.5" fill="#ff3b3b" />

            {{-- fuselage: base metal, camouflage patches, shading and highlights --}}
            <path d="M12 26.5 C20 24.4 40 22.8 62 22.5 C80 22.2 100 22.6 120 24 C140 25.6 154 27.8 162 30 C154 32.2 140 34.4 120 36.2 C100 37.8 80 38 60 37.2 C40 36.4 20 34.8 12 33.5 Z" fill="url(#pf-jet-body)" stroke="#2a3446" stroke-width="1.1" />
            <g clip-path="url(#pf-jet-clip)">
                <ellipse cx="56" cy="27" rx="22" ry="5.5" fill="#6c7a91" opacity=".55" />
                <ellipse cx="108" cy="27.5" rx="20" ry="4.6" fill="#7d8ba1" opacity=".5" />
                <ellipse cx="140" cy="29" rx="14" ry="3.4" fill="#a4b1c5" opacity=".45" />
                <ellipse cx="22" cy="29" rx="10" ry="4" fill="#5b6980" opacity=".5" />
                <rect x="0" y="33" width="170" height="6" fill="#1b2335" opacity=".28" />
            </g>
            <path d="M24 24.2 C52 22.9 96 22.9 122 24.9" stroke="#fff" stroke-width="1.1" opacity=".45" fill="none" stroke-linecap="round" />
            <g stroke="#2a3446" stroke-width=".6" opacity=".55" fill="none">
                <path d="M68 22.8 L68 37.4" /><path d="M118 24 L118 35.8" /><path d="M40 23.4 L40 36.2" /><path d="M16 30.2 L150 30.4" />
                <path d="M72 26 L96 26" /><path d="M126 27.6 L148 28.4" />
            </g>

            {{-- intake under the cockpit --}}
            <path d="M84 33 C93 32 103 32 110 33.4 L110 38.4 C103 39.4 93 39.4 84 38.4 Z" fill="#141a28" stroke="#2a3446" stroke-width=".8" />
            <path d="M86 35 L108 35.2" stroke="#3a4560" stroke-width=".8" />

            {{-- canopy --}}
            <path d="M92 22.6 C98 14 115 14.2 126 24 Z" fill="url(#pf-jet-canopy)" stroke="#2a3446" stroke-width="1" />
            <path d="M96 21 C101 16.6 110 16.2 118 21" stroke="#fff" stroke-width="1.3" opacity=".7" fill="none" stroke-linecap="round" />
            <path d="M108 15.4 L108.6 23.6" stroke="#2a3446" stroke-width="1" />

            {{-- roundel: green disc, red centre --}}
            <circle cx="50" cy="29.6" r="4.4" fill="#00794a" stroke="#0a3d2a" stroke-width=".5" />
            <circle cx="50" cy="29.6" r="2.2" fill="#d6192f" />

            {{-- nose probe --}}
            <path d="M162 30 L171 30" stroke="#cbd5e1" stroke-width="1.2" stroke-linecap="round" />

            {{-- nozzle --}}
            <path d="M6 26 L16 25.4 L16 34.6 L6 34 Q3.6 30 6 26 Z" fill="url(#pf-jet-nozzle)" stroke="#171c28" stroke-width=".8" />
            <path d="M9.4 25.8 L9.4 34.2 M12.6 25.5 L12.6 34.5" stroke="#4b5568" stroke-width=".7" />
            <ellipse cx="5.6" cy="30" rx="1.6" ry="3.6" fill="#ff9a3c" />

            {{-- near tailplane --}}
            <path d="M36 33.4 L15 45.5 L9 45.5 L22 33.4 Z" fill="url(#pf-jet-wing)" stroke="#2a3446" stroke-width="1" />

            {{-- near wing: delta, leading-edge highlight, flaps, roundel, missile --}}
            <path d="M106 33 L53 56 L38 56 L68 33 Z" fill="url(#pf-jet-wing)" stroke="#2a3446" stroke-width="1.1" />
            <path d="M106 33 L53 56" stroke="#fff" stroke-width="1" opacity=".55" />
            <path d="M64 52.4 L78 36 M52 55 L68 40" stroke="#2a3446" stroke-width=".7" opacity=".55" />
            <ellipse cx="72" cy="46.5" rx="3.4" ry="1.9" fill="#00794a" /><ellipse cx="72" cy="46.5" rx="1.7" ry=".95" fill="#d6192f" />
            <path d="M38 56.6 L58 56.6 L62 57.7 L58 58.8 L38 58.8 Z" fill="#eef2f7" stroke="#2a3446" stroke-width=".6" />
            <path d="M58 56.6 L62 57.7 L58 58.8 Z" fill="#d6192f" />
            <circle class="pf-nav-light pf-nav-green" cx="39" cy="55.6" r="1.3" fill="#35e07a" />
        </svg>
    </div>
</div>
