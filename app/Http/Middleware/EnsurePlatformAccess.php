<?php

namespace App\Http\Middleware;

use App\Models\ChatSetting;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

/** Enforces the login/registration switches and blocks deactivated accounts. */
class EnsurePlatformAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = ChatSetting::current();

        if ($request->routeIs('register', 'register.store') && ! $settings->registration_enabled) {
            return redirect()->route('login')->with('notice', 'ثبت‌نام فعلاً بسته است.');
        }

        if ($request->routeIs('login.store')) {
            $email = mb_strtolower((string) $request->input('email'));
            $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();

            // Staff with panel access may always sign in.
            if (! $settings->login_enabled && ! $user?->can('admin.access')) {
                return back()->withInput($request->only('email'))
                    ->withErrors(['email' => 'ورود کاربران موقتاً غیرفعال است.']);
            }

            if ($user && ! $user->is_active && Hash::check((string) $request->input('password'), $user->password)) {
                return back()->withInput($request->only('email'))
                    ->withErrors(['email' => 'این حساب توسط مدیر غیرفعال شده است.']);
            }
        }

        if (($user = $request->user()) && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('notice', 'حساب شما غیرفعال شده است.');
        }

        return $next($request);
    }
}
