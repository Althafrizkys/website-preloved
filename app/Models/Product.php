<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    protected $table = 'products';

    protected $primaryKey = 'product_id';

    protected $fillable = [
        'seller_id',
        'category_id',
        'product_name',
        'description',
        'price',
        'condition',
        'size',
        'usage_period',
        'defects',
        'stock',
        'is_negotiable',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'is_negotiable' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'product_id';
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id', 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProductMedia::class, 'product_id', 'product_id')
            ->orderBy('display_order');
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class, 'product_id', 'product_id');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'product_id', 'product_id');
    }

    public function boosts(): HasMany
    {
        return $this->hasMany(ProductBoost::class, 'product_id', 'product_id');
    }

    /** Boost yang masih berjalan (paling lama berakhir). */
    public function activeBoost(): HasOne
    {
        return $this->hasOne(ProductBoost::class, 'product_id', 'product_id')
            ->where('ends_at', '>', now())
            ->orderByDesc('ends_at');
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'product_favorites', 'product_id', 'user_id')
            ->withTimestamps();
    }

    /** Barang yang boleh tampil untuk umum: masih tersedia dan akun penjualnya aktif. */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('products.status', 'tersedia')
            ->whereHas('seller', fn ($seller) => $seller->where('is_active', true));
    }

    /** Barang bisa dibeli atau ditawar. Kalau relasi seller dimuat sebagian, sertakan kolom is_active. */
    public function isAvailable(): bool
    {
        return $this->status === 'tersedia' && $this->stock > 0 && (bool) $this->seller?->is_active;
    }

    /** Tandai barang yang sedang di-boost (atribut is_boosted). */
    public function scopeWithBoostFlag(Builder $query): Builder
    {
        if (! config('seklov.boost.enabled')) {
            return $query;
        }

        return $query->withExists(['boosts as is_boosted' => fn ($q) => $q->where('ends_at', '>', now())]);
    }

    /** Barang yang sedang di-boost tampil paling atas. */
    public function scopeBoostedFirst(Builder $query): Builder
    {
        if (! config('seklov.boost.enabled')) {
            return $query;
        }

        return $query->orderByRaw(
            'exists (select 1 from product_boosts where product_boosts.product_id = products.product_id and product_boosts.ends_at > ?) desc',
            [now()]
        );
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ProductReport::class, 'product_id', 'product_id');
    }
}
