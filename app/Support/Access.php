<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Central list of permissions, built-in roles and their Persian labels. */
class Access
{
    /** permission => [label, group] */
    public const PERMISSIONS = [
        'admin.access' => ['ورود به پنل مدیریت', 'پنل مدیریت'],
        'users.manage' => ['مدیریت کاربران (نقش و فعال/غیرفعال)', 'پنل مدیریت'],
        'roles.manage' => ['مدیریت نقش‌ها', 'پنل مدیریت'],
        'settings.manage' => ['تنظیمات سامانه (ورود، ثبت‌نام و ...)', 'پنل مدیریت'],
        'chats.view-any' => ['مشاهدهٔ همهٔ گفتگوها، گروه‌ها و کانال‌ها', 'گفتگو'],
        'chat.send' => ['ارسال پیام حتی وقتی چت بسته است', 'گفتگو'],
        'media.send' => ['ارسال عکس و ویدیو (حتی هنگام بسته بودن)', 'گفتگو'],
        'groups.create' => ['ساخت گروه (حتی هنگام بسته بودن)', 'گروه‌ها'],
        'groups.rename-any' => ['تغییر نام هر گروه', 'گروه‌ها'],
        'groups.members-any' => ['افزودن و حذف عضو در هر گروه', 'گروه‌ها'],
        'groups.delete-any' => ['حذف هر گروه', 'گروه‌ها'],
        'channels.create' => ['ساخت کانال (حتی هنگام بسته بودن)', 'کانال‌ها'],
        'channels.manage-any' => ['مدیریت هر کانال (نام، اعضا، حذف)', 'کانال‌ها'],
        'messages.delete-own' => ['حذف پیام‌های خودش', 'پیام‌ها'],
        'messages.delete-any' => ['حذف پیام‌های دیگران', 'پیام‌ها'],
    ];

    /** role => default permissions (admin always gets everything) */
    public const DEFAULT_ROLES = [
        'user' => ['messages.delete-own'],
        'group-creator' => ['groups.create', 'messages.delete-own'],
        'group-manager' => ['groups.create', 'groups.rename-any', 'groups.members-any', 'groups.delete-any', 'channels.create', 'channels.manage-any', 'messages.delete-own', 'messages.delete-any'],
        'moderator' => ['admin.access', 'chats.view-any', 'messages.delete-own', 'messages.delete-any'],
        'admin' => [],
    ];

    private const ROLE_LABELS = [
        'admin' => 'مدیر اصلی',
        'user' => 'کاربر',
        'group-creator' => 'سازندهٔ گروه',
        'group-manager' => 'مدیر گروه‌ها',
        'moderator' => 'ناظر',
    ];

    public static function permissionNames(): array
    {
        return array_keys(self::PERMISSIONS);
    }

    public static function permissionGroups(): array
    {
        $groups = [];
        foreach (self::PERMISSIONS as $name => [$label, $group]) {
            $groups[$group][$name] = $label;
        }

        return $groups;
    }

    public static function roleLabel(string $role): string
    {
        return self::ROLE_LABELS[$role] ?? $role;
    }

    public static function isBuiltIn(string $role): bool
    {
        return array_key_exists($role, self::DEFAULT_ROLES);
    }

    /** True while nobody holds the admin role yet (fresh install). */
    public static function needsSetup(): bool
    {
        $role = Role::query()->where('name', 'admin')->where('guard_name', 'web')->first();

        return ! ($role && $role->users()->exists());
    }

    /** Make sure every permission row exists (role editing needs them). */
    public static function ensurePermissions(): void
    {
        foreach (self::permissionNames() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * One-time, automatic: create the message-delete permissions and give them to the
     * default roles that already exist. Runs once (cached); later changes in the Roles page are kept.
     */
    public static function healMessagePermissions(): void
    {
        try {
            if (! Cache::add('access.message-permissions-v1', true, now()->addYears(5))) {
                return;
            }

            self::ensurePermissions();

            $grants = [
                'user' => ['messages.delete-own'],
                'group-creator' => ['messages.delete-own'],
                'group-manager' => ['messages.delete-own', 'messages.delete-any'],
                'moderator' => ['messages.delete-own', 'messages.delete-any'],
            ];
            foreach ($grants as $name => $permissions) {
                Role::query()->where('name', $name)->where('guard_name', 'web')->first()?->givePermissionTo($permissions);
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Create every permission and built-in role. Existing roles keep their customised permissions. */
    public static function syncDefaults(): void
    {
        foreach (self::permissionNames() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (self::DEFAULT_ROLES as $name => $permissions) {
            $role = Role::findOrCreate($name, 'web');

            if ($name === 'admin') {
                $role->syncPermissions(self::permissionNames());
            } elseif ($role->wasRecentlyCreated) {
                $role->syncPermissions($permissions);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Make the given account the main admin. */
    public static function makeAdmin(User $user): void
    {
        self::syncDefaults();
        $user->assignRole('admin');
    }
}
