<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Access;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * First-run setup: lets the first account claim the main-admin role from the browser
 * (for hosts without SSH). It closes itself as soon as an admin exists.
 *
 * Safety: if ADMIN_SETUP_KEY is set in .env, it must be entered. If it is not set,
 * claiming only works while exactly one account exists (yours).
 */
class SetupController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (! Access::needsSetup()) {
            return redirect()->route('home');
        }

        return view('setup', [
            'needsKey' => $this->setupKey() !== null,
            'allowed' => $this->setupKey() !== null || User::query()->count() === 1,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! Access::needsSetup()) {
            return redirect()->route('home');
        }

        $key = $this->setupKey();

        if ($key !== null) {
            $given = (string) $request->input('key', '');
            if (! hash_equals($key, $given)) {
                return back()->withErrors(['key' => 'کلید راه‌اندازی درست نیست.']);
            }
        } elseif (User::query()->count() !== 1) {
            return back()->withErrors(['key' => 'چند حساب وجود دارد؛ برای امنیت باید ADMIN_SETUP_KEY را در فایل .env بگذاری.']);
        }

        Access::makeAdmin($request->user());

        return redirect()->route('admin.dashboard')->with('status', 'تو حالا مدیر اصلی هستی.');
    }

    private function setupKey(): ?string
    {
        $key = config('app.setup_key') ?? env('ADMIN_SETUP_KEY');

        return is_string($key) && $key !== '' ? $key : null;
    }
}
