<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') - {{ config('app.name', 'ChatRoom') }}</title>
    @include('layouts._head')
</head>
<body>
    <div class="auth">
        <aside class="auth-art">
            <a class="brand" href="{{ url('/') }}">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/></svg>
                </span>
                <span class="brand-name">ChatRoom</span>
            </a>
            <div class="auth-copy">
                <h1>گفتگو، ساده و سریع</h1>
                <p>با دوستان و همکارانت چت کن، گروه بساز و فایل بفرست.</p>
            </div>
        </aside>
        <section class="auth-panel">
            <div class="auth-card">
                <a class="icon-btn auth-back" href="@yield('back', url('/'))" data-back aria-label="بازگشت" title="بازگشت">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                </a>
                @if (session('status'))<div class="notice notice-ok">{{ session('status') }}</div>@endif
                @if (session('notice'))<div class="notice notice-warn">{{ session('notice') }}</div>@endif
                @yield('content')
            </div>
        </section>
    </div>
</body>
</html>
