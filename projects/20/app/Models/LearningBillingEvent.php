<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningBillingEvent extends Model
{
    protected $table = 'learning_billing_events';

    protected $fillable = [
        'subscription_id',
        'event_type',
        'stripe_event_id',
        'status',
    ];
}
