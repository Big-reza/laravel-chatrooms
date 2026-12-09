@extends('layouts.auth')
@section('title', 'فراموشی رمز')
@section('back', route('login'))
@section('content')
    <h2>فراموشی رمز عبور</h2>
    <p class="auth-sub">ایمیلت را بنویس تا لینک بازیابی برایت ارسال شود.</p>
    @if ($errors->any())<div class="notice notice-err">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label class="field"><span>ایمیل</span><input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus dir="ltr"></label>
        <button class="btn btn-primary btn-block" type="submit">ارسال لینک بازیابی</button>
    </form>
    <p class="auth-foot"><a href="{{ route('login') }}">بازگشت به ورود</a></p>
@endsection
