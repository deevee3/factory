<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StripeProduct extends Model
{
    protected $table = 'hookline_stripe_products';

    protected $fillable = [
        'stripe_product_id',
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
