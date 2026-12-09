@extends('layouts.auth')
@section('title', 'بازنشانی رمز')
@section('back', route('login'))
@section('content')
    <h2>رمز عبور جدید</h2>
    <p class="auth-sub">یک رمز تازه برای حسابت انتخاب کن.</p>
    @if ($errors->any())<div class="notice notice-err">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ request()->route('token') }}">
        <label class="field"><span>ایمیل</span><input class="input" type="email" name="email" value="{{ request('email', old('email')) }}" required dir="ltr"></label>
        <label class="field"><span>رمز جدید</span><input class="input" type="password" name="password" required autocomplete="new-password" dir="ltr"></label>
        <label class="field"><span>تکرار رمز جدید</span><input class="input" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr"></label>
        <button class="btn btn-primary btn-block" type="submit">ذخیرهٔ رمز</button>
    </form>
@endsection
