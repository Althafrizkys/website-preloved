<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductBoost extends Model
{
    protected $table = 'product_boosts';

    protected $primaryKey = 'boost_id';

    protected $fillable = [
        'product_id',
        'user_id',
        'days',
        'price',
        'payment_method',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'days' => 'integer',
            'price' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('ends_at', '>', now());
    }
}
