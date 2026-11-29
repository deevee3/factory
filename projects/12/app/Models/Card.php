<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Card extends Model
{
    protected $table = 'spendgate_cards';

    protected $casts = [
        'monthly_budget' => 'float',
        'remaining_budget' => 'float',
        'daily_limit' => 'float',
        'max_amount' => 'float',
        'status' => 'string',
    ];

    protected $fillable = [
        'team_id',
        'card_id',
        'name',
        'monthly_budget',
        'remaining_budget',
        'daily_limit',
        'max_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'monthly_budget' => 'float',
            'remaining_budget' => 'float',
            'daily_limit' => 'float',
            'max_amount' => 'float',
        ];
    }

    public function requests()
    {
        return $this->hasMany(SpendRequest::class, 'card_id', 'card_id');
    }
}
