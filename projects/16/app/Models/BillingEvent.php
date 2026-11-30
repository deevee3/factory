<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillingEvent extends Model
{
    protected $table = 'lobster_billing_events';

    protected $fillable = [
        'stripe_event_id',
        'event_type',
        'user_id',
        'plan',
        'status',
        'amount',
        'next_charge_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'next_charge_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
