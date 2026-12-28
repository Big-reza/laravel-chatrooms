<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One block between two accounts: blocker_id stops talking to blocked_id in private chat. */
class UserBlock extends Model
{
    protected $fillable = ['blocker_id', 'blocked_id'];

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocker_id');
    }

    public function blocked(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_id');
    }

    /** True when either account has blocked the other one. */
    public static function existsBetween(int $firstUserId, int $secondUserId): bool
    {
        return static::query()
            ->where(function (Builder $query) use ($firstUserId, $secondUserId): void {
                $query->where(fn (Builder $pair) => $pair->where('blocker_id', $firstUserId)->where('blocked_id', $secondUserId))
                    ->orWhere(fn (Builder $pair) => $pair->where('blocker_id', $secondUserId)->where('blocked_id', $firstUserId));
            })
            ->exists();
    }
}
