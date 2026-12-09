<?php

namespace App\Livewire\Settings;

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/** Permanent account deletion, confirmed with the current password. */
class DeleteUserForm extends Component
{
    use PasswordValidationRules;

    public string $password = '';

    public function deleteUser(Logout $logout): void
    {
        $user = Auth::user();

        // Never let the last main admin disappear.
        if ($user->hasRole('admin') && User::role('admin')->count() <= 1) {
            $this->addError('password', 'تو تنها مدیر اصلی هستی و حسابت قابل حذف نیست.');

            return;
        }

        $this->validate(['password' => $this->currentPasswordRules()], [], ['password' => 'رمز عبور']);

        tap($user, $logout(...))->delete();
        $this->redirect('/', navigate: false);
    }

    public function render()
    {
        return view('livewire.settings.delete-user-form');
    }
}
