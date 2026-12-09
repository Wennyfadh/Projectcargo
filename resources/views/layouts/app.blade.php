<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light only">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('messages.app_title')) · {{ __('messages.app_subtitle') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: { 700: '#8C1D3A', 800: '#73132B', 900: '#5B0E20', 950: '#430917' },
                        ocean: { 500: '#9A213F', 600: '#7D1530', 700: '#5B0E20' },
                        gold: { 300: '#DFC57B', 400: '#C9A24B', 500: '#B8963E', 600: '#95772E' }
                    },
                    animation: {
                        'marquee': 'marquee 38s linear infinite',
                    },
                    keyframes: {
                        marquee: {
                            '0%': { transform: 'translateX(0%)' },
                            '100%': { transform: 'translateX(-50%)' },
                        }
                    }
                }
            }
        };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    @stack('head')
    <script>
        window.ctSvgIcon = function(name, className = 'w-4 h-4 shrink-0') {
            const paths = {
                'home': '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6.5h-5V21H4a1 1 0 0 1-1-1z"/>',
                'penguin': '<ellipse cx="7.4" cy="21" rx="2.4" ry="1.15" fill="#F98B2B" stroke="#161922" stroke-width="0.9"/><ellipse cx="16.6" cy="21" rx="2.4" ry="1.15" fill="#F98B2B" stroke="#161922" stroke-width="0.9"/><path d="M12 2.4c-4.2 0-6.8 2.6-6.8 6.4 0 .8.1 1.5.3 2.1-1.7 1.3-2.9 3.1-2.8 5 .1.9.8 1.3 1.7 1 .6-.2 1.1-.7 1.5-1.4.7 3.2 3 5.2 6.1 5.2s5.4-2 6.1-5.2c.4.7.9 1.2 1.5 1.4.9.3 1.6-.1 1.7-1 .1-1.9-1.1-3.7-2.8-5 .2-.6.3-1.3.3-2.1 0-3.8-2.6-6.4-6.8-6.4Z" fill="#2F3545" stroke="#161922" stroke-width="1.1" stroke-linejoin="round"/><path d="M12 6.9c-.8-.9-1.9-1.4-2.9-1.4-1.7 0-2.8 1.3-2.8 3 0 1.1.5 2 1.4 2.6-1.1 1.1-1.7 2.6-1.7 4.2 0 3.1 2.5 5 6 5s6-1.9 6-5c0-1.6-.6-3.1-1.7-4.2.9-.6 1.4-1.5 1.4-2.6 0-1.7-1.1-3-2.8-3-1 0-2.1.5-2.9 1.4Z" fill="#FFFFFF" stroke="none"/><ellipse cx="7.6" cy="10.2" rx="1.1" ry="0.65" fill="#FDA4AF" opacity="0.75" stroke="none"/><ellipse cx="16.4" cy="10.2" rx="1.1" ry="0.65" fill="#FDA4AF" opacity="0.75" stroke="none"/><circle cx="9.4" cy="8.5" r="1.15" fill="#161922" stroke="none"/><circle cx="14.6" cy="8.5" r="1.15" fill="#161922" stroke="none"/><circle cx="9.05" cy="8.1" r="0.35" fill="#FFFFFF" stroke="none"/><circle cx="14.25" cy="8.1" r="0.35" fill="#FFFFFF" stroke="none"/><ellipse cx="12" cy="9.9" rx="1.8" ry="1.15" fill="#F98B2B" stroke="#161922" stroke-width="0.8"/>',
                'dashboard': '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
                'shopping-cart': '<circle cx="8" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2.5 3.5h2.2l2.3 11.2a1.5 1.5 0 0 0 1.5 1.2h9.3a1.5 1.5 0 0 0 1.4-1.1L21 7.5H6"/>',
                'package': '<path d="m12 2 8.5 4.8v10.4L12 22l-8.5-4.8V6.8L12 2Z"/><path d="M12 22V12"/><path d="M20.5 6.8 12 12 3.5 6.8"/><path d="m16.25 4.4-8.5 4.9"/>',
                'clock': '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
                'user': '<circle cx="12" cy="8" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
                'shield': '<path d="M12 2 4 5.5v6c0 5 3.4 9.2 8 10.5 4.6-1.3 8-5.5 8-10.5v-6L12 2Z"/><path d="m9 12 2 2 4-4"/>',
                'check-circle': '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.2 2.3 2.3 4.7-5"/>',
                'check': '<path d="M5 12.5 9.5 17 19 7"/>',
                'x': '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
                'globe': '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a13 13 0 0 1 0 18"/><path d="M12 3a13 13 0 0 0 0 18"/>',
                'map': '<path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z"/><path d="M9 3v15"/><path d="M15 6v15"/>',
                'map-pin': '<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 1 1 13 0c0 5.4-6.5 11-6.5 11Z"/><circle cx="12" cy="10" r="2.2"/>',
                'crosshair': '<circle cx="12" cy="12" r="7"/><path d="M12 2v3"/><path d="M12 19v3"/><path d="M2 12h3"/><path d="M19 12h3"/><circle cx="12" cy="12" r="2"/>',
                'ship': '<path d="M3 18c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0"/><path d="m4 15 1.5-5.5h13L20 15"/><path d="M7.5 9.5V5.5a1 1 0 0 1 1-1h7a1 1 0 0 1 1 1v4"/><path d="M12 4.5V2.5"/>',
                'truck': '<path d="M1 4h12v11H1z"/><path d="M13 8h4l4 3.5V15h-8z"/><circle cx="5.5" cy="17.5" r="2.2"/><circle cx="17.5" cy="17.5" r="2.2"/>',
                'plane': '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2a1 1 0 0 0-.9.3l-.9.9a.7.7 0 0 0 .2 1.1L10 12l-3.5 3.5-2.7-.5-.8.8 2.2 2 2 2.2.8-.8-.5-2.7L11 13l3.5 6.8a.7.7 0 0 0 1.1.2l.9-.9a1 1 0 0 0 .3-.9Z"/>',
                'anchor': '<circle cx="12" cy="5" r="2"/><path d="M12 7v14"/><path d="M5 13H3a9 9 0 0 0 18 0h-2"/>',
                'factory': '<path d="M2 20V9l6 4V9l6 4V4h6v16H2Z"/><path d="M17 10h.01"/><path d="M17 14h.01"/>',
                'store': '<path d="m3 9 1.5-5h15L21 9"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/>',
                'sun': '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.9 4.9 1.4 1.4"/><path d="m17.7 17.7 1.4 1.4"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m4.9 19.1 1.4-1.4"/><path d="m17.7 6.3 1.4-1.4"/>',
                'sparkles': '<path d="m12 3-1.6 4.4L6 9l4.4 1.6L12 15l1.6-4.4L18 9l-4.4-1.6L12 3Z"/><path d="M5 17l-.8 2.2L2 20l2.2.8L5 23l.8-2.2L8 20l-2.2-.8L5 17Z"/>',
                'cloud-sun': '<path d="M12 2v2"/><path d="m4.9 4.9 1.4 1.4"/><path d="M20 12h2"/><path d="m19.1 4.9-1.4 1.4"/><path d="M16 12a4 4 0 0 0-7.5-2"/><path d="M7 18h10a4 4 0 0 0 .6-7.9A5.5 5.5 0 0 0 7 10.5 3.7 3.7 0 0 0 7 18Z"/>',
                'cloud': '<path d="M7 19h10a4 4 0 0 0 .6-7.9A5.5 5.5 0 0 0 7 11a4 4 0 0 0 0 8Z"/>',
                'cloud-fog': '<path d="M7 16h10a4 4 0 0 0 .6-7.9A5.5 5.5 0 0 0 7 8a4 4 0 0 0 0 8Z"/><path d="M5 19h14"/>',
                'cloud-drizzle': '<path d="M7 16h10a4 4 0 0 0 .6-7.9A5.5 5.5 0 0 0 7 8a4 4 0 0 0 0 8Z"/><path d="M8 19v3"/><path d="M12 19v3"/><path d="M16 19v3"/>',
                'cloud-rain': '<path d="M7 16h10a4 4 0 0 0 .6-7.9A5.5 5.5 0 0 0 7 8a4 4 0 0 0 0 8Z"/><path d="M8 19v3"/><path d="M12 19v3"/><path d="M16 19v3"/>',
                'cloud-lightning': '<path d="M7 16h10a4 4 0 0 0 .6-7.9A5.5 5.5 0 0 0 7 8a4 4 0 0 0 0 8Z"/><path d="m13 13-2 4h3l-2 4"/>',
                'refresh-cw': '<path d="M21 12a9 9 0 0 0-15.5-6.3L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 15.5 6.3L21 16"/><path d="M21 21v-5h-5"/>'
            };
            const d = paths[name] || '<circle cx="12" cy="12" r="9"/>';
            return `<svg class="${className}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`;
        };
    </script>
    <style>
        body { font-family: 'DM Sans', sans-serif; }
        .font-mono-numbers { font-family: 'JetBrains Mono', monospace; font-variant-numeric: tabular-nums; }
        .nav-link { transition: background-color .15s, color .15s; }
        .nav-link:hover { background: rgba(255,255,255,.10); color: white; }
        .nav-link.active { background: #73132B; color: #FFFFFF; box-shadow: inset 3px 0 #C9A24B; }
        .leaflet-container { z-index: 0; }

        /* Ticker styling with pause on hover */
        .marquee-track {
            display: inline-flex;
            white-space: nowrap;
            will-change: transform;
        }
        .marquee-container:hover .marquee-track {
            animation-play-state: paused !important;
        }

        /* Global Galaxy & 3D Globe Mode */
        body {
            transition: background-color 560ms cubic-bezier(0.22, 1, 0.36, 1),
                        color 560ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        /* Synchronize smooth color/surface cross-fade across all UI cards, bars & inputs during theme toggle */
        body.theme-transitioning,
        body.theme-transitioning header,
        body.theme-transitioning aside,
        body.theme-transitioning footer,
        body.theme-transitioning main,
        body.theme-transitioning section,
        body.theme-transitioning article,
        body.theme-transitioning nav,
        body.theme-transitioning div:not(.ct-map-layer):not(.marquee-track):not(.leaflet-pane):not(.leaflet-tile-pane):not(.leaflet-marker-pane):not(.leaflet-overlay-pane):not(.leaflet-map-pane),
        body.theme-transitioning table,
        body.theme-transitioning thead,
        body.theme-transitioning tbody,
        body.theme-transitioning tr,
        body.theme-transitioning th,
        body.theme-transitioning td,
        body.theme-transitioning input,
        body.theme-transitioning select,
        body.theme-transitioning textarea,
        body.theme-transitioning button,
        body.theme-transitioning a,
        body.theme-transitioning h1,
        body.theme-transitioning h2,
        body.theme-transitioning h3,
        body.theme-transitioning h4,
        body.theme-transitioning p,
        body.theme-transitioning span:not(.animate-ping),
        body.theme-transitioning label,
        body.theme-transitioning li {
            transition-property: background-color, color, border-color, box-shadow, opacity !important;
            transition-duration: 560ms !important;
            transition-timing-function: cubic-bezier(0.22, 1, 0.36, 1) !important;
        }

        body.theme-galaxy {
            background-color: #020611 !important;
            color: #e2e8f0 !important;
        }

        #global-galaxy-bg-layer {
            position: fixed;
            inset: 0;
            z-index: 0;
            opacity: 0;
            visibility: hidden;
            transform: scale(1.03);
            pointer-events: none;
            will-change: opacity, transform;
            transition: opacity 600ms cubic-bezier(0.22, 1, 0.36, 1),
                        transform 700ms cubic-bezier(0.22, 1, 0.36, 1),
                        visibility 600ms cubic-bezier(0.22, 1, 0.36, 1);
            background:
                radial-gradient(circle at 42% 45%, rgba(140, 29, 58, 0.30) 0%, rgba(91, 14, 32, 0.24) 42%, rgba(2, 6, 17, 0.96) 78%),
                radial-gradient(circle at 85% 15%, rgba(184, 150, 62, 0.08) 0%, transparent 45%),
                #020611;
            overflow: hidden;
        }

        body.theme-galaxy #global-galaxy-bg-layer {
            opacity: 1;
            visibility: visible;
            transform: scale(1);
        }

        #global-galaxy-globe {
            opacity: 0;
            transition: opacity 650ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        #global-galaxy-globe.is-ready {
            opacity: 0.9;
        }

        #global-theme-icon {
            display: inline-block;
            transition: transform 420ms cubic-bezier(0.22, 1, 0.36, 1), opacity 280ms ease;
        }

        body.theme-transitioning #global-theme-icon {
            transform: rotate(180deg) scale(1.12);
        }

        body.theme-galaxy aside {
            background: rgba(4, 10, 24, 0.86) !important;
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border-right: 1px solid rgba(56, 189, 248, 0.18);
        }

        body.theme-galaxy footer {
            background: rgba(4, 10, 24, 0.88) !important;
            border-top-color: rgba(56, 189, 248, 0.25) !important;
        }

        body.theme-galaxy header {
            background: rgba(6, 14, 30, 0.82) !important;
            border-bottom-color: rgba(56, 189, 248, 0.22) !important;
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }

        body.theme-galaxy header h1 {
            color: #ffffff !important;
        }

        body.theme-galaxy header .text-slate-700 {
            color: #e2e8f0 !important;
        }

        body.theme-galaxy header #btnLangDropdown,
        body.theme-galaxy header #btn-global-theme-toggle,
        body.theme-galaxy header #btn-global-theme-toggle:hover,
        body.theme-galaxy header #btn-global-theme-toggle:focus {
            background-color: rgba(15, 23, 42, 0.9) !important;
            border-color: rgba(56, 189, 248, 0.4) !important;
            color: #e0f2fe !important;
        }

        body.theme-galaxy header #langDropdownMenu {
            background-color: rgba(7, 15, 30, 0.96) !important;
            border-color: rgba(56, 189, 248, 0.3) !important;
            color: #e2e8f0 !important;
        }

        body.theme-galaxy header #langDropdownMenu a {
            color: #cbd5e1 !important;
        }

        body.theme-galaxy header #langDropdownMenu a:hover {
            background-color: rgba(14, 116, 144, 0.35) !important;
            color: #ffffff !important;
        }

        body.theme-galaxy .bg-white,
        body.theme-galaxy .bg-white\/90,
        body.theme-galaxy .bg-white\/95 {
            background-color: rgba(8, 17, 34, 0.78) !important;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        body.theme-galaxy .bg-slate-50,
        body.theme-galaxy .bg-slate-50\/60,
        body.theme-galaxy .bg-slate-50\/70,
        body.theme-galaxy .bg-slate-50\/80,
        body.theme-galaxy .bg-slate-50\/90,
        body.theme-galaxy .bg-slate-100,
        body.theme-galaxy .bg-slate-200 {
            background-color: rgba(15, 23, 42, 0.7) !important;
        }

        body.theme-galaxy .bg-amber-50,
        body.theme-galaxy .bg-emerald-50,
        body.theme-galaxy .bg-rose-50,
        body.theme-galaxy .bg-sky-50,
        body.theme-galaxy .bg-cyan-50 {
            background-color: rgba(15, 23, 42, 0.74) !important;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
        }

        body.theme-galaxy .text-amber-800,
        body.theme-galaxy .text-amber-700 { color: #fcd34d !important; }
        body.theme-galaxy .text-emerald-800,
        body.theme-galaxy .text-emerald-700 { color: #6ee7b7 !important; }
        body.theme-galaxy .text-rose-800,
        body.theme-galaxy .text-rose-700 { color: #fda4af !important; }
        body.theme-galaxy .text-sky-800,
        body.theme-galaxy .text-sky-700 { color: #7dd3fc !important; }
        body.theme-galaxy .text-ocean-700,
        body.theme-galaxy .text-ocean-600 { color: #38bdf8 !important; }

        body.theme-galaxy .border-slate-200,
        body.theme-galaxy .border-slate-100,
        body.theme-galaxy .divide-slate-100 > :not([hidden]) ~ :not([hidden]) {
            border-color: rgba(56, 189, 248, 0.18) !important;
        }

        body.theme-galaxy .text-slate-900,
        body.theme-galaxy .text-navy-900,
        body.theme-galaxy .text-slate-800 {
            color: #f8fafc !important;
        }

        body.theme-galaxy .bg-navy-900,
        body.theme-galaxy .bg-ocean-600 {
            color: #ffffff !important;
        }

        body.theme-galaxy .text-slate-700,
        body.theme-galaxy .text-slate-600 {
            color: #cbd5e1 !important;
        }

        body.theme-galaxy .text-slate-500,
        body.theme-galaxy .text-slate-400 {
            color: #94a3b8 !important;
        }

        body.theme-galaxy input:not([type="checkbox"]):not([type="radio"]),
        body.theme-galaxy select,
        body.theme-galaxy textarea {
            background-color: rgba(15, 23, 42, 0.82) !important;
            border-color: rgba(56, 189, 248, 0.28) !important;
            color: #f8fafc !important;
        }

        :root {
            color-scheme: light only;
        }

        html, body {
            overflow-x: clip;
            max-width: 100%;
        }

        /* Prevent mobile browser Force Dark Mode from inverting the Jenyago penguin logo */
        aside a span.rounded-xl,
        aside a span.rounded-xl svg {
            forced-color-adjust: none;
        }

        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        @media (max-width: 639px) {
            .leaflet-popup-content-wrapper {
                max-width: calc(100vw - 3rem) !important;
            }
            .leaflet-popup-content {
                max-width: calc(100vw - 4.5rem) !important;
                margin: 10px 12px !important;
            }
        }

        /* Mobile Slide-Over Navigation Drawer */
        #mobileNavBackdrop {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 280ms cubic-bezier(0.22, 1, 0.36, 1), visibility 280ms;
        }
        #mobileNavBackdrop.is-open {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }
        #mobileNavDrawer {
            transform: translateX(-100%);
            transition: transform 320ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        #mobileNavDrawer.is-open {
            transform: translateX(0);
        }

        body.theme-galaxy #mobileNavDrawer {
            background: rgba(4, 10, 24, 0.96) !important;
            border-right: 1px solid rgba(56, 189, 248, 0.25) !important;
        }

        body.theme-galaxy header #btnMobileMenu {
            background-color: rgba(15, 23, 42, 0.9) !important;
            border-color: rgba(56, 189, 248, 0.4) !important;
            color: #e0f2fe !important;
        }

        body.theme-galaxy tr:hover {
            background-color: rgba(14, 116, 144, 0.16) !important;
        }
    </style>
</head>
<body class="min-h-screen bg-[#FAF8F8] text-[#2A2A2A] antialiased selection:bg-[#7D1530] selection:text-white">
    <!-- Global Fullscreen 3D Globe & Galaxy Background Layer -->
    <div id="global-galaxy-bg-layer" aria-hidden="true">
        <canvas id="global-galaxy-stars" class="absolute inset-0 h-full w-full"></canvas>
        <div id="global-galaxy-globe" class="absolute inset-0 h-full w-full"></div>
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-[#020611]/70 via-transparent to-[#020611]/75"></div>
    </div>

    <div class="relative z-10 min-h-screen lg:flex">
        <!-- Desktop Sidebar Navigation (Burgundy 30% + Muted Gold Accent) -->
        <aside class="hidden lg:flex lg:fixed lg:inset-y-0 lg:w-56 flex-col bg-navy-900 text-rose-100/90 border-r border-[#C9A24B]/25 z-30">
            <a href="{{ route(auth()->user()->homeRouteName()) }}" class="flex h-16 items-center gap-3 border-b border-[#C9A24B]/25 px-5 text-lg font-bold text-white">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-[#FFFDF9] to-[#F3E6E8] text-[#430917] shadow-md ring-1 ring-[#C9A24B]">
                    <x-icon name="penguin" class="h-6 w-6" />
                </span>
                <span class="tracking-tight">Jenyago</span>
            </a>
            <nav class="flex flex-1 flex-col gap-1 overflow-y-auto p-3">
                @php
                    $pendingOrderCount = (auth()->user()->isAdmin() || auth()->user()->isOperator())
                        ? \App\Models\CustomerOrder::where('status', \App\Models\CustomerOrder::STATUS_PENDING_REVIEW)->count()
                        : 0;

                    if (auth()->user()->isCustomer()) {
                        $navigation = [
                            ['route' => 'customer.portal', 'label' => __('messages.nav.customer_portal'), 'icon' => 'home', 'badge' => 0],
                            ['route' => 'customer.orders.create', 'label' => __('messages.nav.customer_create_order'), 'icon' => 'shopping-cart', 'badge' => 0],
                            ['route' => 'customer.orders.index', 'label' => __('messages.nav.customer_orders'), 'icon' => 'package', 'badge' => 0],
                            ['route' => 'timeline.index', 'label' => __('messages.nav.customer_timeline'), 'icon' => 'clock', 'badge' => 0],
                            ['route' => 'customer.profile', 'label' => __('messages.nav.customer_profile'), 'icon' => 'user', 'badge' => 0],
                        ];
                    } else {
                        $allInternalNav = [
                            ['route' => 'dashboard', 'label' => __('messages.nav.dashboard'), 'icon' => 'dashboard', 'roles' => ['admin', 'operator'], 'badge' => 0],
                            ['route' => 'orders.screening.index', 'label' => __('messages.nav.order_screening'), 'icon' => 'check-circle', 'roles' => ['admin', 'operator'], 'badge' => $pendingOrderCount],
                            ['route' => 'shipments.index', 'label' => __('messages.nav.shipments'), 'icon' => 'package', 'roles' => ['admin', 'operator'], 'badge' => 0],
                            ['route' => 'currency.index', 'label' => __('messages.nav.currency'), 'icon' => 'coins', 'roles' => ['admin', 'operator'], 'badge' => 0],
                            ['route' => 'tracking.index', 'label' => __('messages.nav.tracking'), 'icon' => 'crosshair', 'roles' => ['admin', 'operator'], 'badge' => 0],
                            ['route' => 'timeline.index', 'label' => __('messages.nav.timeline'), 'icon' => 'clock', 'roles' => ['admin', 'operator'], 'badge' => 0],
                            ['route' => 'exceptions.index', 'label' => __('messages.nav.exceptions'), 'icon' => 'alert-triangle', 'roles' => ['admin', 'operator'], 'badge' => 0],
                            ['route' => 'carriers.index', 'label' => __('messages.nav.carriers'), 'icon' => 'layers', 'roles' => ['admin', 'operator'], 'badge' => 0],
                            ['route' => 'reports.index', 'label' => __('messages.nav.reports'), 'icon' => 'bar-chart', 'roles' => ['admin', 'operator'], 'badge' => 0],
                            ['route' => 'admin.oversight', 'label' => __('messages.nav.admin_oversight'), 'icon' => 'shield', 'roles' => ['admin'], 'badge' => 0],
                        ];
                        $navigation = array_filter($allInternalNav, fn ($item) => in_array(auth()->user()->role, $item['roles'], true));
                    }
                @endphp
                @foreach($navigation as $item)
                    <a href="{{ route($item['route']) }}"
                       class="nav-link flex shrink-0 items-center justify-between gap-2 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs($item['route']) || ($item['route'] === 'tracking.index' && request()->routeIs('tracking.show')) || ($item['route'] === 'timeline.index' && request()->routeIs('timeline.show')) ? 'active' : '' }}">
                        <span class="flex items-center gap-3">
                            <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0" />
                            <span>{{ $item['label'] }}</span>
                        </span>
                        @if(($item['badge'] ?? 0) > 0)
                            <span class="rounded-full bg-[#C9A24B] px-1.5 py-0.5 text-[10px] font-black text-[#430917]">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
            <div class="border-t border-white/10 p-4">
                <div class="mb-1 truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</div>
                <div class="mb-3 text-xs capitalize text-slate-400">{{ __('messages.roles.' . auth()->user()->role) ?? str_replace('_', ' ', auth()->user()->role) }}</div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-300 transition hover:bg-white/10 hover:text-white cursor-pointer">
                        <x-icon name="log-out" class="h-3.5 w-3.5 shrink-0" />
                        <span>{{ __('messages.nav.logout') }}</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Mobile Slide-Over Navigation Drawer & Backdrop (Highest Stacking Layer above Maps/Modals) -->
        <div id="mobileNavBackdrop" onclick="closeMobileMenu()" class="lg:hidden fixed inset-0 z-[9990] bg-slate-950/60 backdrop-blur-xs" aria-hidden="true"></div>
        <aside id="mobileNavDrawer" class="lg:hidden fixed inset-y-0 left-0 z-[9999] flex w-72 max-w-[85vw] flex-col bg-navy-900 text-rose-100/90 border-r border-[#C9A24B]/30 shadow-2xl" aria-label="Mobile Navigation">
            <div class="flex h-16 shrink-0 items-center justify-between border-b border-[#C9A24B]/25 px-4">
                <a href="{{ route(auth()->user()->homeRouteName()) }}" onclick="closeMobileMenu()" class="flex items-center gap-2.5 text-lg font-bold text-white">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-[#FFFDF9] to-[#F3E6E8] text-[#430917] shadow-md ring-1 ring-[#C9A24B]">
                        <x-icon name="penguin" class="h-6 w-6" />
                    </span>
                    <span class="tracking-tight">Jenyago</span>
                </a>
                <button type="button" id="btnCloseMobileMenu" onclick="closeMobileMenu()" aria-label="Tutup Menu"
                        class="grid h-9 w-9 place-items-center rounded-xl border border-white/15 bg-white/10 text-white hover:bg-white/20 transition cursor-pointer">
                    <x-icon name="x" class="h-4 w-4" />
                </button>
            </div>

            @if(!auth()->user()->isCustomer())
                <form action="{{ route('shipments.index') }}" method="GET" class="border-b border-white/10 p-3">
                    <div class="relative">
                        <input name="search" value="{{ request('search') }}" placeholder="{{ __('messages.nav.search_placeholder') }}"
                               class="w-full rounded-xl border border-white/15 bg-navy-950/80 px-3.5 py-2.5 pl-9 text-xs text-white placeholder-rose-200/60 outline-none focus:border-[#C9A24B]">
                        <span class="pointer-events-none absolute left-3 top-2.5 text-[#DFC57B]"><x-icon name="search" class="h-4 w-4" /></span>
                    </div>
                </form>
            @endif

            <nav class="flex-1 space-y-1 overflow-y-auto p-3">
                @foreach($navigation as $item)
                    <a href="{{ route($item['route']) }}" onclick="closeMobileMenu()"
                       class="nav-link flex min-h-[44px] items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-sm font-medium {{ request()->routeIs($item['route']) || ($item['route'] === 'tracking.index' && request()->routeIs('tracking.show')) || ($item['route'] === 'timeline.index' && request()->routeIs('timeline.show')) ? 'active' : '' }}">
                        <span class="flex items-center gap-3">
                            <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0" />
                            <span>{{ $item['label'] }}</span>
                        </span>
                        @if(($item['badge'] ?? 0) > 0)
                            <span class="rounded-full bg-[#C9A24B] px-2 py-0.5 text-[10px] font-black text-[#430917]">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="shrink-0 border-t border-white/10 bg-navy-950/40 p-4">
                <div class="mb-0.5 truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</div>
                <div class="mb-3 text-xs capitalize text-[#DFC57B]">{{ __('messages.roles.' . auth()->user()->role) ?? str_replace('_', ' ', auth()->user()->role) }}</div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-xl border border-white/15 bg-white/10 px-3.5 py-2.5 text-left text-xs font-semibold text-white transition hover:bg-white/20 cursor-pointer">
                        <x-icon name="log-out" class="h-3.5 w-3.5 shrink-0" />
                        <span>{{ __('messages.nav.logout') }}</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="min-w-0 flex-1 lg:ml-56 flex flex-col overflow-x-clip">
            <!-- 1. LIVE RUNNING TEXT MARQUEE TICKER (WAKTU, SUHU, KURS, SUKU BUNGA, BERITA) -->
            <div class="bg-navy-950 border-b border-navy-800 text-slate-300 text-xs shadow-sm sticky top-0 z-20 overflow-hidden">
                <div class="flex items-center h-10 px-2 sm:px-3 md:px-5">
                    <!-- Left Badge -->
                    <div class="shrink-0 flex items-center gap-1.5 sm:gap-2 pr-2 sm:pr-3 md:pr-4 border-r border-navy-800 z-10 bg-navy-950">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500"></span>
                        </span>
                        <span class="font-bold text-[10px] sm:text-[11px] uppercase tracking-wider text-white hidden sm:inline">{{ __('messages.topbar.live_feed') }}</span>
                        <span class="text-[9px] sm:text-[10px] font-mono text-[#DFC57B] font-bold bg-navy-900 border border-[#C9A24B]/40 px-1.5 py-0.5 rounded hidden xs:inline sm:inline">{{ __('messages.topbar.mayora_ops') }}</span>
                    </div>

                    <!-- Marquee Ticker Track (Infinite Smooth Loop) -->
                    <div class="marquee-container flex-1 overflow-hidden relative cursor-default select-none py-1">
                        <div class="marquee-track animate-marquee items-center gap-8 text-[11px]">
                            <!-- Content Group 1 -->
                            <div class="inline-flex items-center gap-6">
                                <!-- A. Real-Time World Clocks -->
                                <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px] inline-flex items-center gap-1">
                                    <x-icon name="clock" class="h-3 w-3 text-[#DFC57B]" /> {{ __('messages.ticker.world_clocks') }}:
                                </span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">ID</span> JKT <strong id="clock-jkt" class="text-white">--:--:-- WIB</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">GB</span> LON <strong id="clock-lon" class="text-white">--:--:-- GMT</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">US</span> NYC <strong id="clock-nyc" class="text-white">--:--:-- EST</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">AE</span> DXB <strong id="clock-dxb" class="text-white">--:--:-- GST</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">CN</span> SHA <strong id="clock-sha" class="text-white">--:--:-- CST</strong></span>

                                <span class="text-slate-600">|</span>

                                <!-- B. Real-Time Exchange Rates -->
                                <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px] inline-flex items-center gap-1">
                                    <x-icon name="coins" class="h-3 w-3 text-[#DFC57B]" /> {{ __('messages.ticker.fx_rates') }}:
                                </span>
                                @if(!empty($marketTelemetry['fx']['pairs']))
                                    @foreach($marketTelemetry['fx']['pairs'] as $pair)
                                        <span class="inline-flex items-center gap-1 font-mono-numbers">
                                            <span class="text-slate-400">{{ $pair['pair'] }}</span>
                                            <strong class="text-white">{{ $pair['formatted'] }}</strong>
                                            <span class="{{ $pair['direction'] === 'up' ? 'text-emerald-400' : 'text-rose-400' }} text-[10px] font-bold">
                                                {{ $pair['direction'] === 'up' ? '+' : '-' }} {{ str_replace(['+', '-'], '', $pair['change']) }}
                                            </span>
                                        </span>
                                    @endforeach
                                @else
                                    <span class="font-mono-numbers">USD/IDR <strong class="text-white">Rp 15.845</strong> <span class="text-emerald-400 text-[10px]">+0.15%</span></span>
                                    <span class="font-mono-numbers">EUR/IDR <strong class="text-white">Rp 17.230</strong> <span class="text-rose-400 text-[10px]">-0.08%</span></span>
                                    <span class="font-mono-numbers">CNY/IDR <strong class="text-white">Rp 2.185</strong> <span class="text-emerald-400 text-[10px]">+0.05%</span></span>
                                    <span class="font-mono-numbers">SAR/IDR <strong class="text-white">Rp 4.225</strong></span>
                                @endif

                                <span class="text-slate-600">|</span>

                                <!-- C. Central Bank Policy Rates -->
                                <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px] inline-flex items-center gap-1">
                                    <x-icon name="trending-up" class="h-3 w-3 text-[#DFC57B]" /> {{ __('messages.ticker.policy_rates') }}:
                                </span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">ID</span> BI-Rate <strong class="text-cyan-300">6.00%</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">US</span> Fed Funds <strong class="text-cyan-300">4.75%</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">EU</span> ECB <strong class="text-cyan-300">3.40%</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">GLB</span> SOFR <strong class="text-cyan-300">4.58%</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">CN</span> PBOC 1Y <strong class="text-cyan-300">3.10%</strong></span>

                                <span class="text-slate-600">|</span>

                                <!-- D. Major Ports Live Weather -->
                                <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px] inline-flex items-center gap-1">
                                    <x-icon name="thermometer" class="h-3 w-3 text-[#DFC57B]" /> {{ __('messages.ticker.port_weather') }}:
                                </span>
                                @if(!empty($marketTelemetry['port_weathers']))
                                    @foreach($marketTelemetry['port_weathers'] as $pw)
                                        <span class="inline-flex items-center gap-1 font-mono-numbers text-slate-200">
                                            <span class="text-[9px] font-bold text-[#DFC57B]">{{ $pw['flag'] }}</span>
                                            <span>{{ $pw['port'] }}</span>
                                            <strong class="text-amber-300">{{ $pw['temp'] }}°C</strong>
                                            <x-icon :name="$pw['icon'] ?? 'cloud-sun'" class="h-3.5 w-3.5 text-amber-200" />
                                        </span>
                                    @endforeach
                                @else
                                    <span class="inline-flex items-center gap-1 font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">ID</span> Tanjung Priok <strong class="text-amber-300">29°C</strong> <x-icon name="cloud-sun" class="h-3.5 w-3.5 text-amber-200" /></span>
                                    <span class="inline-flex items-center gap-1 font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">NL</span> Rotterdam <strong class="text-amber-300">12°C</strong> <x-icon name="cloud" class="h-3.5 w-3.5 text-amber-200" /></span>
                                    <span class="inline-flex items-center gap-1 font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">US</span> Los Angeles <strong class="text-amber-300">19°C</strong> <x-icon name="sun" class="h-3.5 w-3.5 text-amber-200" /></span>
                                    <span class="inline-flex items-center gap-1 font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">AE</span> Dubai <strong class="text-amber-300">31°C</strong> <x-icon name="sun" class="h-3.5 w-3.5 text-amber-200" /></span>
                                @endif

                                <span class="text-slate-600">|</span>

                                <!-- E. Real-Time Shipping & Trade News -->
                                <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px] inline-flex items-center gap-1">
                                    <x-icon name="newspaper" class="h-3 w-3 text-[#DFC57B]" /> {{ __('messages.ticker.news') }}:
                                </span>
                                @if(!empty($marketTelemetry['news']))
                                    @foreach(array_slice($marketTelemetry['news'], 0, 5) as $item)
                                        <a href="{{ $item['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-2 text-slate-200 hover:text-[#DFC57B] transition group">
                                            <img src="{{ $item['image'] ?? asset('images/news-fallback.svg') }}"
                                                 referrerpolicy="no-referrer"
                                                 onerror="this.onerror=null;this.src='{{ asset('images/news-fallback.svg') }}'"
                                                 alt="{{ $item['title'] ?? 'News' }}"
                                                 class="h-5 w-7 rounded object-cover border border-[#C9A24B]/40 shrink-0 bg-navy-900">
                                            <span class="rounded bg-white/10 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-[#DFC57B] shrink-0">{{ $item['source']['name'] ?? 'News' }}</span>
                                            <span class="group-hover:underline">{{ $item['title'] ?? 'Shipping Update' }}</span>
                                            <span class="text-[10px] text-[#DFC57B]/80">↗</span>
                                        </a>
                                    @endforeach
                                @endif
                            </div>

                            <!-- Duplicate Copy for Seamless Infinite Scrolling -->
                            <div class="inline-flex items-center gap-6" aria-hidden="true">
                                <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px] inline-flex items-center gap-1">
                                    <x-icon name="clock" class="h-3 w-3 text-[#DFC57B]" /> {{ __('messages.ticker.world_clocks') }}:
                                </span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">ID</span> JKT <strong class="text-white clock-jkt-dup">--:--:-- WIB</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">GB</span> LON <strong class="text-white clock-lon-dup">--:--:-- GMT</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">US</span> NYC <strong class="text-white clock-nyc-dup">--:--:-- EST</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">AE</span> DXB <strong class="text-white clock-dxb-dup">--:--:-- GST</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">CN</span> SHA <strong class="text-white clock-sha-dup">--:--:-- CST</strong></span>

                                <span class="text-slate-600">|</span>

                                <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px] inline-flex items-center gap-1">
                                    <x-icon name="coins" class="h-3 w-3 text-[#DFC57B]" /> {{ __('messages.ticker.fx_rates') }}:
                                </span>
                                @if(!empty($marketTelemetry['fx']['pairs']))
                                    @foreach($marketTelemetry['fx']['pairs'] as $pair)
                                        <span class="inline-flex items-center gap-1 font-mono-numbers">
                                            <span class="text-slate-400">{{ $pair['pair'] }}</span>
                                            <strong class="text-white">{{ $pair['formatted'] }}</strong>
                                            <span class="{{ $pair['direction'] === 'up' ? 'text-emerald-400' : 'text-rose-400' }} text-[10px] font-bold">
                                                {{ $pair['direction'] === 'up' ? '+' : '-' }} {{ str_replace(['+', '-'], '', $pair['change']) }}
                                            </span>
                                        </span>
                                    @endforeach
                                @endif

                                <span class="text-slate-600">|</span>

                                <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px] inline-flex items-center gap-1">
                                    <x-icon name="trending-up" class="h-3 w-3 text-[#DFC57B]" /> {{ __('messages.ticker.policy_rates') }}:
                                </span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">ID</span> BI-Rate <strong class="text-cyan-300">6.00%</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">US</span> Fed Funds <strong class="text-cyan-300">4.75%</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">EU</span> ECB <strong class="text-cyan-300">3.40%</strong></span>
                                <span class="font-mono-numbers text-slate-200"><span class="text-[9px] font-bold text-[#DFC57B]">GLB</span> SOFR <strong class="text-cyan-300">4.58%</strong></span>

                                <span class="text-slate-600">|</span>

                                <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px] inline-flex items-center gap-1">
                                    <x-icon name="thermometer" class="h-3 w-3 text-[#DFC57B]" /> {{ __('messages.ticker.port_weather') }}:
                                </span>
                                @if(!empty($marketTelemetry['port_weathers']))
                                    @foreach($marketTelemetry['port_weathers'] as $pw)
                                        <span class="inline-flex items-center gap-1 font-mono-numbers text-slate-200">
                                            <span class="text-[9px] font-bold text-[#DFC57B]">{{ $pw['flag'] }}</span>
                                            <span>{{ $pw['port'] }}</span>
                                            <strong class="text-amber-300">{{ $pw['temp'] }}°C</strong>
                                            <x-icon :name="$pw['icon'] ?? 'cloud-sun'" class="h-3.5 w-3.5 text-amber-200" />
                                        </span>
                                    @endforeach
                                @endif

                                <span class="text-slate-600">|</span>

                                <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px] inline-flex items-center gap-1">
                                    <x-icon name="newspaper" class="h-3 w-3 text-[#DFC57B]" /> {{ __('messages.ticker.news') }}:
                                </span>
                                @if(!empty($marketTelemetry['news']))
                                    @foreach(array_slice($marketTelemetry['news'], 0, 5) as $item)
                                        <a href="{{ $item['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-2 text-slate-200 hover:text-[#DFC57B] transition group">
                                            <img src="{{ $item['image'] ?? asset('images/news-fallback.svg') }}"
                                                 referrerpolicy="no-referrer"
                                                 onerror="this.onerror=null;this.src='{{ asset('images/news-fallback.svg') }}'"
                                                 alt="{{ $item['title'] ?? 'News' }}"
                                                 class="h-5 w-7 rounded object-cover border border-[#C9A24B]/40 shrink-0 bg-navy-900">
                                            <span class="rounded bg-white/10 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-[#DFC57B] shrink-0">{{ $item['source']['name'] ?? 'News' }}</span>
                                            <span class="group-hover:underline">{{ $item['title'] ?? 'Shipping Update' }}</span>
                                            <span class="text-[10px] text-[#DFC57B]/80">↗</span>
                                        </a>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Right Action Button: Open Market & FX Modal -->
                    <div class="shrink-0 pl-2 sm:pl-3 md:pl-4 border-l border-[#C9A24B]/25 z-10 bg-navy-950">
                        <button type="button" onclick="openMarketModal('tab-fx')"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-[#73132B] hover:bg-[#8C1D3A] text-white border border-[#C9A24B]/45 px-2 sm:px-2.5 py-1 text-[11px] font-semibold transition shadow-sm cursor-pointer">
                            <x-icon name="bar-chart" class="h-3.5 w-3.5 text-[#DFC57B]" />
                            <span class="hidden sm:inline">{{ __('messages.ticker.detail_modal') }}</span>
                            <span class="sm:hidden">Pasar</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- 2. STICKY TOP HEADER WITH MOBILE HAMBURGER, SEARCH, OFFICIAL WORLD LANGUAGES SELECTOR & USER MENU -->
            <header class="sticky top-10 z-40 flex min-h-14 sm:min-h-16 items-center justify-between gap-2 sm:gap-4 border-b border-[#E8DFE1] border-t border-t-[#C9A24B]/50 bg-white/95 px-3 py-2 sm:px-4 md:px-8 backdrop-blur">
                <div class="flex min-w-0 flex-1 items-center gap-2.5 sm:gap-3">
                    <button type="button" id="btnMobileMenu" onclick="openMobileMenu()" aria-label="Buka Menu Navigasi"
                            class="lg:hidden inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-[#C9A24B]/40 bg-[#5B0E20] text-white shadow-sm hover:bg-[#73132B] transition cursor-pointer">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[10px] sm:text-xs font-bold uppercase tracking-[.12em] sm:tracking-[.16em] text-[#7D1530]">Jenyago · {{ __('messages.app_subtitle') }}</p>
                        <h1 class="truncate text-base sm:text-xl font-black text-[#2A2A2A] tracking-tight">@yield('page-title', __('messages.nav.dashboard'))</h1>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">
                    <!-- Search Input (Desktop) -->
                    @if(!auth()->user()->isCustomer())
                        <form action="{{ route('shipments.index') }}" method="GET" class="hidden md:block">
                            <input name="search" value="{{ request('search') }}" placeholder="{{ __('messages.nav.search_placeholder') }}"
                                   class="w-44 lg:w-60 rounded-full border border-slate-200 bg-slate-50 px-4 py-2 text-xs outline-none focus:border-ocean-500 focus:ring-2 focus:ring-ocean-500/10 transition">
                        </form>
                    @endif

                    <!-- BAHASA RESMI DI DUNIA (OFFICIAL WORLD LANGUAGES SELECTOR) -->
                    <div class="relative" id="langDropdownWrapper">
                        @php
                            $locales = [
                                'id' => ['name' => 'Bahasa Indonesia', 'native' => 'Indonesia', 'code' => 'ID'],
                                'en' => ['name' => 'English', 'native' => 'English (UN)', 'code' => 'EN'],
                                'zh' => ['name' => 'Chinese (Mandarin)', 'native' => '中文 (UN)', 'code' => 'ZH'],
                                'es' => ['name' => 'Spanish', 'native' => 'Español (UN)', 'code' => 'ES'],
                                'ar' => ['name' => 'Arabic', 'native' => 'العربية (UN)', 'code' => 'AR'],
                                'fr' => ['name' => 'French', 'native' => 'Français (UN)', 'code' => 'FR'],
                                'ru' => ['name' => 'Russian', 'native' => 'Русский (UN)', 'code' => 'RU'],
                            ];
                            $currentLocale = app()->getLocale();
                            $activeLang = $locales[$currentLocale] ?? $locales['id'];
                        @endphp
                        <button type="button" id="btnLangDropdown"
                                class="inline-flex items-center gap-1.5 sm:gap-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 px-2 sm:px-3 py-1.5 text-xs font-bold text-slate-700 shadow-sm transition cursor-pointer">
                            <x-icon name="globe" class="h-4 w-4 text-[#7D1530]" />
                            <span class="hidden md:inline">{{ $activeLang['native'] }}</span>
                            <span class="font-mono text-[11px] {{ app()->getLocale() ? 'md:hidden' : '' }}">{{ $activeLang['code'] }}</span>
                            <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <!-- Dropdown Menu -->
                        <div id="langDropdownMenu" class="hidden absolute right-0 mt-2 w-56 max-w-[calc(100vw-1rem)] rounded-2xl border border-slate-200 bg-white py-2 shadow-2xl z-50 animate-in fade-in slide-in-from-top-1 duration-150">
                            <div class="px-3.5 py-2 border-b border-slate-100">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('messages.nav.languages') }}</p>
                                <p class="text-xs font-semibold text-slate-800">{{ __('messages.nav.un_official') }}</p>
                            </div>
                            <div class="py-1">
                                @foreach($locales as $code => $lang)
                                    <a href="{{ route('locale.switch', $code) }}"
                                       class="flex items-center justify-between px-3.5 py-2 text-xs font-medium transition hover:bg-[#FAF2F4] hover:text-[#5B0E20] {{ $currentLocale === $code ? 'bg-[#FAF2F4] font-bold text-[#5B0E20]' : 'text-[#2A2A2A]' }}">
                                        <div class="flex items-center gap-2.5">
                                            <span class="grid h-6 w-7 shrink-0 place-items-center rounded bg-[#5B0E20]/10 font-mono text-[10px] font-bold text-[#5B0E20]">{{ $lang['code'] }}</span>
                                            <div>
                                                <div class="leading-tight">{{ $lang['native'] }}</div>
                                                <div class="text-[10px] text-slate-400">{{ $lang['name'] }}</div>
                                            </div>
                                        </div>
                                        @if($currentLocale === $code)
                                            <x-icon name="check" class="h-3.5 w-3.5 text-[#7D1530]" />
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- User Avatar & Global Theme Switcher -->
                    <button type="button" id="btn-global-theme-toggle" onclick="toggleGlobalTheme()"
                            class="inline-flex shrink-0 whitespace-nowrap items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 px-2.5 sm:px-3 py-1.5 text-xs font-bold text-[#2A2A2A] shadow-sm transition cursor-pointer">
                        <span id="global-theme-icon" class="inline-flex items-center"><x-icon name="sparkles" class="h-4 w-4 text-[#7D1530]" /></span>
                        <span id="global-theme-label" class="hidden sm:inline">{{ __('messages.auth.theme_galaxy') }}</span>
                    </button>

                    <div class="grid h-8 w-8 sm:h-9 sm:w-9 shrink-0 place-items-center rounded-full bg-[#5B0E20] text-xs sm:text-sm font-bold text-[#DFC57B] shadow-sm ring-1 ring-[#C9A24B]/70">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <span class="hidden text-xs font-bold text-[#2A2A2A] md:inline">{{ auth()->user()->name }}</span>
                </div>
            </header>

            @if(session('status'))
                <div class="mx-4 mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800 md:mx-8 shadow-sm">{{ session('status') }}</div>
            @endif

            <!-- Page Content -->
            <div class="flex-1">
                @yield('content')
            </div>

            <!-- Burgundy Footer with Thin Muted Gold Top Accent -->
            <footer class="mt-auto border-t-2 border-[#B8963E] bg-navy-950 px-4 py-4 text-xs text-white/90 md:px-8">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <x-icon name="penguin" class="h-4 w-4 text-[#DFC57B]" />
                        <span class="font-bold tracking-wide text-white">Jenyago</span>
                        <span class="text-white/70">· PT Mayora Indah Tbk Global Logistics Visibility Platform</span>
                    </div>
                    <div class="text-[11px] text-[#DFC57B] font-medium">
                        © {{ date('Y') }} PT Mayora Indah Tbk · Sea &amp; Road Export Operations
                    </div>
                </div>
            </footer>
        </main>
    </div>

    <!-- 3. COMPREHENSIVE MODAL: PUSAT DATA PASAR, KURS, SUKU BUNGA & BERITA REAL-TIME -->
    <div id="marketModal" class="hidden fixed inset-0 z-[10000] flex items-center justify-center p-2 sm:p-4 bg-slate-900/60 backdrop-blur-sm animate-in fade-in duration-200">
        <div class="relative w-full max-w-4xl max-h-[92vh] sm:max-h-[90vh] flex flex-col rounded-2xl sm:rounded-3xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
            <!-- Modal Header -->
            <div class="shrink-0 flex items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/80 px-4 py-3 sm:px-6 sm:py-4">
                <div class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                    <div class="grid h-9 w-9 sm:h-10 sm:w-10 shrink-0 place-items-center rounded-xl sm:rounded-2xl bg-navy-950 text-[#DFC57B] shadow-md">
                        <x-icon name="trending-up" class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                            <h3 class="truncate text-sm sm:text-base font-extrabold text-navy-950">{{ __('messages.modal.title') }}</h3>
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">LIVE SYNC</span>
                        </div>
                        <p class="truncate text-[11px] sm:text-xs text-slate-500">{{ __('messages.currency_page.policy_rates_sub') }}</p>
                    </div>
                </div>
                <button type="button" onclick="closeMarketModal()" class="shrink-0 rounded-full p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition cursor-pointer">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Tab Buttons -->
            <div class="no-scrollbar shrink-0 flex flex-nowrap overflow-x-auto border-b border-slate-200 bg-white px-3 sm:px-6">
                <button type="button" onclick="switchModalTab('tab-fx')" id="btn-tab-fx"
                        class="tab-btn active shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 sm:px-4 py-2.5 sm:py-3 text-xs font-bold border-b-2 border-ocean-600 text-ocean-700 cursor-pointer">
                    <x-icon name="coins" class="h-3.5 w-3.5" /> {{ __('messages.modal.tab_fx') }}
                </button>
                <button type="button" onclick="switchModalTab('tab-interest')" id="btn-tab-interest"
                        class="tab-btn shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 sm:px-4 py-2.5 sm:py-3 text-xs font-semibold text-slate-500 border-b-2 border-transparent hover:text-slate-800 cursor-pointer">
                    <x-icon name="trending-up" class="h-3.5 w-3.5" /> {{ __('messages.modal.tab_interest') }}
                </button>
                <button type="button" onclick="switchModalTab('tab-weather')" id="btn-tab-weather"
                        class="tab-btn shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 sm:px-4 py-2.5 sm:py-3 text-xs font-semibold text-slate-500 border-b-2 border-transparent hover:text-slate-800 cursor-pointer">
                    <x-icon name="thermometer" class="h-3.5 w-3.5" /> {{ __('messages.modal.tab_weather') }}
                </button>
                <button type="button" onclick="switchModalTab('tab-news')" id="btn-tab-news"
                        class="tab-btn shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 sm:px-4 py-2.5 sm:py-3 text-xs font-semibold text-slate-500 border-b-2 border-transparent hover:text-slate-800 cursor-pointer">
                    <x-icon name="newspaper" class="h-3.5 w-3.5" /> {{ __('messages.modal.tab_news') }}
                </button>
            </div>

            <!-- Modal Body (Scrollable) -->
            <div class="flex-1 min-h-0 overflow-y-auto p-3.5 sm:p-6 space-y-5 sm:space-y-6">
                <!-- TAB 1: KURS VALUTA ASING & KALKULATOR EKSPOR -->
                <div id="pane-tab-fx" class="tab-pane space-y-6">
                    <!-- Interactive Converter -->
                    <div class="rounded-2xl border border-teal-100 bg-gradient-to-br from-teal-50/70 to-cyan-50/50 p-5">
                        <h4 class="font-bold text-slate-900 text-sm">{{ __('messages.currency_page.checker_title') }}</h4>
                        <p class="text-xs text-slate-500 mt-0.5">{{ __('messages.currency_page.checker_sub') }}</p>
                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                            <div class="sm:col-span-5">
                                <label class="block text-[11px] font-bold uppercase text-slate-500">{{ __('messages.currency_page.amount_label') }}</label>
                                <input type="number" id="calcAmount" value="10000" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-bold font-mono outline-none focus:border-teal-500">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-bold uppercase text-slate-500">{{ __('messages.currency_page.source_currency') }}</label>
                                <select id="calcFrom" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold outline-none focus:border-teal-500">
                                    <option value="USD">USD ($)</option>
                                    <option value="IDR">IDR (Rp)</option>
                                    <option value="EUR">EUR (€)</option>
                                    <option value="CNY">CNY (¥)</option>
                                    <option value="SAR">SAR (﷼)</option>
                                    <option value="AED">AED (د.إ)</option>
                                    <option value="PHP">PHP (₱)</option>
                                    <option value="GBP">GBP (£)</option>
                                </select>
                            </div>
                            <div class="sm:col-span-1 text-center py-2 text-slate-400 font-bold">➔</div>
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-bold uppercase text-slate-500">{{ __('messages.currency_page.target_currency') }}</label>
                                <select id="calcTo" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold outline-none focus:border-teal-500">
                                    <option value="IDR">IDR (Rp)</option>
                                    <option value="USD">USD ($)</option>
                                    <option value="EUR">EUR (€)</option>
                                    <option value="CNY">CNY (¥)</option>
                                    <option value="SAR">SAR (﷼)</option>
                                    <option value="AED">AED (د.إ)</option>
                                    <option value="PHP">PHP (₱)</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-4 rounded-xl bg-white p-3.5 border border-slate-200/80 flex items-center justify-between">
                            <span class="text-xs text-slate-500">{{ __('messages.currency_page.result_1to1') }}</span>
                            <span id="calcResult" class="text-lg font-black text-teal-700 font-mono">Rp 158.450.000</span>
                        </div>
                    </div>

                    <!-- Full Exchange Rate Table -->
                    <div class="overflow-x-auto rounded-2xl border border-slate-200">
                        <table class="min-w-full text-left text-xs">
                            <thead class="bg-slate-50 font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-4 py-3">{{ __('messages.currency_page.th_currency_country') }}</th>
                                    <th class="px-4 py-3">{{ __('messages.currency_page.th_live_rate') }}</th>
                                    <th class="px-4 py-3">{{ __('messages.currency_page.th_pct_change') }}</th>
                                    <th class="px-4 py-3">{{ __('messages.currency_page.th_market_region') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @if(!empty($marketTelemetry['fx']['pairs']))
                                    @foreach($marketTelemetry['fx']['pairs'] as $p)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-4 py-3 font-bold text-slate-900 flex items-center gap-2">
                                                <span class="rounded bg-[#5B0E20]/10 px-1.5 py-0.5 font-mono text-[10px] font-bold text-[#5B0E20]">{{ $p['flag'] }}</span>
                                                <span>{{ $p['pair'] }}</span>
                                            </td>
                                            <td class="px-4 py-3 font-mono font-bold text-slate-800">{{ $p['formatted'] }}</td>
                                            <td class="px-4 py-3 font-bold {{ $p['direction'] === 'up' ? 'text-emerald-600' : 'text-rose-600' }}">
                                                {{ $p['direction'] === 'up' ? '+' : '-' }} {{ str_replace(['+', '-'], '', $p['change']) }}
                                            </td>
                                            <td class="px-4 py-3 text-slate-500">Pasar Ekspor Mayora</td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 2: SUKU BUNGA ACUAN BANK SENTRAL -->
                <div id="pane-tab-interest" class="tab-pane hidden space-y-4">
                    <p class="text-xs text-slate-500">{{ __('messages.currency_page.policy_rates_sub') }}</p>
                    <div class="overflow-x-auto rounded-2xl border border-slate-200">
                        <table class="min-w-full text-left text-xs">
                            <thead class="bg-slate-50 font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                <tr>
                                    <th class="px-4 py-3">{{ __('messages.currency_page.th_central_bank') }}</th>
                                    <th class="px-4 py-3">{{ __('messages.currency_page.th_instrument') }}</th>
                                    <th class="px-4 py-3">{{ __('messages.currency_page.th_interest_rate') }}</th>
                                    <th class="px-4 py-3">{{ __('messages.currency_page.th_policy_stance') }}</th>
                                    <th class="px-4 py-3">{{ __('messages.currency_page.th_export_impact') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @if(!empty($marketTelemetry['interest_rates']))
                                    @foreach($marketTelemetry['interest_rates'] as $ir)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-4 py-3 font-bold text-slate-900">
                                                <div class="flex items-center gap-2">
                                                    <span class="rounded bg-[#5B0E20]/10 px-1.5 py-0.5 font-mono text-[10px] font-bold text-[#5B0E20]">{{ $ir['flag'] }}</span>
                                                    <span>{{ $ir['bank'] }}</span>
                                                </div>
                                                <div class="text-[10px] text-slate-400 font-normal">{{ $ir['country'] }}</div>
                                            </td>
                                            <td class="px-4 py-3 font-medium text-slate-700">{{ $ir['instrument'] }}</td>
                                            <td class="px-4 py-3 font-mono font-black text-cyan-800 text-sm">{{ $ir['rate'] }}</td>
                                            <td class="px-4 py-3">
                                                <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700">{{ $ir['trend'] }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-slate-600 max-w-xs">{{ $ir['impact'] }}</td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 3: SUHU & CUACA PELABUHAN -->
                <div id="pane-tab-weather" class="tab-pane hidden space-y-4">
                    <p class="text-xs text-slate-500">{{ __('messages.dashboard.operations_context.weather_disclaimer') }}</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                        @if(!empty($marketTelemetry['port_weathers']))
                            @foreach($marketTelemetry['port_weathers'] as $w)
                                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                                    <div class="flex items-start justify-between">
                                        <div>
                                            <div class="flex items-center gap-1.5 font-bold text-slate-900 text-xs">
                                                <span class="rounded bg-[#5B0E20]/10 px-1.5 py-0.5 font-mono text-[10px] font-bold text-[#5B0E20]">{{ $w['flag'] }}</span>
                                                <span>{{ $w['port'] }}</span>
                                            </div>
                                            <div class="text-[11px] text-slate-400">{{ $w['city'] }}, {{ $w['country'] }} ({{ $w['code'] }})</div>
                                        </div>
                                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-amber-50 text-amber-600 border border-amber-200/70">
                                            <x-icon :name="$w['icon'] ?? 'cloud-sun'" class="h-5 w-5" />
                                        </span>
                                    </div>
                                    <div class="mt-3 flex items-baseline justify-between border-t border-slate-200/60 pt-2">
                                        <span class="text-xl font-black text-slate-800">{{ $w['temp'] }}°C</span>
                                        <span class="text-[11px] font-semibold text-teal-700">{{ $w['condition'] }}</span>
                                    </div>
                                    <div class="mt-1 text-[10px] text-slate-400">{{ __('messages.dashboard.operations_context.wind_speed') }}: <strong>{{ $w['wind_knots'] }} kts</strong></div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>

                <!-- TAB 4: BERITA MARITIM & LOGISTIK -->
                <div id="pane-tab-news" class="tab-pane hidden space-y-3">
                    @if(!empty($marketTelemetry['news']))
                        @foreach($marketTelemetry['news'] as $n)
                            <a href="{{ $n['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer"
                               class="group flex flex-col sm:flex-row gap-4 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm hover:border-[#7D1530] hover:bg-[#FAF2F4]/50 transition">
                                <div class="relative w-full sm:w-40 h-36 sm:h-24 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
                                    <img src="{{ $n['image'] ?? asset('images/news-fallback.svg') }}"
                                         referrerpolicy="no-referrer"
                                         onerror="this.onerror=null;this.src='{{ asset('images/news-fallback.svg') }}'"
                                         alt="{{ $n['title'] ?? 'Berita Resmi' }}"
                                         class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col justify-between">
                                    <div>
                                        <div class="mb-1 flex flex-wrap items-center gap-2 text-[11px]">
                                            <span class="rounded-full bg-[#FAF2F4] border border-[#7D1530]/20 px-2 py-0.5 font-bold text-[#7D1530]">
                                                {{ $n['source']['name'] ?? 'Official Wire' }}
                                            </span>
                                            @if(!empty($n['published_at']))
                                                <span class="text-slate-400">{{ $n['published_at'] }}</span>
                                            @endif
                                        </div>
                                        <h4 class="font-bold text-slate-900 text-sm leading-snug group-hover:text-[#7D1530] transition">{{ $n['title'] }}</h4>
                                        @if(!empty($n['description']))
                                            <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $n['description'] }}</p>
                                        @endif
                                    </div>
                                    <div class="mt-2 flex items-center justify-between text-xs">
                                        <span class="truncate max-w-[240px] text-[11px] text-slate-400">{{ parse_url($n['url'] ?? '', PHP_URL_HOST) }}</span>
                                        <span class="font-bold text-[#7D1530] group-hover:underline">{{ __('messages.dashboard.operations_context.read_more') }} ↗</span>
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    @endif
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="border-t border-slate-100 bg-slate-50 px-4 py-3 sm:px-6 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
                <span class="text-[11px] sm:text-xs">Sumber Data: <strong>Open-Meteo, European Central Bank, ANTARA, CNBC Indonesia &amp; Splash247</strong></span>
                <button type="button" onclick="closeMarketModal()" class="ml-auto rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800 transition cursor-pointer">
                    {{ __('messages.modal.close') }}
                </button>
            </div>
        </div>
    </div>

    <!-- CLIENT REALTIME ENGINE (WORLD CLOCKS, DROPDOWN, TICKER SYNC, FX CALCULATOR) -->
    <script>
        // 1. Language Dropdown Toggle
        const btnLang = document.getElementById('btnLangDropdown');
        const menuLang = document.getElementById('langDropdownMenu');
        if (btnLang && menuLang) {
            btnLang.addEventListener('click', (e) => {
                e.stopPropagation();
                menuLang.classList.toggle('hidden');
            });
            document.addEventListener('click', (e) => {
                if (!document.getElementById('langDropdownWrapper')?.contains(e.target)) {
                    menuLang.classList.add('hidden');
                }
            });
        }

        // 2. Real-Time World Clocks Engine (Updates every 1000ms via pure local math)
        function updateWorldClocks() {
            const now = new Date();

            const timeFormat = (tz) => {
                return new Intl.DateTimeFormat('en-GB', {
                    timeZone: tz,
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                }).format(now);
            };

            const tJkt = timeFormat('Asia/Jakarta') + ' WIB';
            const tLon = timeFormat('Europe/London') + ' GMT';
            const tNyc = timeFormat('America/New_York') + ' EST';
            const tDxb = timeFormat('Asia/Dubai') + ' GST';
            const tSha = timeFormat('Asia/Shanghai') + ' CST';

            const setEl = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.textContent = val;
            };

            setEl('clock-jkt', tJkt);
            setEl('clock-lon', tLon);
            setEl('clock-nyc', tNyc);
            setEl('clock-dxb', tDxb);
            setEl('clock-sha', tSha);

            document.querySelectorAll('.clock-jkt-dup').forEach(el => el.textContent = tJkt);
            document.querySelectorAll('.clock-lon-dup').forEach(el => el.textContent = tLon);
            document.querySelectorAll('.clock-nyc-dup').forEach(el => el.textContent = tNyc);
            document.querySelectorAll('.clock-dxb-dup').forEach(el => el.textContent = tDxb);
            document.querySelectorAll('.clock-sha-dup').forEach(el => el.textContent = tSha);
        }

        setInterval(updateWorldClocks, 1000);
        updateWorldClocks();

        // 3. Modal Toggles and Tab Switching
        window.openMarketModal = function(activeTab = 'tab-fx') {
            document.getElementById('marketModal').classList.remove('hidden');
            switchModalTab(activeTab);
        };

        window.closeMarketModal = function() {
            document.getElementById('marketModal').classList.add('hidden');
        };

        window.switchModalTab = function(tabName) {
            document.querySelectorAll('.tab-pane').forEach(el => el.classList.add('hidden'));
            document.querySelectorAll('.tab-btn').forEach(el => {
                el.classList.remove('border-ocean-600', 'text-ocean-700', 'active');
                el.classList.add('border-transparent', 'text-slate-500');
            });

            const pane = document.getElementById('pane-' + tabName);
            const btn = document.getElementById('btn-' + tabName);
            if (pane) pane.classList.remove('hidden');
            if (btn) {
                btn.classList.add('border-ocean-600', 'text-ocean-700', 'active');
                btn.classList.remove('border-transparent', 'text-slate-500');
            }
        };

        // Mobile Navigation Drawer Controls
        window.openMobileMenu = function() {
            document.getElementById('mobileNavDrawer')?.classList.add('is-open');
            document.getElementById('mobileNavBackdrop')?.classList.add('is-open');
            document.body.style.overflow = 'hidden';
        };

        window.closeMobileMenu = function() {
            document.getElementById('mobileNavDrawer')?.classList.remove('is-open');
            document.getElementById('mobileNavBackdrop')?.classList.remove('is-open');
            document.body.style.overflow = '';
        };

        // Close modal & mobile drawer on escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeMarketModal();
                closeMobileMenu();
            }
        });

        // 4. Currency Calculator Engine
        const fxRates = {
            'USD': 1.0,
            'IDR': 15845.0,
            'EUR': 0.9215,
            'CNY': 7.242,
            'SAR': 3.751,
            'AED': 3.673,
            'PHP': 58.75,
            'GBP': 0.789
        };

        function calculateFx() {
            const amount = parseFloat(document.getElementById('calcAmount')?.value || 0);
            const from = document.getElementById('calcFrom')?.value || 'USD';
            const to = document.getElementById('calcTo')?.value || 'IDR';

            // Convert to base USD first, then to target currency
            const amountInUsd = amount / (fxRates[from] || 1.0);
            const targetAmount = amountInUsd * (fxRates[to] || 1.0);

            const resultEl = document.getElementById('calcResult');
            if (resultEl) {
                let symbol = '';
                if (to === 'IDR') symbol = 'Rp ';
                else if (to === 'USD') symbol = '$ ';
                else if (to === 'EUR') symbol = '€ ';
                else if (to === 'CNY') symbol = '¥ ';
                else if (to === 'SAR') symbol = '﷼ ';
                else if (to === 'AED') symbol = 'د.إ ';
                else if (to === 'PHP') symbol = '₱ ';
                else if (to === 'GBP') symbol = '£ ';

                const decimals = (to === 'IDR') ? 0 : 2;
                resultEl.textContent = symbol + new Intl.NumberFormat('id-ID', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }).format(targetAmount);
            }
        }

        document.getElementById('calcAmount')?.addEventListener('input', calculateFx);
        document.getElementById('calcFrom')?.addEventListener('change', calculateFx);
        document.getElementById('calcTo')?.addEventListener('change', calculateFx);
        calculateFx();

        // 5. Periodic Background Telemetry Poller (Every 60s)
        async function refreshTelemetryData() {
            try {
                const res = await fetch("{{ route('market.telemetry') }}");
                if (res.ok) {
                    const data = await res.json();
                    if (data.fx && data.fx.rates) {
                        Object.assign(fxRates, data.fx.rates);
                        calculateFx();
                    }
                }
            } catch (err) {
                console.log('Background telemetry refresh skipped:', err);
            }
        }
        setInterval(refreshTelemetryData, 60000);

        // 6. Global Galaxy 3D Globe Theme Switcher (Synced with Login Page)
        const GLOBAL_THEME_KEY = 'cargotrace_login_theme';
        const GLOBAL_LABEL_GALAXY = @json(__('messages.auth.theme_galaxy'));
        const GLOBAL_LABEL_LIGHT = @json(__('messages.auth.theme_light'));
        let globalGlobeInstance = null;
        let globalStarsStarted = false;
        let globeScriptLoading = false;

        function initGlobalStarfield() {
            if (globalStarsStarted) return;
            const canvas = document.getElementById('global-galaxy-stars');
            if (!canvas) return;
            globalStarsStarted = true;

            const ctx = canvas.getContext('2d');
            let stars = [];

            function resize() {
                canvas.width = window.innerWidth;
                canvas.height = window.innerHeight;
                stars = Array.from({ length: 150 }, () => ({
                    x: Math.random() * canvas.width,
                    y: Math.random() * canvas.height,
                    r: Math.random() * 1.5 + 0.3,
                    alpha: Math.random() * 0.7 + 0.2,
                    speed: Math.random() * 0.014 + 0.004,
                    phase: Math.random() * Math.PI * 2,
                }));
            }

            function draw(t) {
                if (document.body.classList.contains('theme-galaxy')) {
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                    for (const s of stars) {
                        const a = s.alpha * (0.55 + 0.45 * Math.sin(t * s.speed + s.phase));
                        ctx.fillStyle = `rgba(224, 242, 254, ${a.toFixed(2)})`;
                        ctx.beginPath();
                        ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
                        ctx.fill();
                    }
                }
                requestAnimationFrame(draw);
            }

            window.addEventListener('resize', resize);
            resize();
            requestAnimationFrame(draw);
        }

        function createGlobalGlobe() {
            if (globalGlobeInstance || typeof Globe === 'undefined') return;
            const container = document.getElementById('global-galaxy-globe');
            if (!container) return;

            const routes = [
                { startLat: -6.17, startLng: 106.82, endLat: 1.29, endLng: 103.85, color: ['#22d3ee', '#38bdf8'] },
                { startLat: -6.17, startLng: 106.82, endLat: 14.59, endLng: 120.98, color: ['#38bdf8', '#818cf8'] },
                { startLat: -6.17, startLng: 106.82, endLat: 35.67, endLng: 139.65, color: ['#22d3ee', '#6366f1'] },
                { startLat: -6.17, startLng: 106.82, endLat: 25.20, endLng: 55.27, color: ['#38bdf8', '#f59e0b'] },
                { startLat: -6.17, startLng: 106.82, endLat: 51.92, endLng: 4.47, color: ['#22d3ee', '#34d399'] },
                { startLat: -6.17, startLng: 106.82, endLat: 34.05, endLng: -118.24, color: ['#818cf8', '#22d3ee'] },
            ];

            globalGlobeInstance = Globe()(container)
                .width(container.clientWidth || window.innerWidth)
                .height(container.clientHeight || window.innerHeight)
                .backgroundColor('rgba(0,0,0,0)')
                .globeImageUrl('{{ asset('vendor/globe/earth-blue-marble.jpg') }}')
                .backgroundImageUrl('{{ asset('vendor/globe/night-sky.png') }}')
                .showAtmosphere(true)
                .atmosphereColor('#9A213F')
                .atmosphereAltitude(0.25)
                .arcsData(routes)
                .arcColor('color')
                .arcDashLength(0.45)
                .arcDashGap(0.25)
                .arcDashAnimateTime(2600)
                .arcStroke(0.6);

            globalGlobeInstance.pointOfView({ lat: 4, lng: 112, altitude: 2.1 }, 0);
            const controls = globalGlobeInstance.controls();
            controls.target.set(0, 0, 0);
            controls.update();
            controls.autoRotate = true;
            controls.autoRotateSpeed = 0.45;
            controls.enableZoom = false;

            requestAnimationFrame(() => {
                container.classList.add('is-ready');
            });

            const syncGlobalGlobeSize = () => {
                if (!globalGlobeInstance) return;
                const w = container.clientWidth || window.innerWidth;
                const h = container.clientHeight || window.innerHeight;
                globalGlobeInstance.width(w).height(h);
                controls.target.set(0, 0, 0);
                controls.update();
            };
            window.addEventListener('resize', syncGlobalGlobeSize);
            if (typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(syncGlobalGlobeSize).observe(container);
            }
        }

        function ensureGlobalGlobe() {
            if (typeof Globe !== 'undefined') {
                createGlobalGlobe();
                return;
            }
            if (globeScriptLoading) return;
            globeScriptLoading = true;
            const script = document.createElement('script');
            script.src = '{{ asset('vendor/globe/globe.gl.min.js') }}';
            script.onload = () => createGlobalGlobe();
            document.head.appendChild(script);
        }

        let globalThemeTransitionTimer = null;
        function applyGlobalTheme(theme, options = {}) {
            const isGalaxy = theme === 'galaxy';
            const animate = options.animate === true;

            if (animate) {
                document.body.classList.add('theme-transitioning');
                if (globalThemeTransitionTimer) {
                    clearTimeout(globalThemeTransitionTimer);
                }
                // Force style recalc before toggling target theme class so all surfaces interpolate cleanly
                void document.body.offsetWidth;
            }

            document.body.classList.toggle('theme-galaxy', isGalaxy);
            document.body.classList.toggle('theme-light', !isGalaxy);

            const btn = document.getElementById('btn-global-theme-toggle');
            const icon = document.getElementById('global-theme-icon');
            const label = document.getElementById('global-theme-label');

            if (btn && icon && label) {
                if (isGalaxy) {
                    icon.innerHTML = window.ctSvgIcon('sun', 'h-4 w-4 text-amber-300');
                    label.textContent = GLOBAL_LABEL_LIGHT;
                    btn.classList.remove('bg-slate-50', 'text-[#2A2A2A]', 'border-slate-200');
                    btn.classList.add('bg-slate-900/90', 'text-cyan-200', 'border-cyan-400/40');
                } else {
                    icon.innerHTML = window.ctSvgIcon('sparkles', 'h-4 w-4 text-[#7D1530]');
                    label.textContent = GLOBAL_LABEL_GALAXY;
                    btn.classList.add('bg-slate-50', 'text-[#2A2A2A]', 'border-slate-200');
                    btn.classList.remove('bg-slate-900/90', 'text-cyan-200', 'border-cyan-400/40');
                }
            }

            if (isGalaxy) {
                initGlobalStarfield();
                ensureGlobalGlobe();
            }

            if (animate) {
                globalThemeTransitionTimer = setTimeout(() => {
                    document.body.classList.remove('theme-transitioning');
                }, 620);
            }

            try {
                localStorage.setItem(GLOBAL_THEME_KEY, isGalaxy ? 'galaxy' : 'light');
            } catch (e) {}
        }

        let globalThemeLockUntil = 0;
        function toggleGlobalTheme() {
            const now = Date.now();
            if (now < globalThemeLockUntil) return;
            globalThemeLockUntil = now + 580;
            const isGalaxy = document.body.classList.contains('theme-galaxy');
            applyGlobalTheme(isGalaxy ? 'light' : 'galaxy', { animate: true });
        }

        document.addEventListener('DOMContentLoaded', () => {
            let saved = 'light';
            try {
                saved = localStorage.getItem(GLOBAL_THEME_KEY) || 'light';
            } catch (e) {}
            applyGlobalTheme(saved, { animate: false });
        });
    </script>
    @stack('scripts')
</body>
</html>
