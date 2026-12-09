<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductReport extends Model
{
    protected $table = 'product_reports';

    protected $primaryKey = 'report_id';

    protected $fillable = ['product_id', 'reporter_id', 'reason', 'note', 'status', 'resolved_at'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id', 'user_id');
    }

    public function reasonLabel(): string
    {
        return config('seklov.report_reasons.'.$this->reason.'.0', ucfirst($this->reason));
    }
}
