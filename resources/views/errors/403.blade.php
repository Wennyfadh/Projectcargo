@extends('layouts.app')

@section('title', __('messages.rbac.forbidden_title'))
@section('page-title', __('messages.rbac.forbidden_title'))

@section('content')
<div class="flex min-h-[60vh] items-center justify-center p-6">
    <div class="max-w-md rounded-2xl border border-rose-200 bg-white p-8 text-center shadow-sm">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-100 text-rose-700">
            <x-icon name="shield" class="h-7 w-7" />
        </div>
        <h2 class="text-xl font-extrabold text-slate-900">{{ __('messages.rbac.forbidden_title') }}</h2>
        <p class="mt-2 text-sm text-slate-600">{{ __('messages.rbac.forbidden_desc') }}</p>
        <a href="{{ route(auth()->user()->homeRouteName()) }}" class="mt-6 inline-flex items-center gap-2 rounded-xl bg-ocean-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-ocean-700">
            <span>← {{ __('messages.rbac.back_home') }}</span>
        </a>
    </div>
</div>
@endsection
