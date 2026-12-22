<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    private const OPTIONS_CACHE_KEY = 'seklov:categories';

    protected $table = 'categories';

    protected $primaryKey = 'category_id';

    public $timestamps = false;

    protected $fillable = [
        'category_name',
    ];

    protected function casts(): array
    {
        return [];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::OPTIONS_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::OPTIONS_CACHE_KEY));
    }

    /**
     * Semua kategori urut nama, disimpan di cache karena dibaca di setiap Beranda tetapi jarang berubah.
     *
     * @return Collection<int, Category>
     */
    public static function options(): Collection
    {
        return Cache::remember(self::OPTIONS_CACHE_KEY, now()->addHour(), fn () => static::query()->orderBy('category_name')->get());
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id', 'category_id');
    }
}
