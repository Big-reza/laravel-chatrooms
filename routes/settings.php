<?php

use App\Livewire\Settings\Profile;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::redirect('settings', 'settings/profile');
    Route::livewire('settings/profile', Profile::class)->name('profile.edit');
});
