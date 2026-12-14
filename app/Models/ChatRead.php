<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** How far a user has read in one conversation, group or channel. */
class ChatRead extends Model
{
    protected $fillable = ['user_id', 'scope', 'target_id', 'last_read_id'];

    protected function casts(): array
    {
        return ['last_read_id' => 'integer'];
    }
}
