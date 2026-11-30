<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarketPrice extends Model
{
    protected $table = 'lobster_market_prices';

    protected $fillable = [
        'trip_id',
        'price_per_lb',
        'source_note',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'price_per_lb' => 'float',
            'recorded_at' => 'datetime',
        ];
    }

    public function trip()
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }
}
