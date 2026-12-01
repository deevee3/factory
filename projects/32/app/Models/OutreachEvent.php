<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutreachEvent extends Model
{
    protected $table = 'app32_outreach_events';

    protected $fillable = [
        'message_id',
        'action',
        'actor',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'message_id');
    }
}
