<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in · CargoTrace</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body{font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}</style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800">
    <main class="grid min-h-screen lg:grid-cols-2">
        <section class="relative hidden overflow-hidden bg-[#0b2036] p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="absolute -right-32 -top-32 h-96 w-96 rounded-full border border-cyan-300/20"></div>
            <div class="absolute -right-16 -top-16 h-64 w-64 rounded-full border border-cyan-300/20"></div>
            <a href="{{ route('login') }}" class="relative flex items-center gap-3 text-xl font-bold"><span class="grid h-11 w-11 place-items-center rounded-xl bg-cyan-600">CT</span> CargoTrace</a>
            <div class="relative max-w-xl">
                <p class="mb-4 text-xs font-bold uppercase tracking-[.25em] text-cyan-300">Mayora global logistics</p>
                <h1 class="text-5xl font-bold leading-tight">Visibility for every shipment, from origin to destination.</h1>
                <p class="mt-5 max-w-lg text-lg leading-8 text-slate-300">Track ocean freight, monitor delivery performance, and keep your logistics team aligned in one place.</p>
                <div class="mt-9 flex gap-3 text-sm text-slate-300"><span class="rounded-full border border-white/15 px-4 py-2">Shipment tracking</span><span class="rounded-full border border-white/15 px-4 py-2">Exception management</span></div>
            </div>
            <p class="relative text-xs text-slate-400">CargoTrace · Shipment visibility platform</p>
        </section>
        <section class="flex items-center justify-center p-5 sm:p-10">
            <div class="w-full max-w-lg">
                <a href="{{ route('login') }}" class="mb-8 flex items-center gap-3 text-lg font-bold text-[#0b2036] lg:hidden"><span class="grid h-10 w-10 place-items-center rounded-xl bg-cyan-700 text-white">CT</span> CargoTrace</a>
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-slate-200/60 sm:p-8">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-widest text-cyan-700">{{ __('messages.rbac.login_welcome') }}</p>
                        <div class="flex flex-wrap items-center gap-1 text-[10px] font-bold">
                            @foreach(['id' => 'ID', 'en' => 'EN', 'zh' => 'ZH', 'es' => 'ES', 'ar' => 'AR', 'fr' => 'FR', 'ru' => 'RU'] as $locCode => $locLabel)
                                <a href="{{ route('locale.switch', $locCode) }}" class="rounded px-1.5 py-0.5 {{ app()->getLocale() === $locCode ? 'bg-cyan-700 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">{{ $locLabel }}</a>
                            @endforeach
                        </div>
                    </div>

                    <h2 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">{{ __('messages.rbac.login_title') }}</h2>
                    <p class="mt-1.5 text-sm text-slate-500">{{ __('messages.rbac.login_sub') }}</p>

                    <!-- Auth Mode Tabs: Sign In vs Customer Register -->
                    @php $activeTab = old('_auth_tab', request('tab') === 'register' ? 'register' : 'login'); @endphp
                    <div class="mt-5 grid grid-cols-2 rounded-xl bg-slate-100 p-1 text-xs font-bold">
                        <button type="button" id="btn-tab-login" onclick="switchAuthTab('login')"
                                class="rounded-lg px-3 py-2 transition cursor-pointer {{ $activeTab === 'login' ? 'bg-white text-cyan-800 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                            🔐 {{ __('messages.auth.tab_login') }}
                        </button>
                        <button type="button" id="btn-tab-register" onclick="switchAuthTab('register')"
                                class="rounded-lg px-3 py-2 transition cursor-pointer {{ $activeTab === 'register' ? 'bg-white text-cyan-800 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                            🏢 {{ __('messages.auth.tab_customer_register') }}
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
                                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-cyan-600 focus:ring-4 focus:ring-cyan-600/10" placeholder="you@company.com">
                        </div>
                        <div>
                            <label for="password" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.password') }}</label>
                            <div class="relative">
                                <input id="password" name="password" type="password" value="password" autocomplete="current-password" required
                                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 pr-16 text-sm outline-none transition focus:border-cyan-600 focus:ring-4 focus:ring-cyan-600/10" placeholder="{{ __('messages.auth.password_placeholder') }}">
                                <button type="button" onclick="togglePwd('password', this)" class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded px-2 py-1 text-[11px] font-bold text-slate-500 hover:bg-slate-100 hover:text-slate-800 cursor-pointer">
                                    {{ __('messages.auth.show') }}
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <label class="flex items-center gap-2 text-slate-600 cursor-pointer">
                                <input type="checkbox" name="remember" value="1" checked class="rounded border-slate-300 text-cyan-700 focus:ring-cyan-600">
                                {{ __('messages.auth.remember_me') }}
                            </label>
                            <button type="button" onclick="switchAuthTab('register')" class="font-semibold text-cyan-700 hover:underline cursor-pointer">
                                {{ __('messages.auth.new_customer_cta') }}
                            </button>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-cyan-700 px-4 py-3 text-sm font-semibold text-white shadow-md shadow-cyan-900/15 hover:bg-cyan-800 focus:outline-none focus:ring-4 focus:ring-cyan-700/20 transition cursor-pointer">
                            {{ __('messages.auth.sign_in_btn') }}
                        </button>
                    </form>

                    <!-- Panel 2: Customer Registration Form -->
                    <form id="panel-register" method="POST" action="{{ route('register.customer') }}" class="mt-6 space-y-3.5 {{ $activeTab === 'register' ? '' : 'hidden' }}">
                        @csrf
                        <input type="hidden" name="_auth_tab" value="register">

                        <div class="rounded-lg border border-cyan-100 bg-cyan-50/70 px-3.5 py-2.5 text-xs text-cyan-900">
                            {{ __('messages.auth.customer_register_hint') }}
                        </div>

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="reg_company_name" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.company_name') }}</label>
                                <input id="reg_company_name" name="company_name" type="text" value="{{ old('company_name') }}" required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-cyan-600 focus:ring-4 focus:ring-cyan-600/10"
                                       placeholder="{{ __('messages.auth.company_placeholder') }}">
                            </div>

                            <div>
                                <label for="reg_name" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.orderer_name') }}</label>
                                <input id="reg_name" name="name" type="text" value="{{ old('name') }}" required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-cyan-600 focus:ring-4 focus:ring-cyan-600/10"
                                       placeholder="{{ __('messages.auth.orderer_placeholder') }}">
                            </div>

                            <div>
                                <label for="reg_job_title" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.job_title') }}</label>
                                <input id="reg_job_title" name="job_title" type="text" value="{{ old('job_title') }}" required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-cyan-600 focus:ring-4 focus:ring-cyan-600/10"
                                       placeholder="{{ __('messages.auth.job_title_placeholder') }}">
                            </div>

                            <div>
                                <label for="reg_phone" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.phone') }}</label>
                                <input id="reg_phone" name="phone" type="tel" value="{{ old('phone') }}" required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-cyan-600 focus:ring-4 focus:ring-cyan-600/10"
                                       placeholder="{{ __('messages.auth.phone_placeholder') }}">
                            </div>

                            <div>
                                <label for="reg_email" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.email') }}</label>
                                <input id="reg_email" name="email" type="email" value="{{ old('_auth_tab') === 'register' ? old('email') : '' }}" required
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-cyan-600 focus:ring-4 focus:ring-cyan-600/10"
                                       placeholder="buyer@company.com">
                            </div>

                            <div>
                                <label for="reg_password" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.password') }}</label>
                                <div class="relative">
                                    <input id="reg_password" name="password" type="password" required minlength="8"
                                           class="w-full rounded-lg border border-slate-300 px-3 py-2 pr-14 text-sm outline-none transition focus:border-cyan-600 focus:ring-4 focus:ring-cyan-600/10"
                                           placeholder="Min. 8 char">
                                    <button type="button" onclick="togglePwd('reg_password', this)" class="absolute right-2 top-1/2 -translate-y-1/2 rounded px-1.5 py-0.5 text-[10px] font-bold text-slate-500 hover:bg-slate-100 cursor-pointer">
                                        {{ __('messages.auth.show') }}
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label for="reg_password_confirmation" class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.confirm_password') }}</label>
                                <input id="reg_password_confirmation" name="password_confirmation" type="password" required minlength="8"
                                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none transition focus:border-cyan-600 focus:ring-4 focus:ring-cyan-600/10"
                                       placeholder="••••••••">
                            </div>
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-md shadow-emerald-900/15 hover:bg-emerald-700 focus:outline-none focus:ring-4 focus:ring-emerald-700/20 transition cursor-pointer">
                            {{ __('messages.auth.register_customer_btn') }}
                        </button>
                    </form>

                    <div class="mt-5 border-t border-slate-100 pt-3 text-center text-[11px] text-slate-500">
                        {{ __('messages.auth.support_note') }}
                    </div>
                </div>
                <div class="mt-5 rounded-xl border border-slate-200 bg-white/90 p-4 text-xs leading-5 text-slate-600 shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2 mb-2.5">
                        <span class="font-bold text-slate-800">{{ __('messages.rbac.login_demo_title') }} <code class="rounded bg-slate-100 px-1.5 py-0.5 font-bold text-cyan-800">password</code></span>
                        <span class="rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">3 Roles</span>
                    </div>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-2.5 py-1.5 border border-slate-100">
                            <div class="min-w-0">
                                <span class="inline-block rounded bg-indigo-100 px-1.5 py-0.5 text-[10px] font-bold text-indigo-800 uppercase">Admin</span>
                                <span class="ml-1 font-medium text-slate-700 truncate"><code>admin@cargotrace.mayora.co.id</code></span>
                            </div>
                            <button type="button" onclick="fillCreds('admin@cargotrace.mayora.co.id', 'password')" class="shrink-0 rounded bg-white border border-slate-200 hover:bg-cyan-50 hover:border-cyan-300 text-cyan-800 px-2.5 py-0.5 font-bold transition cursor-pointer">{{ __('messages.rbac.login_fill') }}</button>
                        </div>
                        <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-2.5 py-1.5 border border-slate-100">
                            <div class="min-w-0">
                                <span class="inline-block rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 uppercase">Operator</span>
                                <span class="ml-1 font-medium text-slate-700 truncate"><code>operator@cargotrace.mayora.co.id</code></span>
                            </div>
                            <button type="button" onclick="fillCreds('operator@cargotrace.mayora.co.id', 'password')" class="shrink-0 rounded bg-white border border-slate-200 hover:bg-cyan-50 hover:border-cyan-300 text-cyan-800 px-2.5 py-0.5 font-bold transition cursor-pointer">{{ __('messages.rbac.login_fill') }}</button>
                        </div>
                        <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-2.5 py-1.5 border border-slate-100">
                            <div class="min-w-0">
                                <span class="inline-block rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800 uppercase">Customer</span>
                                <span class="ml-1 font-medium text-slate-700 truncate"><code>buyer.philippines@puregold.com.ph</code></span>
                            </div>
                            <button type="button" onclick="fillCreds('buyer.philippines@puregold.com.ph', 'password')" class="shrink-0 rounded bg-white border border-slate-200 hover:bg-cyan-50 hover:border-cyan-300 text-cyan-800 px-2.5 py-0.5 font-bold transition cursor-pointer">{{ __('messages.rbac.login_fill') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script>
        function switchAuthTab(tab) {
            const loginPanel = document.getElementById('panel-login');
            const regPanel = document.getElementById('panel-register');
            const loginBtn = document.getElementById('btn-tab-login');
            const regBtn = document.getElementById('btn-tab-register');

            if (tab === 'register') {
                loginPanel.classList.add('hidden');
                regPanel.classList.remove('hidden');
                regBtn.classList.add('bg-white', 'text-cyan-800', 'shadow-sm');
                regBtn.classList.remove('text-slate-600');
                loginBtn.classList.remove('bg-white', 'text-cyan-800', 'shadow-sm');
                loginBtn.classList.add('text-slate-600');
            } else {
                regPanel.classList.add('hidden');
                loginPanel.classList.remove('hidden');
                loginBtn.classList.add('bg-white', 'text-cyan-800', 'shadow-sm');
                loginBtn.classList.remove('text-slate-600');
                regBtn.classList.remove('bg-white', 'text-cyan-800', 'shadow-sm');
                regBtn.classList.add('text-slate-600');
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
    </script>
</body>
</html>
