<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $table = 'transactions';

    protected $primaryKey = 'transaction_id';

    public $timestamps = true;

    const CREATED_AT = 'created_at';

    const UPDATED_AT = null;

    /** COD boleh ditandai selesai sedikit lebih awal, karena pembeli dan penjual bisa datang sebelum jadwal. */
    private const EARLY_COMPLETE_MINUTES = 60;

    protected $fillable = [
        'buyer_id',
        'seller_id',
        'meeting_point_id',
        'subtotal_price',
        'service_fee',
        'agreed_discount',
        'total_price',
        'payment_method',
        'transaction_status',
        'cancelled_by',
        'cancel_reason',
        'buyer_notes',
        'scheduled_at',
        'cod_reminder_sent_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_price' => 'decimal:2',
            'service_fee' => 'decimal:2',
            'agreed_discount' => 'decimal:2',
            'total_price' => 'decimal:2',
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id', 'user_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id', 'user_id');
    }

    public function meetingPoint(): BelongsTo
    {
        return $this->belongsTo(CampusMeetingPoint::class, 'meeting_point_id', 'meeting_point_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class, 'transaction_id', 'transaction_id');
    }

    public function scopeCreatedBetween(Builder $query, ?CarbonInterface $start, ?CarbonInterface $end): Builder
    {
        return $query
            ->when($start, fn (Builder $q) => $q->where('created_at', '>=', $start))
            ->when($end, fn (Builder $q) => $q->where('created_at', '<=', $end));
    }

    /** Waktu paling awal COD boleh ditandai selesai. Null kalau transaksi lama tidak punya jadwal. */
    public function completableAt(): ?CarbonInterface
    {
        return $this->scheduled_at?->copy()->subMinutes(self::EARLY_COMPLETE_MINUTES);
    }

    public function canBeCompleted(): bool
    {
        return $this->transaction_status === 'dijadwalkan' && ! $this->completableAt()?->isFuture();
    }

    /** Peran pengguna di pesanan ini, atau null kalau tidak punya akses. */
    public function roleOf(User $user): ?string
    {
        return match (true) {
            (int) $this->buyer_id === (int) $user->user_id => 'pembeli',
            (int) $this->seller_id === (int) $user->user_id => 'penjual',
            $user->isAdmin() => 'admin',
            default => null,
        };
    }

    /** Contoh: "Dibatalkan oleh penjual". Pesanan lama tidak mencatat siapa yang membatalkan. */
    public function getCancelledByLabelAttribute(): ?string
    {
        return match ($this->cancelled_by) {
            'pembeli', 'penjual' => 'Dibatalkan oleh '.$this->cancelled_by,
            'admin' => 'Dibatalkan oleh admin Seklov',
            default => null,
        };
    }

    /** Contoh: "Kamis, 24 Desember 2026 pukul 13.30 WIB". */
    public function getScheduleLabelAttribute(): ?string
    {
        $at = $this->scheduled_at?->locale('id');

        return $at ? $at->translatedFormat('l, j F Y').' pukul '.$at->format('H.i').' WIB' : null;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->transaction_status) {
            'menunggu' => 'Menunggu Konfirmasi',
            'dijadwalkan' => 'Dijadwalkan COD',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst($this->transaction_status),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->transaction_status) {
            'menunggu' => 'bg-[#fff4d8] text-[#8a6500]',
            'dijadwalkan' => 'bg-[#e0f2fe] text-[#0369a1]',
            'selesai' => 'bg-[#e6f4f0] text-[#236a5a]',
            'dibatalkan' => 'bg-[#fee2e2] text-[#991b1b]',
            default => 'bg-[#f0f3f6] text-[#526170]',
        };
    }
}
