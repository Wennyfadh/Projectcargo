@extends('layouts.app')

@section('title', __('messages.page_titles.customer_profile'))
@section('page-title', __('messages.nav.customer_profile'))

@section('content')
<div class="mx-auto max-w-2xl space-y-6 p-5 md:p-8">
    <div>
        <h2 class="text-2xl font-bold text-slate-900">{{ __('messages.nav.customer_profile') }}</h2>
        <p class="text-sm text-slate-500">Informasi akun mitra pembeli produk PT Mayora Indah Tbk.</p>
    </div>

    @if(session('status'))
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
            <x-icon name="check-circle" class="h-4 w-4 text-emerald-600" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('customer.profile.update') }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')

        <div>
            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">Email Akun</label>
            <input value="{{ $user->email }}" disabled class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-500">
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.orderer_name') }}</label>
            <input name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.company_name') }}</label>
            <input name="company_name" value="{{ old('company_name', $user->company_name) }}" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.job_title') }}</label>
            <input name="job_title" value="{{ old('job_title', $user->job_title) }}" placeholder="{{ __('messages.auth.job_title_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
        </div>

        <div>
            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('messages.auth.phone') }}</label>
            <input name="phone" value="{{ old('phone', $user->phone) }}" placeholder="{{ __('messages.auth.phone_placeholder') }}" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm">
        </div>

        <div class="flex justify-end border-t border-slate-100 pt-4">
            <button type="submit" class="rounded-xl bg-ocean-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-ocean-700 cursor-pointer">
                Simpan Profil
            </button>
        </div>
    </form>
</div>
@endsection
