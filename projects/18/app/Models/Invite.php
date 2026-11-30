<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invite extends Model
{
    // The PRD tables carry their own created_at/joined_at; there is no updated_at.
    public $timestamps = false;

    protected $table = 'den_rooms_invites';

    protected $fillable = [
        'room_id',
        'code',
        'expires_at',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /**
     * A code with no expiry never expires; a past expiry date means the code
     * no longer opens the room.
     */
    public function isUsable(): bool
    {
        return $this->expires_at === null || $this->expires_at->isFuture();
    }
}
