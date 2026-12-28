<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl" data-emoji-base="{{ asset('emojis/twemoji') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ ($title ?? null) ? $title.' - ' : '' }}{{ config('app.name', 'ChatRoom') }}</title>
    @include('layouts.head')
    @livewireStyles
</head>
<body>
    <div class="shell">
        <header class="topbar">
            <a class="icon-btn" href="{{ $back ?? route('home') }}" data-back aria-label="بازگشت" title="بازگشت">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
            </a>
            <a class="brand" href="{{ route('home') }}" wire:navigate>
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/></svg>
                </span>
                <span class="brand-name">ChatRoom</span>
            </a>
            <nav class="topbar-end">
                @can('admin.access')
                    <a class="nav-link {{ request()->routeIs('admin.*') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}">مدیریت</a>
                @endcan
                @cannot('admin.access')
                    @if (\App\Support\Access::needsSetup())
                        <a class="nav-link" href="{{ route('setup') }}">راه‌اندازی مدیر</a>
                    @endif
                @endcannot
                <button class="icon-btn" type="button" data-theme-toggle aria-label="تغییر پوسته" title="تغییر پوسته">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                </button>
                <a class="user-chip" href="{{ route('profile.edit') }}" title="تنظیمات حساب">
                    <x-avatar :user="auth()->user()" size="sm" />
                    <span class="user-name">{{ auth()->user()->name }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="icon-btn" type="submit" aria-label="خروج" title="خروج">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                    </button>
                </form>
            </nav>
        </header>
        @php($purge = \App\Models\ChatSetting::current())
        @if ($purge->purge_enabled && $purge->purge_show_countdown && $purge->purge_at?->isFuture())
            <div class="purge-banner" data-purge-at="{{ $purge->purge_at->toIso8601String() }}" role="status">
                <span aria-hidden="true">⏳</span>
                <span>همهٔ پیام‌ها پاک می‌شوند — <b data-purge-left>…</b> مانده است</span>
                <small>({{ \App\Support\ChatTime::dateTime($purge->purge_at) }})</small>
                <button class="purge-close" type="button" data-purge-close aria-label="بستن شمارنده" title="بستن">×</button>
            </div>
        @endif
        <main class="main">{{ $slot }}</main>
    </div>
    <div class="toast-host" data-toast-host aria-live="polite"></div>
    @if (session('status'))<script>window.__flash = @json(session('status'));</script>@endif
    @livewireScripts
</body>
</html>
