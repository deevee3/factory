<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillingEvent extends Model
{
    protected $table = 'hangover_billing_events';

    protected $fillable = [
        'user_id',
        'stripe_event_type',
        'amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
        ];
    }
}
