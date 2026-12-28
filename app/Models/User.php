<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'image'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (self $user): void {
            $user->uuid ??= (string) Str::uuid();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /** Profile photo, or the default picture from public/images when the user has none. */
    public function avatarUrl(): string
    {
        return $this->image ? route('media.avatar', basename($this->image)) : asset('images/Default-Pic.svg');
    }

    public function hasAvatar(): bool
    {
        return filled($this->image);
    }

    /** Permission check that treats an account with no role as having the plain 'user' role. */
    public function allows(string $permission): bool
    {
        if ($this->can($permission)) {
            return true;
        }

        if ($this->roles->isNotEmpty()) {
            return false;
        }

        $role = Role::query()->where('name', 'user')->where('guard_name', 'web')->with('permissions')->first();

        return (bool) $role?->permissions->contains('name', $permission);
    }

    /** Whether this account may delete a message written by $senderId. */
    public function canDeleteMessage(int $senderId): bool
    {
        if ($this->allows('messages.delete-any')) {
            return true;
        }

        return $senderId === (int) $this->id && $this->allows('messages.delete-own');
    }

    public function canCreateGroups(): bool
    {
        return ChatSetting::current()->group_creation_enabled || $this->can('groups.create');
    }

    public function canSendMedia(): bool
    {
        return ChatSetting::current()->media_enabled || $this->can('media.send');
    }

    public function canCreateChannels(): bool
    {
        return ChatSetting::current()->channel_creation_enabled || $this->can('channels.create');
    }

    public function conversationsAsFirstUser(): HasMany
    {
        return $this->hasMany(Conversation::class, 'user_one_id');
    }

    public function conversationsAsSecondUser(): HasMany
    {
        return $this->hasMany(Conversation::class, 'user_two_id');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class)->withTimestamps();
    }

    public function channels(): BelongsToMany
    {
        return $this->belongsToMany(Channel::class)->withTimestamps();
    }

    public function restrictions(): HasMany
    {
        return $this->hasMany(ChatRestriction::class);
    }

    /** Blocks this account made against other accounts. */
    public function blocks(): HasMany
    {
        return $this->hasMany(UserBlock::class, 'blocker_id');
    }

    /** Blocks other accounts made against this one. */
    public function blockedBy(): HasMany
    {
        return $this->hasMany(UserBlock::class, 'blocked_id');
    }

    /** True when this account has blocked $userId. */
    public function hasBlocked(int $userId): bool
    {
        return $this->blocks()->where('blocked_id', $userId)->exists();
    }
}
