<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebhookToken extends Model
{
    protected $table = 'undo_ledger_webhook_tokens';

    protected $fillable = [
        'team_id',
        'token',
        'status',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'team_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
