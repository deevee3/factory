<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSubscription extends Model
{
    public $timestamps = false;

    protected $table = 'am_subscriptions';

    protected $fillable = [
        'user_id', 'plan_id', 'stripe_payment_id', 'stripe_subscription_id',
        'status', 'started_at', 'cancelled_at', 'last_payment_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'last_payment_at' => 'datetime',
    ];

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
