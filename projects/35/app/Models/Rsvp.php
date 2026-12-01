<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rsvp extends Model
{
    protected $table = 'tpf_rsvps';

    protected $fillable = ['place_id', 'user_id', 'status', 'bring_friend'];

    protected function casts(): array
    {
        return ['bring_friend' => 'boolean'];
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class, 'place_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isJoined(): bool
    {
        return $this->status === 'joined';
    }
}
