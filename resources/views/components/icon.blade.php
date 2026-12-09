@props([
    'name' => 'circle',
    'class' => 'h-4 w-4 shrink-0',
])

@php
    $icon = match ($name) {
        'home' => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6.5h-5V21H4a1 1 0 0 1-1-1z"/>',
        'penguin' => '<ellipse cx="7.4" cy="21" rx="2.4" ry="1.15" fill="#F98B2B" stroke="#161922" stroke-width="0.9"/><ellipse cx="16.6" cy="21" rx="2.4" ry="1.15" fill="#F98B2B" stroke="#161922" stroke-width="0.9"/><path d="M12 2.4c-4.2 0-6.8 2.6-6.8 6.4 0 .8.1 1.5.3 2.1-1.7 1.3-2.9 3.1-2.8 5 .1.9.8 1.3 1.7 1 .6-.2 1.1-.7 1.5-1.4.7 3.2 3 5.2 6.1 5.2s5.4-2 6.1-5.2c.4.7.9 1.2 1.5 1.4.9.3 1.6-.1 1.7-1 .1-1.9-1.1-3.7-2.8-5 .2-.6.3-1.3.3-2.1 0-3.8-2.6-6.4-6.8-6.4Z" fill="#2F3545" stroke="#161922" stroke-width="1.1" stroke-linejoin="round"/><path d="M12 6.9c-.8-.9-1.9-1.4-2.9-1.4-1.7 0-2.8 1.3-2.8 3 0 1.1.5 2 1.4 2.6-1.1 1.1-1.7 2.6-1.7 4.2 0 3.1 2.5 5 6 5s6-1.9 6-5c0-1.6-.6-3.1-1.7-4.2.9-.6 1.4-1.5 1.4-2.6 0-1.7-1.1-3-2.8-3-1 0-2.1.5-2.9 1.4Z" fill="#FFFFFF" stroke="none"/><ellipse cx="7.6" cy="10.2" rx="1.1" ry="0.65" fill="#FDA4AF" opacity="0.75" stroke="none"/><ellipse cx="16.4" cy="10.2" rx="1.1" ry="0.65" fill="#FDA4AF" opacity="0.75" stroke="none"/><circle cx="9.4" cy="8.5" r="1.15" fill="#161922" stroke="none"/><circle cx="14.6" cy="8.5" r="1.15" fill="#161922" stroke="none"/><circle cx="9.05" cy="8.1" r="0.35" fill="#FFFFFF" stroke="none"/><circle cx="14.25" cy="8.1" r="0.35" fill="#FFFFFF" stroke="none"/><ellipse cx="12" cy="9.9" rx="1.8" ry="1.15" fill="#F98B2B" stroke="#161922" stroke-width="0.8"/>',
        'dashboard', 'layout-grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'shopping-cart' => '<circle cx="8" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2.5 3.5h2.2l2.3 11.2a1.5 1.5 0 0 0 1.5 1.2h9.3a1.5 1.5 0 0 0 1.4-1.1L21 7.5H6"/>',
        'package' => '<path d="m12 2 8.5 4.8v10.4L12 22l-8.5-4.8V6.8L12 2Z"/><path d="M12 22V12"/><path d="M20.5 6.8 12 12 3.5 6.8"/><path d="m16.25 4.4-8.5 4.9"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'hourglass' => '<path d="M6 2h12"/><path d="M6 22h12"/><path d="M7 2v4.5a5 5 0 0 0 2 4l3 1.5-3 1.5a5 5 0 0 0-2 4V22"/><path d="M17 2v4.5a5 5 0 0 1-2 4l-3 1.5 3 1.5a5 5 0 0 1 2 4V22"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
        'shield' => '<path d="M12 2 4 5.5v6c0 5 3.4 9.2 8 10.5 4.6-1.3 8-5.5 8-10.5v-6L12 2Z"/><path d="m9 12 2 2 4-4"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.2 2.3 2.3 4.7-5"/>',
        'check' => '<path d="M5 12.5 9.5 17 19 7"/>',
        'x-circle' => '<circle cx="12" cy="12" r="9"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
        'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a13 13 0 0 1 0 18"/><path d="M12 3a13 13 0 0 0 0 18"/>',
        'map' => '<path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z"/><path d="M9 3v15"/><path d="M15 6v15"/>',
        'map-pin' => '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 1 1 13 0c0 5.4-6.5 11-6.5 11Z"/><circle cx="12" cy="10" r="2.2"/>',
        'crosshair' => '<circle cx="12" cy="12" r="7"/><path d="M12 2v3"/><path d="M12 19v3"/><path d="M2 12h3"/><path d="M19 12h3"/><circle cx="12" cy="12" r="2"/>',
        'alert-triangle' => '<path d="M10.3 3.9 1.8 18.2A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4.5"/><circle cx="12" cy="17" r=".8" fill="currentColor" stroke="none"/>',
        'layers' => '<path d="m12 3 9 4.5-9 4.5-9-4.5L12 3Z"/><path d="m3 12 9 4.5 9-4.5"/><path d="m3 16.5 9 4.5 9-4.5"/>',
        'bar-chart' => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>',
        'trending-up' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'coins', 'currency' => '<circle cx="9.5" cy="11.5" r="6"/><path d="M14.5 6.5a6 6 0 1 1 0 10"/><path d="M9.5 8.5v6"/><path d="M8 10h2.5a1.5 1.5 0 0 1 0 3H8"/>',
        'ship' => '<path d="M3 18c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0"/><path d="m4 15 1.5-5.5h13L20 15"/><path d="M7.5 9.5V5.5a1 1 0 0 1 1-1h7a1 1 0 0 1 1 1v4"/><path d="M12 4.5V2.5"/>',
        'truck' => '<path d="M1 4h12v11H1z"/><path d="M13 8h4l4 3.5V15h-8z"/><circle cx="5.5" cy="17.5" r="2.2"/><circle cx="17.5" cy="17.5" r="2.2"/>',
        'plane' => '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2a1 1 0 0 0-.9.3l-.9.9a.7.7 0 0 0 .2 1.1L10 12l-3.5 3.5-2.7-.5-.8.8 2.2 2 2 2.2.8-.8-.5-2.7L11 13l3.5 6.8a.7.7 0 0 0 1.1.2l.9-.9a1 1 0 0 0 .3-.9Z"/>',
        'satellite' => '<path d="M13 7 9 3 5 7l4 4"/><path d="m17 11 4 4-4 4-4-4"/><path d="m8 12 4 4 6-6-4-4-6 6Z"/><path d="m16 8 3-3"/><path d="M9 21a6 6 0 0 0-6-6"/>',
        'anchor' => '<circle cx="12" cy="5" r="2"/><path d="M12 7v14"/><path d="M5 13H3a9 9 0 0 0 18 0h-2"/>',
        'factory' => '<path d="M2 20V9l6 4V9l6 4V4h6v16H2Z"/><path d="M17 10h.01"/><path d="M17 14h.01"/><path d="M7 16h.01"/><path d="M12 16h.01"/>',
        'building' => '<rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M9 7h1"/><path d="M14 7h1"/><path d="M9 11h1"/><path d="M14 11h1"/><path d="M9 15h1"/><path d="M14 15h1"/><path d="M10 21v-3h4v3"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2A19.8 19.8 0 0 1 11.2 19a19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.4 2.1L8 9.9a16 16 0 0 0 6.1 6.1l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7A2 2 0 0 1 22 16.9Z"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 1 1 8 0v4"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.9 4.9 1.4 1.4"/><path d="m17.7 17.7 1.4 1.4"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m4.9 19.1 1.4-1.4"/><path d="m17.7 6.3 1.4-1.4"/>',
        'sparkles', 'galaxy' => '<path d="m12 3-1.6 4.4L6 9l4.4 1.6L12 15l1.6-4.4L18 9l-4.4-1.6L12 3Z"/><path d="M5 17l-.8 2.2L2 20l2.2.8L5 23l.8-2.2L8 20l-2.2-.8L5 17Z"/><path d="M19 14l-.7 1.8L16.5 16.5l1.8.7L19 19l.7-1.8 1.8-.7-1.8-.7L19 14Z"/>',
        'refresh-cw' => '<path d="M21 12a9 9 0 0 0-15.5-6.3L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 15.5 6.3L21 16"/><path d="M21 21v-5h-5"/>',
        'target' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'cloud-sun' => '<path d="M12 2v2"/><path d="m4.9 4.9 1.4 1.4"/><path d="M20 12h2"/><path d="m19.1 4.9-1.4 1.4"/><path d="M16 12a4 4 0 0 0-7.5-2"/><path d="M7 18h10a4 4 0 0 0 .6-7.9A5.5 5.5 0 0 0 7 10.5 3.7 3.7 0 0 0 7 18Z"/>',
        'cloud' => '<path d="M7 19h10a4 4 0 0 0 .6-7.9A5.5 5.5 0 0 0 7 11a4 4 0 0 0 0 8Z"/>',
        'cloud-fog' => '<path d="M7 16h10a4 4 0 0 0 .6-7.9A5.5 5.5 0 0 0 7 8a4 4 0 0 0 0 8Z"/><path d="M5 19h14"/><path d="M7 22h10"/>',
        'cloud-drizzle', 'cloud-rain' => '<path d="M7 16h10a4 4 0 0 0 .6-7.9A5.5 5.5 0 0 0 7 8a4 4 0 0 0 0 8Z"/><path d="M8 19v3"/><path d="M12 19v3"/><path d="M16 19v3"/>',
        'cloud-lightning' => '<path d="M7 16h10a4 4 0 0 0 .6-7.9A5.5 5.5 0 0 0 7 8a4 4 0 0 0 0 8Z"/><path d="m13 13-2 4h3l-2 4"/>',
        'thermometer' => '<path d="M14 14.8V5a2 2 0 1 0-4 0v9.8a4 4 0 1 0 4 0Z"/>',
        'wind' => '<path d="M17.7 7.7a2.5 2.5 0 1 1 1.8 4.3H2"/><path d="M9.6 4.6A2 2 0 1 1 11 8H2"/><path d="M12.6 19.4A2 2 0 1 0 14 16H2"/>',
        'newspaper' => '<path d="M4 4h13v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4Z"/><path d="M17 8h3v12a2 2 0 0 1-2 2"/><path d="M8 9h5v4H8z"/><path d="M8 16h6"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'message-square' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'flask' => '<path d="M9 3h6"/><path d="M10 3v5.5L4.8 18A2 2 0 0 0 6.5 21h11a2 2 0 0 0 1.7-3L14 8.5V3"/>',
        'eye' => '<path d="M2 12s3.8-7 10-7 10 7 10 7-3.8 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'mouse-pointer' => '<path d="m4 3 7 17 2.5-6.5L20 11 4 3Z"/>',
        'store' => '<path d="m3 9 1.5-5h15L21 9"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/>',
        'log-out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        default => '<circle cx="12" cy="12" r="9"/>',
    };
@endphp

<svg {{ $attributes->merge(['class' => $class]) }}
     viewBox="0 0 24 24"
     fill="none"
     stroke="currentColor"
     stroke-width="2"
     stroke-linecap="round"
     stroke-linejoin="round"
     aria-hidden="true">
    {!! $icon !!}
</svg>
