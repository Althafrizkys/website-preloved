<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserBlock extends Model
{
    protected $table = 'user_blocks';

    protected $primaryKey = 'block_id';

    protected $fillable = ['blocker_id', 'blocked_id'];

    /** True kalau salah satu dari dua pengguna memblokir yang lain. */
    public static function existsBetween(int $firstUserId, int $secondUserId): bool
    {
        return static::query()
            ->where(fn ($q) => $q->where('blocker_id', $firstUserId)->where('blocked_id', $secondUserId))
            ->orWhere(fn ($q) => $q->where('blocker_id', $secondUserId)->where('blocked_id', $firstUserId))
            ->exists();
    }
}
