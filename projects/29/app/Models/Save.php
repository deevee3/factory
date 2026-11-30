<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Save extends Model
{
    protected $table = 'local_only_saves';

    protected $fillable = ['user_id', 'item_id'];

    public function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
