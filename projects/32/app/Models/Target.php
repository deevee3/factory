<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Target extends Model
{
    protected $table = 'app32_targets';

    protected $fillable = [
        'user_id',
        'company',
        'url',
        'recipient_name',
        'recipient_email',
        'trigger_type',
        'status',
        'evidence_note',
        'last_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'last_checked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function checks(): HasMany
    {
        return $this->hasMany(Check::class, 'target_id');
    }

    public function teardowns(): HasMany
    {
        return $this->hasMany(Teardown::class, 'target_id');
    }

    /**
     * The most recent check for this target.
     */
    public function latestCheck(): ?Check
    {
        return $this->checks()->orderByDesc('checked_at')->first();
    }

    public function hasTrigger(): bool
    {
        return $this->checks()->where('status', 'triggered')->exists();
    }
}
