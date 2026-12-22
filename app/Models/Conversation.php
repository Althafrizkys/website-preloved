<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Conversation extends Model
{
    protected $table = 'conversations';

    protected $primaryKey = 'conversation_id';

    protected $fillable = [
        'product_id',
        'wishlist_request_id',
        'buyer_id',
        'seller_id',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function wishlistRequest(): BelongsTo
    {
        return $this->belongsTo(WishlistRequest::class, 'wishlist_request_id', 'request_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id', 'user_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id', 'user_id');
    }

    public function negotiations(): HasMany
    {
        return $this->hasMany(Negotiation::class, 'conversation_id', 'conversation_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'conversation_id', 'conversation_id');
    }
    
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class, 'conversation_id', 'conversation_id')->ofMany('message_id', 'max');
    }

    /**
     * Cari atau mulai percakapan. Baris pembeli dikunci supaya dua klik bersamaan
     * tidak membuat percakapan ganda.
     *
     * @param  array<string, int|null>  $participants
     */
    public static function findOrStart(array $participants): self
    {
        return DB::transaction(function () use ($participants): self {
            User::query()->whereKey($participants['buyer_id'])->lockForUpdate()->first();

            return static::firstOrCreate($participants);
        });
    }

    /**
     * Chat langsung dari profil, tanpa barang atau wishlist. Percakapan yang sudah ada dipakai lagi,
     * siapa pun yang memulainya.
     */
    public static function findOrStartDirect(User $starter, User $other): self
    {
        return DB::transaction(function () use ($starter, $other): self {
            $ids = [$starter->user_id, $other->user_id];
            User::query()->whereKey($ids)->orderBy('user_id')->lockForUpdate()->get();

            return static::query()
                ->whereNull('product_id')
                ->whereNull('wishlist_request_id')
                ->whereIn('buyer_id', $ids)
                ->whereIn('seller_id', $ids)
                ->first() ?? static::create(['buyer_id' => $starter->user_id, 'seller_id' => $other->user_id]);
        });
    }

    public function isDirect(): bool
    {
        return $this->product_id === null && $this->wishlist_request_id === null;
    }

    /**
     * Tawaran yang sudah diterima dan belum dipakai untuk transaksi.
     */
    public function agreedOffer(): ?Negotiation
    {
        return $this->negotiations()
            ->where('status', 'diterima')
            ->whereDoesntHave('transactionItem')
            ->orderByDesc('created_at')
            ->orderByDesc('negotiation_id')
            ->first();
    }
}
