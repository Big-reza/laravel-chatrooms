<?php

namespace App\Support;

use App\Models\ChatRestriction;
use App\Models\ChatSetting;
use App\Models\User;
use App\Models\UserBlock;

/** Who may send messages, in which part of the chat. */
class ChatAccess
{
    /** scope => Persian label */
    public const SCOPES = [
        'all' => 'همه‌جا',
        'private' => 'گفتگوی خصوصی',
        'group' => 'گروه‌ها',
        'channel' => 'کانال‌ها',
    ];

    /** A user with this permission may send even while the whole chat is closed. */
    public const SEND_ANYWAY = 'chat.send';

    /** True when the admin closed this user's messages in this part (or everywhere). */
    public static function isRestricted(User $user, string $scope): bool
    {
        if (! array_key_exists($scope, self::SCOPES)) {
            return false;
        }

        return ChatRestriction::query()
            ->where('user_id', $user->id)
            ->whereIn('scope', array_unique([$scope, 'all']))
            ->exists();
    }

    /** The admin can switch the block feature on or off for everybody. */
    public static function blockingEnabled(): bool
    {
        return (bool) ChatSetting::current()->block_enabled;
    }

    /** True while a block between the two accounts stops private messages (either direction). */
    public static function isBlockedBetween(User $user, int $otherUserId): bool
    {
        if (! self::blockingEnabled()) {
            return false;
        }

        return UserBlock::existsBetween((int) $user->id, $otherUserId);
    }

    /** Can this user write a message right now in the given scope? */
    public static function canSend(User $user, string $scope): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if (self::isRestricted($user, $scope)) {
            return false;
        }

        if (! ChatSetting::current()->openFor($scope)) {
            return $user->can(self::SEND_ANYWAY);
        }

        return true;
    }
}
