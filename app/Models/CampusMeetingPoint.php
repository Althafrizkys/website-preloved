<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class CampusMeetingPoint extends Model
{
    private const ACTIVE_CACHE_KEY = 'seklov:meeting-points';

    protected $table = 'campus_meeting_points';

    protected $primaryKey = 'meeting_point_id';

    public $timestamps = false;

    protected $fillable = [
        'campus',
        'point_name',
        'address_description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::ACTIVE_CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::ACTIVE_CACHE_KEY));
    }

    /**
     * Titik COD aktif untuk pilihan di checkout dan Pusat Bantuan. Cache dihapus saat admin mengubahnya.
     *
     * @return Collection<int, CampusMeetingPoint>
     */
    public static function activeOptions(): Collection
    {
        return Cache::remember(
            self::ACTIVE_CACHE_KEY,
            now()->addHour(),
            fn () => static::active()->orderBy('campus')->orderBy('point_name')->get(),
        );
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'meeting_point_id', 'meeting_point_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForCampus(Builder $query, string $campus): Builder
    {
        return $query->where('campus', $campus);
    }

    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        return $query->where(function (Builder $sub) use ($keyword) {
            $sub->where('point_name', 'like', "%{$keyword}%")
                ->orWhere('address_description', 'like', "%{$keyword}%")
                ->orWhere('campus', 'like', "%{$keyword}%");
        });
    }
}