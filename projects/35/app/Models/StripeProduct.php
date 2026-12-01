<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StripeProduct extends Model
{
    protected $table = 'tpf_stripe_products';

    protected $fillable = [
        'stripe_product_id',
        'stripe_price_id',
        'plan_name',
        'price_cents',
    ];
}
