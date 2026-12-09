<form class="card block block-danger" wire:submit="deleteUser" wire:confirm="حساب برای همیشه حذف می‌شود. مطمئنی؟">
    <h2>حذف حساب</h2>
    <p class="hint">با حذف حساب، همهٔ پیام‌ها و اطلاعات تو برای همیشه پاک می‌شود.</p>
    <label class="field"><span>رمز عبور برای تأیید</span><input class="input" type="password" wire:model="password" required autocomplete="current-password" dir="ltr">@error('password')<small class="error">{{ $message }}</small>@enderror</label>
    <div class="actions"><button type="submit" class="btn btn-danger">حذف حساب</button></div>
</form>
