<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WishlistRequest extends Model
{
    protected $table = 'wishlist_requests';

    protected $primaryKey = 'request_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'category_id',
        'item_name',
        'condition',
        'budget',
        'description',
        'image',
        'expired_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'budget' => 'decimal:2',
            'expired_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'request_id';
    }

    /** Masih dicari dan belum lewat masa berlakunya. expired_at kosong berarti berlaku selamanya. */
    public function scopeOpen(Builder $query): void
    {
        $query->where('status', 'aktif')
            ->where(fn (Builder $q) => $q->whereNull('expired_at')->orWhere('expired_at', '>', now()));
    }

    public function isOpen(): bool
    {
        return $this->status === 'aktif' && ($this->expired_at === null || $this->expired_at->isFuture());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'wishlist_request_id', 'request_id');
    }
}