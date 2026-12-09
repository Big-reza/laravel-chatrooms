<form class="card block" wire:submit="updatePassword">
    <h2>تغییر رمز عبور</h2>
    <label class="field"><span>رمز فعلی</span><input class="input" type="password" wire:model="current_password" required autocomplete="current-password" dir="ltr">@error('current_password')<small class="error">{{ $message }}</small>@enderror</label>
    <label class="field"><span>رمز جدید</span><input class="input" type="password" wire:model="password" required autocomplete="new-password" dir="ltr">@error('password')<small class="error">{{ $message }}</small>@enderror</label>
    <label class="field"><span>تکرار رمز جدید</span><input class="input" type="password" wire:model="password_confirmation" required autocomplete="new-password" dir="ltr"></label>
    <div class="actions"><button type="submit" class="btn btn-primary">تغییر رمز</button></div>
</form>
