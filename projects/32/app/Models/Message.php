<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Message extends Model
{
    protected $table = 'app32_messages';

    protected $fillable = [
        'teardown_id',
        'body',
        'status',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function teardown(): BelongsTo
    {
        return $this->belongsTo(Teardown::class, 'teardown_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(OutreachEvent::class, 'message_id');
    }

    /**
     * Record what happened to this message in the outreach queue.
     */
    public function record(string $action, string $actor): OutreachEvent
    {
        return OutreachEvent::create([
            'message_id' => $this->id,
            'action' => $action,
            'actor' => $actor,
        ]);
    }
}
