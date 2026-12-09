@extends('layouts.auth')
@section('title', 'ثبت‌نام')
@section('back', route('login'))
@section('content')
    <h2>ساخت حساب</h2>
    <p class="auth-sub">اطلاعاتت را وارد کن تا شروع کنیم.</p>
    @if ($errors->any())<div class="notice notice-err">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <label class="field"><span>نام</span><input class="input" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"></label>
        <label class="field"><span>ایمیل</span><input class="input" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" dir="ltr"></label>
        <label class="field"><span>رمز عبور</span><input class="input" type="password" name="password" required autocomplete="new-password" dir="ltr"></label>
        <label class="field"><span>تکرار رمز عبور</span><input class="input" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr"></label>
        <button class="btn btn-primary btn-block" type="submit">ساخت حساب</button>
    </form>
    <p class="auth-foot">حساب داری؟ <a href="{{ route('login') }}">ورود</a></p>
@endsection
