<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillingEvent extends Model
{
    protected $table = 'app22_billing_events';

    // Amounts are stored in cents, per the PRD data model.
    protected $fillable = [
        'user_id',
        'stripe_event_type',
        'stripe_subscription_id',
        'amount',
        'status',
    ];
}
