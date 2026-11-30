<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StripeEvent extends Model
{
    public $timestamps = false;

    protected $table = 'am_stripe_events';

    protected $fillable = [
        'event_type', 'stripe_event_id', 'user_id', 'plan_id', 'status', 'received_at',
    ];

    protected $casts = ['received_at' => 'datetime'];
}
