<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningSubscription extends Model
{
    protected $table = 'learning_subscriptions';

    protected $fillable = [
        'user_id',
        'stripe_customer_id',
        'stripe_subscription_id',
        'plan',
        'status',
        'current_period_end',
    ];

    protected function casts(): array
    {
        return [
            'current_period_end' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(LearningUser::class, 'user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(LearningBillingEvent::class, 'subscription_id')->latest();
    }
}
