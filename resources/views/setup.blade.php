@extends('layouts.auth')
@section('title', 'راه‌اندازی مدیر')
@section('back', route('home'))
@section('content')
    <h2>راه‌اندازی مدیر اصلی</h2>
    <p class="auth-sub">هنوز هیچ مدیری وجود ندارد. با این کار حساب فعلی ({{ auth()->user()->email }}) مدیر اصلی می‌شود.</p>
    @if ($errors->any())<div class="notice notice-err">{{ $errors->first() }}</div>@endif

    @if (! $allowed)
        <div class="notice notice-warn">چند حساب وجود دارد. برای امنیت، در فایل <code dir="ltr">.env</code> خط <code dir="ltr">ADMIN_SETUP_KEY=یک-رمز-دلخواه</code> را اضافه کن و دوباره همین صفحه را باز کن.</div>
    @else
        <form method="POST" action="{{ route('setup.store') }}">
            @csrf
            @if ($needsKey)
                <label class="field"><span>کلید راه‌اندازی (ADMIN_SETUP_KEY)</span><input class="input" type="password" name="key" required dir="ltr" autocomplete="off"></label>
            @endif
            <button class="btn btn-primary btn-block" type="submit">من مدیر اصلی هستم</button>
        </form>
    @endif
@endsection
