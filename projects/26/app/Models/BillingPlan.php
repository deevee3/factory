<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillingPlan extends Model
{
    protected $table = 'am_billing_plans';

    protected $fillable = ['name', 'price_cents', 'stripe_product_id', 'stripe_price_id', 'active'];

    public function price(): string
    {
        return '$'.number_format($this->price_cents / 100, 0);
    }
}
