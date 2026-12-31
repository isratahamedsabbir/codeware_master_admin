{{-- One line icon by $name; an unknown name draws a check mark. --}}
@php
    $paths = [
        'email' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'address' => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.500C5 14.800 12 21 12 21Z"/><circle cx="12" cy="9.500" r="2.500"/>',
        'award' => '<circle cx="12" cy="9" r="5.500"/><path d="m8.500 13.500-1.500 7.500 5-3 5 3-1.500-7.500"/>',
        'sliders' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
        'layers' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12.500 9 5 9-5M3 17l9 5 9-5"/>',
        'nodes' => '<circle cx="5.500" cy="6" r="2.500"/><circle cx="18.500" cy="6" r="2.500"/><circle cx="12" cy="18" r="2.500"/><path d="M8 6h8M7 8l4 7.500M17 8l-4 7.500"/>',
        'screen' => '<rect x="4" y="5" width="16" height="11" rx="1.500"/><path d="M2 20h20M10 9l-2 1.500L10 12M14 9l2 1.500L14 12"/>',
        'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M3 12.500h18"/>',
    ];
@endphp
<svg viewBox="0 0 24 24" class="fill-none stroke-current" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] ?? '<path d="m5 12 5 5 9-10"/>' !!}</svg>
