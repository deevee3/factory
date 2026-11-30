<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    // The PRD tables carry their own created_at/joined_at; there is no updated_at.
    public $timestamps = false;

    protected $table = 'den_rooms_posts';

    protected $fillable = [
        'room_id',
        'author_user_id',
        'title',
        'body',
        'deal_price',
        'deal_link',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_user_id');
    }

    public function replies()
    {
        return $this->hasMany(Reply::class, 'post_id')->orderBy('created_at');
    }
}
