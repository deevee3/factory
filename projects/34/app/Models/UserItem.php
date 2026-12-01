<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserItem extends Model
{
    protected $table = 'ft_user_items';

    protected $fillable = ['user_id', 'item_id', 'saved_at', 'notes'];

    protected function casts(): array
    {
        return [
            'saved_at' => 'datetime',
        ];
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
