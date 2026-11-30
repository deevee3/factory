<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'hookline_payments';

    protected $fillable = [
        'deliverable_id',
        'stripe_payment_id',
        'stripe_subscription_id',
        'amount',
        'plan',
        'status',
    ];

    public function deliverable()
    {
        return $this->belongsTo(Deliverable::class, 'deliverable_id');
    }

    public function amountFormatted(): string
    {
        return '$'.number_format($this->amount / 100, 2);
    }
}
