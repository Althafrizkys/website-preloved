<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $table = 'messages';

    protected $primaryKey = 'message_id';

    public $timestamps = false;

    protected $fillable = ['conversation_id', 'sender_id', 'message_text'];

    protected static function booted(): void
    {
        // Tanpa ini waktu kirim memakai jam server database, yang zona waktunya bisa berbeda dari aplikasi.
        static::creating(function (Message $message): void {
            $message->sent_at ??= now();
        });
    }

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'read_at' => 'datetime'];
    }

    /** Pesan dari lawan bicara yang belum dibaca pengguna ini, di semua percakapannya. */
    public function scopeUnreadFor(Builder $query, User $user): Builder
    {
        return $query
            ->whereNull('read_at')
            ->where('sender_id', '!=', $user->user_id)
            ->whereHas('conversation', fn (Builder $conversation) => $conversation
                ->where(fn (Builder $mine) => $mine
                    ->where('buyer_id', $user->user_id)
                    ->orWhere('seller_id', $user->user_id)));
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'conversation_id', 'conversation_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id', 'user_id');
    }
}