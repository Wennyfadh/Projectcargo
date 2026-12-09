<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light only">
    <title>{{ __('messages.rbac.login_title') }} · JenyaGoo</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/jenyagoo-logo.svg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('vendor/globe/globe.gl.min.js') }}"></script>
    <script>
        if (typeof Globe === 'undefined') {
            document.write('<script src="https://unpkg.com/globe.gl@2.46.2/dist/globe.gl.min.js"><\/script>');
        }
    </script>
    <style>
        :root {
            color-scheme: light only;
        }

        body {
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            transition: background-color 560ms cubic-bezier(0.22, 1, 0.36, 1), color 560ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        body.theme-transitioning,
        body.theme-transitioning section,
        body.theme-transitioning div,
        body.theme-transitioning form,
        body.theme-transitioning input,
        body.theme-transitioning button,
        body.theme-transitioning a,
        body.theme-transitioning h1,
        body.theme-transitioning h2,
        body.theme-transitioning h3,
        body.theme-transitioning p,
        body.theme-transitioning span,
        body.theme-transitioning label {
            transition-property: background-color, color, border-color, box-shadow, opacity !important;
            transition-duration: 560ms !important;
            transition-timing-function: cubic-bezier(0.22, 1, 0.36, 1) !important;
        }

        /* Galaxy & 3D Globe Mode */
        body.theme-galaxy {
            background-color: #020611;
            color: #e2e8f0;
        }

        #galaxy-bg-layer {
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
                radial-gradient(circle at 36% 48%, rgba(140, 29, 58, 0.30) 0%, rgba(91, 14, 32, 0.24) 38%, rgba(2, 6, 17, 0.96) 76%),
                radial-gradient(circle at 80% 20%, rgba(184, 150, 62, 0.08) 0%, transparent 45%),
                #020611;
            overflow: hidden;
        }

        body.theme-galaxy #galaxy-bg-layer {
            opacity: 1;
            visibility: visible;
            transform: scale(1);
        }

        #login-globe-container {
            opacity: 0;
            transition: opacity 650ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        #login-globe-container.is-ready {
            opacity: 0.95;
        }

        #theme-toggle-icon {
            display: inline-block;
            transition: transform 420ms cubic-bezier(0.22, 1, 0.36, 1), opacity 280ms ease;
        }

        body.theme-transitioning #theme-toggle-icon {
            transform: rotate(180deg) scale(1.12);
        }

        body.theme-galaxy .hero-panel {
            background: transparent !important;
        }

        .hero-decor-ring {
            transition: opacity 520ms cubic-bezier(0.22, 1, 0.36, 1), transform 580ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        body.theme-galaxy .hero-decor-ring {
            opacity: 0;
            transform: scale(1.06);
            pointer-events: none;
        }

        body.theme-galaxy .auth-card {
            background: rgba(7, 15, 30, 0.78) !important;
            border-color: rgba(56, 189, 248, 0.26) !important;
            box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.75), 0 0 32px rgba(14, 165, 233, 0.12) !important;
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            color: #f1f5f9 !important;
        }

        body.theme-galaxy .auth-card h2 {
            color: #ffffff !important;
        }

        body.theme-galaxy .auth-card p.text-slate-500,
        body.theme-galaxy .auth-card .support-note {
            color: #94a3b8 !important;
        }

        body.theme-galaxy .auth-card label {
            color: #cbd5e1 !important;
        }

        body.theme-galaxy .auth-card input:not([type="checkbox"]) {
            background-color: rgba(15, 23, 42, 0.78) !important;
            border-color: rgba(56, 189, 248, 0.25) !important;
            color: #f8fafc !important;
        }

        body.theme-galaxy .auth-card input::placeholder {
            color: #64748b !important;
        }

        body.theme-galaxy .auth-tabs-wrap {
            background-color: rgba(15, 23, 42, 0.85) !important;
            border: 1px solid rgba(56, 189, 248, 0.18);
        }

        body.theme-galaxy .auth-tab-active {
            background-color: rgba(14, 116, 144, 0.65) !important;
            color: #ffffff !important;
            border: 1px solid rgba(56, 189, 248, 0.45);
        }

        body.theme-galaxy .auth-tab-idle {
            color: #cbd5e1 !important;
        }

        body.theme-galaxy #btn-theme-toggle,
        body.theme-galaxy #btn-theme-toggle:hover,
        body.theme-galaxy #btn-theme-toggle:focus {
            background-color: rgba(15, 23, 42, 0.92) !important;
            color: #a5f3fc !important;
            border-color: rgba(56, 189, 248, 0.45) !important;
        }

        body.theme-galaxy .register-hint-box {
            background-color: rgba(8, 51, 68, 0.45) !important;
            border-color: rgba(34, 211, 238, 0.28) !important;
            color: #cffafe !important;
        }

        body.theme-galaxy .demo-card {
            background: rgba(7, 15, 30, 0.74) !important;
            border-color: rgba(56, 189, 248, 0.22) !important;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            color: #cbd5e1 !important;
        }

        body.theme-galaxy .demo-card .demo-title {
            color: #f1f5f9 !important;
        }

        body.theme-galaxy .demo-card .demo-row {
            background-color: rgba(15, 23, 42, 0.7) !important;
            border-color: rgba(51, 65, 85, 0.65) !important;
        }

        body.theme-galaxy .demo-card .demo-email {
            color: #e2e8f0 !important;
        }

        body.theme-galaxy .demo-card .demo-fill-btn {
            background-color: rgba(14, 116, 144, 0.35) !important;
            border-color: rgba(34, 211, 238, 0.35) !important;
            color: #a5f3fc !important;
        }

        body.theme-galaxy .mobile-brand {
            color: #ffffff !important;
        }

        body.theme-galaxy .locale-pill-idle {
            background-color: rgba(15, 23, 42, 0.8) !important;
            color: #cbd5e1 !important;
        }

        body.theme-galaxy .galaxy-telemetry-card {
            display: block !important;
        }

        body:not(.theme-galaxy) .galaxy-telemetry-card {
            display: none !important;
        }
    </style>
</head>
<body class="theme-light min-h-screen bg-[#FAF8F8] text-[#2A2A2A]">

    <!-- Fullscreen 3D Globe & Galaxy Background Layer (Active in Galaxy Mode) -->
    <div id="galaxy-bg-layer" aria-hidden="true">
        <canvas id="galaxy-stars-canvas" class="absolute inset-0 h-full w-full"></canvas>
        <div id="login-globe-container" class="absolute inset-0 h-full w-full"></div>
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#020611]/80 via-transparent to-[#020611]/70"></div>
    </div>

    <!-- Top Floating Theme Switcher Bar (Always Accessible on Desktop & Mobile) -->
    <div class="fixed right-3 top-3 z-30 flex items-center gap-2 sm:right-6 sm:top-5">
        <button type="button" id="btn-theme-toggle" onclick="toggleLoginTheme()"
                class="inline-flex items-center gap-1.5 sm:gap-2 rounded-full border border-slate-300/80 bg-white/95 px-3 py-1.5 sm:px-3.5 sm:py-2 text-[11px] sm:text-xs font-bold text-slate-800 shadow-lg backdrop-blur transition hover:scale-[1.02] hover:border-cyan-500 cursor-pointer">
            <span id="theme-toggle-icon" class="inline-flex items-center"><x-icon name="sparkles" class="h-4 w-4 text-[#7D1530]" /></span>
            <span id="theme-toggle-label">{{ __('messages.auth.theme_galaxy') }}</span>
        </button>
    </div>

    <main class="relative z-10 grid min-h-screen lg:grid-cols-2">
        <!-- Left Hero Section (Burgundy + Subtle Gold Accent) -->
        <section class="hero-panel relative hidden overflow-hidden bg-gradient-to-br from-[#430917] via-[#5B0E20] to-[#74142B] p-12 text-white lg:flex lg:flex-col lg:justify-between border-r border-[#C9A24B]/25">
            <div class="hero-decor-ring absolute -right-32 -top-32 h-96 w-96 rounded-full border border-[#C9A24B]/20"></div>
            <div class="hero-decor-ring absolute -right-16 -top-16 h-64 w-64 rounded-full border border-[#C9A24B]/25"></div>

            <div class="relative flex items-center justify-between">
                <a href="{{ route('login') }}" class="flex items-center gap-3 text-xl font-bold text-white">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-gradient-to-br from-[#FFFDF9] to-[#F3E6E8] shadow-lg ring-1 ring-[#C9A24B]">
                        <img src="{{ asset('images/jenyagoo-logo.svg') }}" alt="JenyaGoo Logo" class="h-8 w-8 object-contain">
                    </span>
                    <span class="tracking-tight">JenyaGoo</span>
                </a>
            </div>

            <div class="relative max-w-xl">
                <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-[#C9A24B]/45 bg-[#430917]/70 px-3.5 py-1.5 text-[11px] font-semibold tracking-wide text-[#DFC57B] backdrop-blur">
                    <span class="h-2 w-2 rounded-full bg-[#C9A24B] animate-pulse"></span>
                    <span>{{ __('messages.auth.live_network_badge') }}</span>
                </div>
                <h1 class="text-5xl font-bold leading-tight tracking-tight text-white">Visibility for every shipment, from origin to destination.</h1>
                <div class="mt-4 h-0.5 w-20 bg-[#C9A24B]"></div>
                <p class="mt-5 max-w-lg text-lg leading-8 text-rose-100/85">Track ocean freight and cross-border road fleets for PT Mayora Indah Tbk in one unified cockpit.</p>

                <!-- Galaxy Mode World Network Telemetry Card (Matches Reference Style) -->
                <div class="galaxy-telemetry-card mt-7 rounded-2xl border border-cyan-400/25 bg-slate-950/65 p-5 shadow-2xl backdrop-blur-xl">
                    <div class="flex items-center justify-between border-b border-white/10 pb-3">
                        <div class="flex items-center gap-2 text-sm font-bold text-white">
                            <span class="text-cyan-400 inline-flex items-center"><x-icon name="globe" class="h-4 w-4" /></span>
                            <span>Mayora World Network Map</span>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/30 bg-emerald-500/15 px-2.5 py-0.5 text-[10px] font-bold tracking-wider text-emerald-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                            {{ __('messages.auth.network_online') }}
                        </span>
                    </div>
                    <div class="mt-4 grid grid-cols-3 gap-3 text-center">
                        <div class="rounded-xl border border-white/10 bg-white/5 px-3 py-2.5">
                            <div class="text-xl font-extrabold text-cyan-300">12+</div>
                            <div class="text-[11px] text-slate-300">Global Hubs</div>
                        </div>
                        <div class="rounded-xl border border-white/10 bg-white/5 px-3 py-2.5">
                            <div class="text-xl font-extrabold text-sky-300">2</div>
                            <div class="text-[11px] text-slate-300">Cargo Modes</div>
                        </div>
                        <div class="rounded-xl border border-white/10 bg-white/5 px-3 py-2.5">
                            <div class="text-xl font-extrabold text-emerald-300">24/7</div>
                            <div class="text-[11px] text-slate-300">Live Tracking</div>
                        </div>
                    </div>
                    <div class="mt-3.5 flex flex-wrap items-center gap-5 text-[11px] text-slate-300">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-cyan-400"></span> Sea Corridor</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-400"></span> Road Fleet</span>
                    </div>
                </div>

                <div class="mt-7 flex gap-3 text-sm text-slate-300">
                    <span class="rounded-full border border-white/15 bg-white/5 px-4 py-2 backdrop-blur">Shipment tracking</span>
                    <span class="rounded-full border border-white/15 bg-white/5 px-4 py-2 backdrop-blur">Exception management</span>
                </div>
            </div>

            <p class="relative text-xs text-white/80">Jenyago · PT Mayora Indah Tbk Global Logistics Platform</p>
        </section>

        <!-- Right Login / Customer Register Section -->
        <section class="flex items-center justify-center p-5 pt-16 sm:p-10 lg:pt-10">
            <div class="w-full max-w-lg">
                <a href="{{ route('login') }}" class="mobile-brand mb-6 flex items-center gap-3 text-lg font-bold text-[#5B0E20] lg:hidden">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-[#FFFDF9] to-[#F3E6E8] shadow-sm ring-1 ring-[#C9A24B]">
                        <img src="{{ asset('images/jenyagoo-logo.svg') }}" alt="JenyaGoo Logo" class="h-7 w-7 object-contain">
                    </span>
                    <span class="tracking-tight">JenyaGoo</span>
                </a>

                <div class="auth-card rounded-2xl border border-[#E8DFE1] border-t-4 border-t-[#B8963E] bg-white p-6 shadow-xl shadow-stone-200/70 sm:p-8 transition-all duration-300">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-widest text-[#7D1530]">{{ __('messages.rbac.login_welcome') }}</p>
                        <div class="flex flex-wrap items-center gap-1 text-[10px] font-bold">
                            @foreach(['id' => 'ID', 'en' => 'EN', 'zh' => 'ZH', 'es' => 'ES', 'ar' => 'AR', 'fr' => 'FR', 'ru' => 'RU'] as $locCode => $locLabel)
                                <a href="{{ route('locale.switch', $locCode) }}" class="rounded px-1.5 py-0.5 transition {{ app()->getLocale() === $locCode ? 'bg-[#5B0E20] text-white' : 'locale-pill-idle bg-stone-100 text-[#2A2A2A] hover:bg-stone-200' }}">{{ $locLabel }}</a>
                            @endforeach
                        </div>
                    </div>

                    <h2 class="mt-2 text-2xl font-bold text-[#2A2A2A] sm:text-3xl">{{ __('messages.rbac.login_title') }}</h2>
                    <p class="mt-1.5 text-sm text-stone-600">{{ __('messages.rbac.login_sub') }}</p>

                    <!-- Auth Mode Tabs: Sign In vs Customer Register -->
                    @php $activeTab = old('_auth_tab', request('tab') === 'register' ? 'register' : 'login'); @endphp
                    <div class="auth-tabs-wrap mt-5 grid grid-cols-2 rounded-xl bg-stone-100 p-1 text-xs font-bold">
                        <button type="button" id="btn-tab-login" onclick="switchAuthTab('login')"
                                class="inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 transition cursor-pointer {{ $activeTab === 'login' ? 'auth-tab-active bg-white text-[#5B0E20] shadow-sm border-b-2 border-[#B8963E]' : 'auth-tab-idle text-[#2A2A2A] hover:text-[#5B0E20]' }}">
                            <x-icon name="lock" class="h-3.5 w-3.5" /> {{ __('messages.auth.tab_login') }}
                        </button>
                        <button type="button" id="btn-tab-register" onclick="switchAuthTab('register')"
                                class="inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 transition cursor-pointer {{ $activeTab === 'register' ? 'auth-tab-active bg-white text-[#5B0E20] shadow-sm border-b-2 border-[#B8963E]' : 'auth-tab-idle text-[#2A2A2A] hover:text-[#5B0E20]' }}">
                            <x-icon name="building" class="h-3.5 w-3.5" /> {{ __('messages.auth.tab_customer_register') }}
                        </button>
                    </div>

                    @if($errors->any())
                        <div role="alert" class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Panel 1: Login Form -->
                    <form id="panel-login" method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4 {{ $activeTab === 'login' ? '' : 'hidden' }}">
                        @csrf
                        <input type="hidden" name="_auth_tab" value="login">
                        <div>
                            <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.email') }}</label>
                            <input id="email" name="email" type="email" value="{{ old('_auth_tab') !== 'register' ? old('email', 'admin@admin.com') : '' }}" autocomplete="username" required autofocus
                                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/15" placeholder="you@company.com">
                        </div>
                        <div>
                            <label for="password" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.password') }}</label>
                            <div class="relative">
                                <input id="password" name="password" type="password" value="password" autocomplete="current-password" required
                                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 pr-16 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/15" placeholder="{{ __('messages.auth.password_placeholder') }}">
                                <button type="button" onclick="togglePwd('password', this)" class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded px-2 py-1 text-[11px] font-bold text-slate-400 hover:bg-slate-100/20 hover:text-cyan-500 cursor-pointer">
                                    {{ __('messages.auth.show') }}
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <label class="flex items-center gap-2 text-[#2A2A2A] cursor-pointer">
                                <input type="checkbox" name="remember" value="1" checked class="rounded border-stone-300 text-[#7D1530] focus:ring-[#7D1530]">
                                <span>{{ __('messages.auth.remember_me') }}</span>
                            </label>
                            <button type="button" onclick="switchAuthTab('register')" class="font-semibold text-[#7D1530] hover:underline cursor-pointer">
                                {{ __('messages.auth.new_customer_cta') }}
                            </button>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-[#7D1530] px-4 py-3 text-sm font-semibold text-white shadow-md shadow-rose-950/20 hover:bg-[#5B0E20] focus:outline-none focus:ring-4 focus:ring-[#B8963E]/30 transition cursor-pointer">
                            {{ __('messages.auth.sign_in_btn') }}
                        </button>
                    </form>

                    <!-- Panel 2: Customer Registration Form -->
                    <form id="panel-register" method="POST" action="{{ route('register.customer') }}" class="mt-6 space-y-3.5 {{ $activeTab === 'register' ? '' : 'hidden' }}">
                        @csrf
                        <input type="hidden" name="_auth_tab" value="register">

                        <div class="register-hint-box rounded-lg border border-[#E8DFE1] bg-[#FAF4F5] px-3.5 py-2.5 text-xs text-[#5B0E20]">
                            {{ __('messages.auth.customer_register_hint') }}
                        </div>

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="reg_company_name" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.company_name') }}</label>
                                <input id="reg_company_name" name="company_name" type="text" value="{{ old('company_name') }}" required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/15"
                                       placeholder="{{ __('messages.auth.company_placeholder') }}">
                            </div>

                            <div>
                                <label for="reg_name" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.orderer_name') }}</label>
                                <input id="reg_name" name="name" type="text" value="{{ old('name') }}" required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/15"
                                       placeholder="{{ __('messages.auth.orderer_placeholder') }}">
                            </div>

                            <div>
                                <label for="reg_job_title" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.job_title') }}</label>
                                <input id="reg_job_title" name="job_title" type="text" value="{{ old('job_title') }}" required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/15"
                                       placeholder="{{ __('messages.auth.job_title_placeholder') }}">
                            </div>

                            <div>
                                <label for="reg_phone" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.phone') }}</label>
                                <input id="reg_phone" name="phone" type="tel" value="{{ old('phone') }}" required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/15"
                                       placeholder="{{ __('messages.auth.phone_placeholder') }}">
                            </div>

                            <div>
                                <label for="reg_email" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.email') }}</label>
                                <input id="reg_email" name="email" type="email" value="{{ old('_auth_tab') === 'register' ? old('email') : '' }}" required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/15"
                                       placeholder="buyer@company.com">
                            </div>

                            <div>
                                <label for="reg_password" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.password') }}</label>
                                <div class="relative">
                                    <input id="reg_password" name="password" type="password" required minlength="8"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 pr-14 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/15"
                                           placeholder="Min. 8 char">
                                    <button type="button" onclick="togglePwd('reg_password', this)" class="absolute right-2 top-1/2 -translate-y-1/2 rounded px-1.5 py-0.5 text-[10px] font-bold text-slate-400 hover:text-cyan-500 cursor-pointer">
                                        {{ __('messages.auth.show') }}
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label for="reg_password_confirmation" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.confirm_password') }}</label>
                                <input id="reg_password_confirmation" name="password_confirmation" type="password" required minlength="8"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-500/15"
                                       placeholder="••••••••">
                            </div>
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-[#5B0E20] px-4 py-3 text-sm font-semibold text-white shadow-md shadow-rose-950/20 hover:bg-[#430917] focus:outline-none focus:ring-4 focus:ring-[#B8963E]/30 border-b-2 border-[#C9A24B] transition cursor-pointer">
                            {{ __('messages.auth.register_customer_btn') }}
                        </button>
                    </form>

                    <div class="support-note mt-5 border-t border-stone-200 pt-3 text-center text-[11px] text-[#2A2A2A]/75">
                        {{ __('messages.auth.support_note') }}
                    </div>
                </div>

                <!-- 3-Role Demo Quick-Fill Card -->
                <div class="demo-card mt-5 rounded-xl border border-[#E8DFE1] bg-white/95 p-4 text-xs leading-5 text-[#2A2A2A] shadow-sm transition-all duration-300">
                    <div class="flex items-center justify-between border-b border-[#E8DFE1] pb-2 mb-2.5">
                        <span class="demo-title font-bold text-[#2A2A2A]">{{ __('messages.rbac.login_demo_title') }} <code class="rounded bg-stone-100 px-1.5 py-0.5 font-bold text-[#7D1530]">password</code></span>
                        <span class="rounded bg-[#F6EFE0] border border-[#C9A24B]/40 px-2 py-0.5 text-[10px] font-bold text-[#5B0E20]">3 Roles</span>
                    </div>
                    <div class="space-y-2">
                        <div class="demo-row flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 rounded-lg bg-[#FAF8F8] px-2.5 py-1.5 border border-[#E8DFE1]">
                            <div class="min-w-0 flex-1">
                                <span class="inline-block rounded bg-[#5B0E20] px-1.5 py-0.5 text-[10px] font-bold text-white uppercase">Admin</span>
                                <span class="demo-email ml-1 block sm:inline font-medium text-[#2A2A2A] truncate"><code>admin@cargotrace.mayora.co.id</code></span>
                            </div>
                            <button type="button" onclick="fillCreds('admin@cargotrace.mayora.co.id', 'password')" class="demo-fill-btn shrink-0 rounded bg-white border border-[#E8DFE1] hover:bg-[#FAF2F4] hover:border-[#B8963E] text-[#5B0E20] px-2.5 py-0.5 font-bold transition cursor-pointer">{{ __('messages.rbac.login_fill') }}</button>
                        </div>
                        <div class="demo-row flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 rounded-lg bg-[#FAF8F8] px-2.5 py-1.5 border border-[#E8DFE1]">
                            <div class="min-w-0 flex-1">
                                <span class="inline-block rounded bg-[#B8963E]/20 border border-[#B8963E]/40 px-1.5 py-0.5 text-[10px] font-bold text-[#5B0E20] uppercase">Operator</span>
                                <span class="demo-email ml-1 block sm:inline font-medium text-[#2A2A2A] truncate"><code>operator@cargotrace.mayora.co.id</code></span>
                            </div>
                            <button type="button" onclick="fillCreds('operator@cargotrace.mayora.co.id', 'password')" class="demo-fill-btn shrink-0 rounded bg-white border border-[#E8DFE1] hover:bg-[#FAF2F4] hover:border-[#B8963E] text-[#5B0E20] px-2.5 py-0.5 font-bold transition cursor-pointer">{{ __('messages.rbac.login_fill') }}</button>
                        </div>
                        <div class="demo-row flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 rounded-lg bg-[#FAF8F8] px-2.5 py-1.5 border border-[#E8DFE1]">
                            <div class="min-w-0 flex-1">
                                <span class="inline-block rounded bg-emerald-500/15 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 uppercase">Customer</span>
                                <span class="demo-email ml-1 block sm:inline font-medium text-[#2A2A2A] truncate"><code>buyer.philippines@puregold.com.ph</code></span>
                            </div>
                            <button type="button" onclick="fillCreds('buyer.philippines@puregold.com.ph', 'password')" class="demo-fill-btn shrink-0 rounded bg-white border border-[#E8DFE1] hover:bg-[#FAF2F4] hover:border-[#B8963E] text-[#5B0E20] px-2.5 py-0.5 font-bold transition cursor-pointer">{{ __('messages.rbac.login_fill') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script>
        const LOGIN_THEME_KEY = 'cargotrace_login_theme';
        const LABEL_GALAXY = @json(__('messages.auth.theme_galaxy'));
        const LABEL_LIGHT = @json(__('messages.auth.theme_light'));

        let loginGlobeInstance = null;
        let starfieldStarted = false;

        function initStarfield() {
            if (starfieldStarted) return;
            const canvas = document.getElementById('galaxy-stars-canvas');
            if (!canvas) return;
            starfieldStarted = true;

            const ctx = canvas.getContext('2d');
            let stars = [];

            function resize() {
                canvas.width = window.innerWidth;
                canvas.height = window.innerHeight;
                stars = Array.from({ length: 160 }, () => ({
                    x: Math.random() * canvas.width,
                    y: Math.random() * canvas.height,
                    r: Math.random() * 1.6 + 0.3,
                    alpha: Math.random() * 0.7 + 0.2,
                    speed: Math.random() * 0.015 + 0.004,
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

        function initLoginGlobe() {
            if (loginGlobeInstance || typeof Globe === 'undefined') return;
            const container = document.getElementById('login-globe-container');
            if (!container) return;

            const routes = [
                { startLat: -6.17, startLng: 106.82, endLat: 1.29, endLng: 103.85, color: ['#22d3ee', '#38bdf8'] },   // Jakarta -> Singapore (Sea)
                { startLat: -6.17, startLng: 106.82, endLat: 14.59, endLng: 120.98, color: ['#38bdf8', '#818cf8'] },  // Jakarta -> Manila (Air)
                { startLat: -6.17, startLng: 106.82, endLat: 35.67, endLng: 139.65, color: ['#22d3ee', '#6366f1'] },  // Jakarta -> Tokyo
                { startLat: -6.17, startLng: 106.82, endLat: 25.20, endLng: 55.27, color: ['#38bdf8', '#f59e0b'] },   // Jakarta -> Dubai
                { startLat: -6.17, startLng: 106.82, endLat: 51.92, endLng: 4.47, color: ['#22d3ee', '#34d399'] },    // Jakarta -> Rotterdam
                { startLat: -6.17, startLng: 106.82, endLat: 34.05, endLng: -118.24, color: ['#818cf8', '#22d3ee'] }, // Jakarta -> Los Angeles
            ];

            const hubs = [
                { lat: -6.17, lng: 106.82, size: 0.7, color: '#22d3ee' },
                { lat: 1.29, lng: 103.85, size: 0.5, color: '#38bdf8' },
                { lat: 14.59, lng: 120.98, size: 0.5, color: '#818cf8' },
                { lat: 35.67, lng: 139.65, size: 0.5, color: '#38bdf8' },
                { lat: 25.20, lng: 55.27, size: 0.5, color: '#f59e0b' },
                { lat: 51.92, lng: 4.47, size: 0.5, color: '#34d399' },
                { lat: 34.05, lng: -118.24, size: 0.5, color: '#22d3ee' },
            ];

            loginGlobeInstance = Globe()(container)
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
                .arcStroke(0.65)
                .pointsData(hubs)
                .pointAltitude(0.02)
                .pointRadius('size')
                .pointColor('color');

            loginGlobeInstance.pointOfView({ lat: 5, lng: 112, altitude: 2.05 }, 0);

            const controls = loginGlobeInstance.controls();
            controls.target.set(0, 0, 0);
            controls.update();
            controls.autoRotate = true;
            controls.autoRotateSpeed = 0.55;
            controls.enableZoom = false;

            requestAnimationFrame(() => {
                container.classList.add('is-ready');
            });

            const syncLoginGlobeSize = () => {
                if (!loginGlobeInstance) return;
                const w = container.clientWidth || window.innerWidth;
                const h = container.clientHeight || window.innerHeight;
                loginGlobeInstance.width(w).height(h);
                controls.target.set(0, 0, 0);
                controls.update();
            };
            window.addEventListener('resize', syncLoginGlobeSize);
            if (typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(syncLoginGlobeSize).observe(container);
            }
        }

        let loginThemeTransitionTimer = null;
        function applyLoginTheme(theme, options = {}) {
            const isGalaxy = theme === 'galaxy';
            const animate = options.animate === true;

            if (animate) {
                document.body.classList.add('theme-transitioning');
                if (loginThemeTransitionTimer) {
                    clearTimeout(loginThemeTransitionTimer);
                }
                void document.body.offsetWidth;
            }

            document.body.classList.toggle('theme-galaxy', isGalaxy);
            document.body.classList.toggle('theme-light', !isGalaxy);

            const toggleBtn = document.getElementById('btn-theme-toggle');
            const icon = document.getElementById('theme-toggle-icon');
            const label = document.getElementById('theme-toggle-label');

            if (isGalaxy) {
                icon.innerHTML = '<svg class="h-4 w-4 text-amber-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.9 4.9 1.4 1.4"/><path d="m17.7 17.7 1.4 1.4"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m4.9 19.1 1.4-1.4"/><path d="m17.7 6.3 1.4-1.4"/></svg>';
                label.textContent = LABEL_LIGHT;
                toggleBtn.classList.remove('bg-white/95', 'text-slate-800', 'border-slate-300/80');
                toggleBtn.classList.add('bg-slate-900/85', 'text-cyan-200', 'border-cyan-400/40');
                initStarfield();
                initLoginGlobe();
            } else {
                icon.innerHTML = '<svg class="h-4 w-4 text-[#7D1530]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.6 4.4L6 9l4.4 1.6L12 15l1.6-4.4L18 9l-4.4-1.6L12 3Z"/><path d="M5 17l-.8 2.2L2 20l2.2.8L5 23l.8-2.2L8 20l-2.2-.8L5 17Z"/></svg>';
                label.textContent = LABEL_GALAXY;
                toggleBtn.classList.add('bg-white/95', 'text-slate-800', 'border-slate-300/80');
                toggleBtn.classList.remove('bg-slate-900/85', 'text-cyan-200', 'border-cyan-400/40');
            }

            if (animate) {
                loginThemeTransitionTimer = setTimeout(() => {
                    document.body.classList.remove('theme-transitioning');
                }, 620);
            }

            try {
                localStorage.setItem(LOGIN_THEME_KEY, isGalaxy ? 'galaxy' : 'light');
            } catch (e) {}
        }

        let loginThemeLockUntil = 0;
        function toggleLoginTheme() {
            const now = Date.now();
            if (now < loginThemeLockUntil) return;
            loginThemeLockUntil = now + 580;
            const isCurrentlyGalaxy = document.body.classList.contains('theme-galaxy');
            applyLoginTheme(isCurrentlyGalaxy ? 'light' : 'galaxy', { animate: true });
        }

        function switchAuthTab(tab) {
            const loginPanel = document.getElementById('panel-login');
            const regPanel = document.getElementById('panel-register');
            const loginBtn = document.getElementById('btn-tab-login');
            const regBtn = document.getElementById('btn-tab-register');

            if (tab === 'register') {
                loginPanel.classList.add('hidden');
                regPanel.classList.remove('hidden');
                regBtn.classList.add('auth-tab-active', 'bg-white', 'text-[#5B0E20]', 'shadow-sm', 'border-b-2', 'border-[#B8963E]');
                regBtn.classList.remove('auth-tab-idle', 'text-[#2A2A2A]');
                loginBtn.classList.remove('auth-tab-active', 'bg-white', 'text-[#5B0E20]', 'shadow-sm', 'border-b-2', 'border-[#B8963E]');
                loginBtn.classList.add('auth-tab-idle', 'text-[#2A2A2A]');
            } else {
                regPanel.classList.add('hidden');
                loginPanel.classList.remove('hidden');
                loginBtn.classList.add('auth-tab-active', 'bg-white', 'text-[#5B0E20]', 'shadow-sm', 'border-b-2', 'border-[#B8963E]');
                loginBtn.classList.remove('auth-tab-idle', 'text-[#2A2A2A]');
                regBtn.classList.remove('auth-tab-active', 'bg-white', 'text-[#5B0E20]', 'shadow-sm', 'border-b-2', 'border-[#B8963E]');
                regBtn.classList.add('auth-tab-idle', 'text-[#2A2A2A]');
            }
        }

        function togglePwd(id, btn) {
            const input = document.getElementById(id);
            if (!input) return;
            const isPwd = input.type === 'password';
            input.type = isPwd ? 'text' : 'password';
            btn.textContent = isPwd ? @json(__('messages.auth.hide')) : @json(__('messages.auth.show'));
        }

        function fillCreds(email, password) {
            switchAuthTab('login');
            document.getElementById('email').value = email;
            document.getElementById('password').value = password;
        }

        document.addEventListener('DOMContentLoaded', () => {
            let saved = 'light';
            try {
                saved = localStorage.getItem(LOGIN_THEME_KEY) || 'light';
            } catch (e) {}
            applyLoginTheme(saved, { animate: false });
        });
    </script>
</body>
</html>
