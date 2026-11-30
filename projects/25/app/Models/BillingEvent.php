<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Stripe billing events for an org (PRD: home_anchor_billing_events). Written
 * by the checkout and by Cashier's webhook listener in AppServiceProvider.
 */
class BillingEvent extends Model
{
    protected $table = 'home_anchor_billing_events';

    protected $fillable = [
        'org_id',
        'stripe_event_id',
        'event_type',
        'amount',
        'status',
    ];
}
