@extends('layouts.auth')
@section('title', 'ورود')
@section('content')
    <h2>خوش برگشتی 👋</h2>
    <p class="auth-sub">برای ادامه وارد حسابت شو.</p>

    @unless (\App\Models\ChatSetting::current()->login_enabled)
        <div class="notice notice-warn">ورود کاربران موقتاً غیرفعال است.</div>
    @endunless
    @if ($errors->any())<div class="notice notice-err">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <div class="field auth-field">
            <label for="login-email">ایمیل</label>
            <div class="auth-input">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3.5 7 8.5 6 8.5-6"/></svg>
                <input class="input" id="login-email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" dir="ltr" placeholder="you@example.com">
            </div>
        </div>
        <div class="field auth-field">
            <label for="login-password">رمز عبور</label>
            <div class="auth-input is-pass">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="3"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                <input class="input" id="login-password" type="password" name="password" required autocomplete="current-password" dir="ltr" placeholder="••••••••">
                <button class="auth-eye" type="button" data-pass-toggle="#login-password" aria-label="نمایش رمز عبور" aria-pressed="false">
                    <svg class="eye-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 3 18 18"/><path d="M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.5 6.6C3.8 8.3 2 12 2 12s3.6 7 10 7c1.8 0 3.4-.5 4.8-1.3"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
        </div>
        <div class="auth-row">
            <label class="check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> مرا به خاطر بسپار</label>
            @if (Route::has('password.request'))<a href="{{ route('password.request') }}">رمز را فراموش کردی؟</a>@endif
        </div>
        <button class="btn btn-primary btn-block auth-submit" type="submit" data-test="login-button">
            ورود
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m11 18-6-6 6-6"/></svg>
        </button>
    </form>

    @if (Route::has('register') && \App\Models\ChatSetting::current()->registration_enabled)
        <p class="auth-foot">حساب نداری؟ <a href="{{ route('register') }}">ثبت‌نام</a></p>
    @endif
    <p class="auth-trust">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4.5 6v6c0 4.4 3.2 7.7 7.5 9 4.3-1.3 7.5-4.6 7.5-9V6z"/><path d="m9 12 2.2 2.2L15.2 10"/></svg>
        ورود امن و محافظت‌شده.
    </p>
@endsection
