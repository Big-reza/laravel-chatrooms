<?php

namespace App\Livewire\Settings;

use App\Concerns\ProfileValidationRules;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Account page: profile, avatar, password and account deletion. */
class Profile extends Component
{
    use ProfileValidationRules, WithFileUploads;

    public string $name = '';

    public string $email = '';

    public $avatar = null;

    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    public function updateProfileInformation(): void
    {
        $user = Auth::user();
        $this->email = Str::lower($this->email);

        $validated = $this->validate($this->profileRules($user->id), [], ['name' => 'نام', 'email' => 'ایمیل']);
        $user->fill($validated);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        $this->dispatch('toast', message: 'پروفایل ذخیره شد.');
    }

    /** Saves the picked image as soon as it finishes uploading. */
    public function updatedAvatar(): void
    {
        $this->validate(['avatar' => ['image', 'max:2048']], [], ['avatar' => 'تصویر']);

        $user = Auth::user();
        $old = $user->image;
        $user->forceFill(['image' => Storage::disk('public')->putFile('avatars', $this->avatar)])->save();
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        $this->reset('avatar');
        $this->dispatch('toast', message: 'تصویر پروفایل تغییر کرد.');
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();
        if ($user->image) {
            Storage::disk('public')->delete($user->image);
            $user->forceFill(['image' => null])->save();
        }
    }

    public function render()
    {
        return view('livewire.settings.profile', ['user' => Auth::user()])
            ->layout('layouts.chat', ['title' => 'تنظیمات حساب', 'back' => route('home')]);
    }
}
