<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Public channel: everybody can read, members write. */
class Channel extends Model
{
    protected $fillable = ['created_by', 'name', 'description', 'image'];

    public function avatarUrl(): ?string
    {
        return $this->image ? route('media.avatar', basename($this->image)) : null;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChannelMessage::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ChannelMessage::class)->latestOfMany();
    }

    public function isOwner(User $user): bool
    {
        return (int) $this->created_by === (int) $user->id;
    }

    public function isMember(User $user): bool
    {
        return $this->members()->whereKey($user->id)->exists();
    }

    /** Channels are public. */
    public function canView(User $user): bool
    {
        return true;
    }

    public function canManage(User $user): bool
    {
        return $this->isOwner($user) || $user->can('channels.manage-any');
    }

    public function canRename(User $user): bool
    {
        return $this->canManage($user);
    }

    public function canDelete(User $user): bool
    {
        return $this->canManage($user);
    }
}
