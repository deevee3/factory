<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StripePrice extends Model
{
    protected $table = 'hookline_stripe_prices';

    protected $fillable = [
        'stripe_price_id',
        'amount',
        'currency',
        'plan',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }
}
