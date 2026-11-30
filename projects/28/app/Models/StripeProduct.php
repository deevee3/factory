<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StripeProduct extends Model
{
    protected $table = 'ownpack_stripe_products';

    const UPDATED_AT = null;

    protected $fillable = ['stripe_product_id', 'stripe_price_id', 'app_product_id', 'created_at'];

    public function product()
    {
        return $this->belongsTo(Product::class, 'app_product_id');
    }
}
