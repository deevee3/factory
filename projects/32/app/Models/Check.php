<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Check extends Model
{
    protected $table = 'app32_checks';

    protected $fillable = [
        'target_id',
        'trigger_type',
        'status',
        'evidence_text',
        'severity',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'severity' => 'integer',
            'checked_at' => 'datetime',
        ];
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class, 'target_id');
    }

    public function isTrigger(): bool
    {
        return $this->status === 'triggered';
    }
}
