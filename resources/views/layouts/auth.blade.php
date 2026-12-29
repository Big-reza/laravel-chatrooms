<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title')</title>
    @include('layouts.head')
</head>
<body>
    <main class="auth">
        <span class="auth-bg" aria-hidden="true">
            <i class="auth-orb auth-orb-1"></i>
            <i class="auth-orb auth-orb-2"></i>
            <i class="auth-orb auth-orb-3"></i>
        </span>
        <div class="auth-card">
            <div class="auth-card-top">
                <a class="icon-btn auth-back" href="@yield('back', url('/'))" data-back aria-label="بازگشت" title="بازگشت">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            </div>
            @if (session('status'))<div class="notice notice-ok">{{ session('status') }}</div>@endif
            @if (session('notice'))<div class="notice notice-warn">{{ session('notice') }}</div>@endif
            @yield('content')
        </div>
    </main>
</body>
</html>
