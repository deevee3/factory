<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomRule extends Model
{
    // The PRD tables carry their own created_at/joined_at; there is no updated_at.
    public $timestamps = false;

    protected $table = 'den_rooms_rules';

    protected $fillable = [
        'room_id',
        'rule_key',
        'rule_value',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id');
    }
}
