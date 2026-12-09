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
        <label class="field"><span>ایمیل</span><input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" dir="ltr"></label>
        <label class="field"><span>رمز عبور</span><input class="input" type="password" name="password" required autocomplete="current-password" dir="ltr"></label>
        <div class="auth-row">
            <label class="check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> مرا به خاطر بسپار</label>
            @if (Route::has('password.request'))<a href="{{ route('password.request') }}">رمز را فراموش کردی؟</a>@endif
        </div>
        <button class="btn btn-primary btn-block" type="submit" data-test="login-button">ورود</button>
    </form>

    @if (Route::has('register') && \App\Models\ChatSetting::current()->registration_enabled)
        <p class="auth-foot">حساب نداری؟ <a href="{{ route('register') }}">ثبت‌نام</a></p>
    @endif
@endsection
