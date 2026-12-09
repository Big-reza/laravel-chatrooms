<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Group extends Model
{
    protected $fillable = ['created_by', 'name', 'image'];

    /** Group picture URL, or null (the avatar then shows the first letter of the name). */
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
        return $this->hasMany(GroupMessage::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(GroupMessage::class)->latestOfMany();
    }

    public function isOwner(User $user): bool
    {
        return (int) $this->created_by === (int) $user->id;
    }

    public function isMember(User $user): bool
    {
        return $this->members()->whereKey($user->id)->exists();
    }

    public function canView(User $user): bool
    {
        return $this->isMember($user) || $user->can('chats.view-any');
    }

    public function canRename(User $user): bool
    {
        return $this->isOwner($user) || $user->can('groups.rename-any');
    }

    public function canManageMembers(User $user): bool
    {
        return $this->isOwner($user) || $user->can('groups.members-any');
    }

    public function canDelete(User $user): bool
    {
        return $this->isOwner($user) || $user->can('groups.delete-any');
    }
}
