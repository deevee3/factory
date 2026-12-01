<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Swap extends Model
{
    protected $table = 'ft_swaps';

    protected $fillable = [
        'user_id',
        'item_id',
        'swap_text',
        'start_date',
        'status',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function feelingLogs()
    {
        return $this->hasMany(FeelingLog::class, 'swap_id');
    }
}
