<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserReport extends Model
{
    protected $table = 'user_reports';

    protected $primaryKey = 'report_id';

    protected $fillable = ['reporter_id', 'reported_id', 'conversation_id', 'reason', 'note', 'status', 'resolved_at'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id', 'user_id');
    }

    public function reported(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_id', 'user_id');
    }

    public function reasonLabel(): string
    {
        return config('seklov.user_report_reasons.'.$this->reason.'.0', ucfirst($this->reason));
    }
}
